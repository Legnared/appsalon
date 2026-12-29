<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\FeatureManager;
use App\Services\SitioCmsService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SitioPublicoController extends Controller
{
    public function homeOrLogin(
        Request $request,
        TenantContext $tenantContext,
        FeatureManager $featureManager,
        SitioCmsService $cmsService,
        AuthController $authController,
    ): Response|RedirectResponse {
        $tenant = $tenantContext->current();

        if (! $tenant || $tenantContext->isMasterPortal()) {
            return $authController->showLogin($request);
        }

        $esPreviewDueno = $this->puedePrevisualizar($request, $tenant, $featureManager);

        if (! $tenant->cmsActivo() && ! $esPreviewDueno) {
            return $authController->showLogin($request);
        }

        $pagina = $cmsService->resolverInicio($tenant, $esPreviewDueno);

        return $this->renderPagina($tenant, $pagina, $cmsService, $esPreviewDueno);
    }

    public function pagina(
        Request $request,
        string $slug,
        TenantContext $tenantContext,
        FeatureManager $featureManager,
        SitioCmsService $cmsService,
    ): Response {
        $tenant = $tenantContext->current();

        if (! $tenant || $tenantContext->isMasterPortal()) {
            abort(404);
        }

        $esPreviewDueno = $this->puedePrevisualizar($request, $tenant, $featureManager);

        if (! $tenant->cmsActivo() && ! $esPreviewDueno) {
            abort(404);
        }

        if ($cmsService->esSlugReservado($slug)) {
            abort(404);
        }

        $pagina = $cmsService->resolverPorSlug($tenant, $slug, $esPreviewDueno);
        if (! $pagina) {
            abort(404);
        }

        return $this->renderPagina($tenant, $pagina, $cmsService, $esPreviewDueno);
    }

    private function puedePrevisualizar(Request $request, Tenant $tenant, FeatureManager $featureManager): bool
    {
        if (! $request->boolean('preview')) {
            return false;
        }

        if (! $featureManager->active('sitio_web_cms', $tenant)) {
            return false;
        }

        $user = $request->user();

        return (bool) ($user && ($user->admin || (method_exists($user, 'puedeVerBitacora') && $user->puedeVerBitacora())));
    }

    private function renderPagina(
        Tenant $tenant,
        array $pagina,
        SitioCmsService $cmsService,
        bool $esPreview,
    ): Response {
        $secciones = is_array($pagina['secciones'] ?? null) ? $pagina['secciones'] : [];

        return Inertia::render('Sitio/PaginaPublica', [
            'pagina' => $pagina,
            'sitio' => $tenant->sitioConfig(),
            'menu' => $cmsService->buildMenuPublico($tenant),
            'dinamico' => $cmsService->buildDatosDinamicos($tenant, $secciones),
            'esPreview' => $esPreview,
        ]);
    }
}
