<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\BitacoraService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Schema::hasTable('tenants')) {
            return $next($request);
        }

        $tenant = $this->resolveFromRequest($request);

        $esRutaSuperAdmin = $request->is('super-admin', 'super-admin/*', 'saas', 'logout')
            || ($request->isMethod('post') && $request->is('login', '/') && $request->boolean('modo_saas'));

        if ($tenant && ! $tenant->activo) {
            if ($esRutaSuperAdmin) {
                if ($request->hasSession()) {
                    $request->session()->forget(['superadmin_preview_tenant_slug', 'dev_tenant_slug']);
                }
                $tenant = Tenant::where('activo', true)->orderBy('id')->first() ?? $tenant;
            } else {
                View::share('currentTenant', $tenant);
                abort(403, "La suscripción de {$tenant->nombre} se encuentra temporalmente suspendida. Contacta al administrador.");
            }
        }

        $esPortalMaestro = $this->isMasterAdminHost($request->getHost());
        $enPreview = $request->hasSession() && $request->session()->has('superadmin_preview_tenant_slug');
        $modoConsolaMaestra = $esPortalMaestro && ! $enPreview;

        $this->tenantContext->set($tenant);
        $this->tenantContext->setMasterPortal($modoConsolaMaestra);
        View::share('currentTenant', $tenant);
        View::share('isMasterPortal', $modoConsolaMaestra);

        // Guardia Cross-Tenant: un usuario no Super-Admin jamás puede operar en otra barbería
        $user = $request->user();
        if (
            $tenant &&
            $user &&
            ! (method_exists($user, 'puedeVerBitacora') && $user->puedeVerBitacora()) &&
            $user->tenant_id !== null &&
            (int) $user->tenant_id !== (int) $tenant->id &&
            ! $request->is('logout')
        ) {
            BitacoraService::registrar(
                modulo: 'autenticacion',
                accion: 'acceso_cross_tenant_bloqueado',
                descripcion: "Sesión cross-tenant bloqueada para {$user->email} (tenant {$user->tenant_id}) intentando acceder a {$tenant->nombre} (tenant {$tenant->id}).",
                detalles: ['user_tenant_id' => $user->tenant_id, 'target_tenant_id' => $tenant->id],
                nivel: 'alerta',
                entidadTipo: 'Usuario',
                entidadId: $user->id,
                actor: $user
            );

            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect('/')->with('error', 'Tu sesión no pertenece a esta barbería. Inicia sesión nuevamente.');
        }

        return $next($request);
    }

    private function resolveFromRequest(Request $request): ?Tenant
    {
        $host = strtolower(trim($request->getHost()));

        // 1. Previsualización de Super-Admin (1 clic desde /super-admin, funciona en local y producción)
        if ($request->hasSession() && $request->session()->has('superadmin_preview_tenant_slug')) {
            $user = $request->user();
            if ($user && method_exists($user, 'puedeVerBitacora') && $user->puedeVerBitacora()) {
                $previewSlug = (string) $request->session()->get('superadmin_preview_tenant_slug', '');
                if ($previewSlug !== '') {
                    $byPreview = Tenant::where('slug', $previewSlug)->first();
                    if ($byPreview && $byPreview->activo) {
                        return $byPreview;
                    }
                    $request->session()->forget('superadmin_preview_tenant_slug');
                }
            }
        }

        // 2. Selector por query (?tenant=slug) con prioridad en entorno local/testing
        if (app()->environment(['local', 'testing'])) {
            $requestedSlug = trim((string) $request->query('tenant', ''));
            if ($requestedSlug !== '') {
                $byQuery = Tenant::where('slug', $requestedSlug)->first();
                if ($byQuery) {
                    $request->session()->put('dev_tenant_slug', $byQuery->slug);
                    $request->session()->forget('superadmin_preview_tenant_slug');

                    return $byQuery;
                }
            }

            $sessionSlug = (string) $request->session()->get('dev_tenant_slug', '');
            if ($sessionSlug !== '') {
                $bySession = Tenant::where('slug', $sessionSlug)->first();
                if ($bySession) {
                    return $bySession;
                }
            }
        }

        // 2. Coincidencia exacta por dominio personalizado (ej. dannysbarbershop.com o dannys-barbershop.up.railway.app)
        if ($host !== '' && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
            $byDomain = Tenant::where('dominio_custom', $host)->first();
            if ($byDomain) {
                return $byDomain;
            }
        }

        // 3. Coincidencia por subdominio (slug.dominio.com)
        $subdomain = $this->extractSubdomain($host);
        if ($subdomain !== null) {
            $bySlug = Tenant::where('slug', $subdomain)->first();
            if ($bySlug) {
                return $bySlug;
            }
        }

        // 4. Fallback al primer tenant activo (garantiza 0 regresiones en Danny's BarberShop)
        $fallback = Tenant::where('activo', true)->orderBy('id')->first()
            ?? Tenant::orderBy('id')->first();

        // Protección opcional ante host externo desconocido cuando el tenant fallback tiene CMS público activo:
        // No afecta local (*.test, localhost, 127.0.0.1), dominios técnicos de Railway (*.up.railway.app),
        // portal maestro (admin.*), ni tenants con el CMS apagado.
        if (
            $fallback
            && $this->isUnknownExternalHost($host)
            && $fallback->cmsActivo()
        ) {
            $request->attributes->set('tenant_unknown_host', true);
            if (filter_var(env('TENANT_STRICT_HOST_RESOLUTION', false), FILTER_VALIDATE_BOOLEAN)) {
                abort(404, 'Sitio no encontrado para este dominio.');
            }
        }

        return $fallback;
    }

    private function isUnknownExternalHost(string $host): bool
    {
        if (
            $host === ''
            || app()->environment(['local', 'testing'])
            || filter_var($host, FILTER_VALIDATE_IP)
            || in_array($host, ['localhost', '127.0.0.1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.up.railway.app')
            || $this->isMasterAdminHost($host)
        ) {
            return false;
        }

        return true;
    }

    private function extractSubdomain(string $host): ?string
    {
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $baseDomain = strtolower(trim((string) config('app.base_domain', ''), " .\t\n\r\0\x0B"));
        if ($baseDomain !== '' && str_ends_with($host, '.' . $baseDomain)) {
            $sub = substr($host, 0, -strlen('.' . $baseDomain));
            if ($sub !== '' && ! str_contains($sub, '.') && ! in_array($sub, ['www', 'api', 'admin'], true)) {
                return $sub;
            }

            return null;
        }

        $parts = explode('.', $host);
        if (count($parts) < 3) {
            return null;
        }

        $candidate = $parts[0];
        if (in_array($candidate, ['www', 'api', 'admin'], true)) {
            return null;
        }

        return $candidate;
    }

    private function isMasterAdminHost(string $host): bool
    {
        $host = strtolower(trim($host));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        $baseDomain = strtolower(trim((string) config('app.base_domain', ''), " .\t\n\r\0\x0B"));
        if ($baseDomain !== '' && $host === 'admin.' . $baseDomain) {
            return true;
        }

        return str_starts_with($host, 'admin.');
    }
}
