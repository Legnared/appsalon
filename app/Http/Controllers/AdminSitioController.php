<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use App\Models\SitioPagina;
use App\Models\Tenant;
use App\Services\BitacoraService;
use App\Services\SitioCmsService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminSitioController extends Controller
{
    private const TIPOS_SECCION_INICIO = [
        'hero',
        'catalogo_servicios',
        'catalogo_productos',
        'horarios_ubicacion',
        'nosotros',
        'cta_reservar',
    ];

    public function index(TenantContext $tenantContext, SitioCmsService $cmsService): Response
    {
        $tenant = $tenantContext->current();
        abort_unless($tenant instanceof Tenant, 404);

        $paginaInicio = $cmsService->resolverInicio($tenant, true);

        // Asegurar que exista la sección 'nosotros' disponible en el editor (oculta por defecto si no estaba)
        $secciones = is_array($paginaInicio['secciones'] ?? null) ? $paginaInicio['secciones'] : [];
        $tieneNosotros = collect($secciones)->contains(fn ($s) => ($s['tipo'] ?? '') === 'nosotros');
        if (! $tieneNosotros) {
            $secciones[] = [
                'id' => 'nosotros-inicio',
                'tipo' => 'nosotros',
                'visible' => false,
                'orden' => count($secciones) + 1,
                'datos' => [
                    'titulo' => 'Sobre Nosotros',
                    'destacado' => 'Tradición, precisión y trato personalizado en cada visita.',
                    'texto' => "En {$tenant->nombre} cuidamos cada detalle de tu corte y barba para que salgas con tu mejor versión.",
                ],
            ];
        }
        $paginaInicio['secciones'] = array_values($secciones);

        $imagenesExistentes = $this->imagenesExistentesDelTenant($tenant);

        $previewUrl = app()->environment(['local', 'testing'])
            ? '/?preview=1&tenant=' . urlencode($tenant->slug)
            : '/?preview=1';

        return Inertia::render('Admin/Sitio/Index', [
            'sitioConfig' => $tenant->sitioConfig(),
            'paginaInicio' => $paginaInicio,
            'imagenesExistentes' => $imagenesExistentes,
            'previewUrl' => $previewUrl,
            'publicUrl' => $tenant->publicUrl(),
            'cmsPublicado' => $tenant->cmsActivo(),
        ]);
    }

    public function actualizarConfiguracion(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $tenant = $tenantContext->current();
        abort_unless($tenant instanceof Tenant, 404);

        $validated = $request->validate([
            'habilitado' => ['required', 'boolean'],
            'etiqueta_superior' => ['nullable', 'string', 'max:60'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'ciudad' => ['nullable', 'string', 'max:100'],
            'telefono_publico' => ['nullable', 'string', 'max:40'],
            'google_maps_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'instagram_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'facebook_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'tiktok_url' => ['nullable', 'string', 'max:255', 'regex:#^https?://#i'],
            'footer_texto' => ['nullable', 'string', 'max:250'],
            'mostrar_boton_reservar_nav' => ['required', 'boolean'],
            'seo_titulo_default' => ['nullable', 'string', 'max:120'],
            'seo_descripcion_default' => ['nullable', 'string', 'max:255'],
        ], [
            'google_maps_url.regex' => 'El enlace de Google Maps debe iniciar con http:// o https://.',
            'instagram_url.regex' => 'El enlace de Instagram debe iniciar con http:// o https://.',
            'facebook_url.regex' => 'El enlace de Facebook debe iniciar con http:// o https://.',
            'tiktok_url.regex' => 'El enlace de TikTok debe iniciar con http:// o https://.',
        ]);

        $extra = is_array($tenant->configuracion_extra) ? $tenant->configuracion_extra : [];
        $extra['sitio'] = array_merge($tenant->sitioConfig(), [
            'habilitado' => (bool) $validated['habilitado'],
            'etiqueta_superior' => trim((string) ($validated['etiqueta_superior'] ?? '')) ?: 'EST. BARBER SHOP',
            'direccion' => trim((string) ($validated['direccion'] ?? '')),
            'ciudad' => trim((string) ($validated['ciudad'] ?? '')),
            'telefono_publico' => trim((string) ($validated['telefono_publico'] ?? '')),
            'google_maps_url' => trim((string) ($validated['google_maps_url'] ?? '')),
            'instagram_url' => trim((string) ($validated['instagram_url'] ?? '')),
            'facebook_url' => trim((string) ($validated['facebook_url'] ?? '')),
            'tiktok_url' => trim((string) ($validated['tiktok_url'] ?? '')),
            'footer_texto' => trim((string) ($validated['footer_texto'] ?? '')),
            'mostrar_boton_reservar_nav' => (bool) $validated['mostrar_boton_reservar_nav'],
            'seo_titulo_default' => trim((string) ($validated['seo_titulo_default'] ?? '')),
            'seo_descripcion_default' => trim((string) ($validated['seo_descripcion_default'] ?? '')),
        ]);

        $tenant->update(['configuracion_extra' => $extra]);

        BitacoraService::registrar(
            modulo: 'sitio_cms',
            accion: 'configuracion_sitio_actualizada',
            descripcion: "Configuración del sitio web actualizada para '{$tenant->nombre}' (publicado: " . ($extra['sitio']['habilitado'] ? 'sí' : 'no') . ').',
            detalles: ['tenant_id' => $tenant->id, 'habilitado' => $extra['sitio']['habilitado']],
            nivel: 'exito',
            entidadTipo: 'Tenant',
            entidadId: $tenant->id
        );

        $msg = $extra['sitio']['habilitado']
            ? 'Configuración guardada. Tu sitio web ya está publicado en la página principal (/).'
            : 'Configuración guardada. Tu sitio permanece en modo privado/borrador (solo visible en Vista Previa).';

        return back()->with('exito', $msg);
    }

    public function guardarInicio(Request $request, TenantContext $tenantContext, SitioCmsService $cmsService): RedirectResponse
    {
        $tenant = $tenantContext->current();
        abort_unless($tenant instanceof Tenant, 404);

        if (! $cmsService->tablasDisponibles()) {
            return back()->withErrors(['sitio' => 'Falta ejecutar la migración de tablas del CMS (php artisan migrate).']);
        }

        $validated = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'estado' => ['required', 'in:borrador,publicado'],
            'seo_titulo' => ['nullable', 'string', 'max:120'],
            'seo_descripcion' => ['nullable', 'string', 'max:255'],
            'secciones' => ['required', 'array', 'min:1', 'max:12'],
            'secciones.*.id' => ['required', 'string', 'max:60'],
            'secciones.*.tipo' => ['required', 'string', 'in:' . implode(',', self::TIPOS_SECCION_INICIO)],
            'secciones.*.visible' => ['required', 'boolean'],
            'secciones.*.orden' => ['required', 'integer', 'min:1', 'max:50'],
            'secciones.*.datos' => ['nullable', 'array'],
        ], [
            'titulo.required' => 'El título de la página de Inicio es obligatorio.',
        ]);

        $seccionesLimpias = [];
        foreach ($validated['secciones'] as $idx => $sec) {
            $tipo = (string) $sec['tipo'];
            $rawDatos = is_array($sec['datos'] ?? null) ? $sec['datos'] : [];

            $seccionesLimpias[] = [
                'id' => preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) $sec['id']) ?: "{$tipo}-" . ($idx + 1),
                'tipo' => $tipo,
                'visible' => (bool) $sec['visible'],
                'orden' => $idx + 1,
                'datos' => $this->sanitizarDatosSeccion($tipo, $rawDatos, $tenant),
            ];
        }

        $pagina = SitioPagina::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'es_inicio' => true,
            ],
            [
                'tenant_id' => $tenant->id,
                'slug' => 'inicio',
                'titulo' => trim($validated['titulo']),
                'tipo_plantilla' => 'inicio',
                'es_inicio' => true,
                'estado' => $validated['estado'],
                'secciones' => $seccionesLimpias,
                'seo_titulo' => trim((string) ($validated['seo_titulo'] ?? '')) ?: null,
                'seo_descripcion' => trim((string) ($validated['seo_descripcion'] ?? '')) ?: null,
                'orden' => 1,
                'publicado_en' => $validated['estado'] === SitioPagina::ESTADO_PUBLICADO ? now() : null,
            ]
        );

        BitacoraService::registrar(
            modulo: 'sitio_cms',
            accion: 'inicio_actualizado',
            descripcion: "Página de Inicio del sitio web guardada para '{$tenant->nombre}' ({$pagina->estado}).",
            detalles: ['tenant_id' => $tenant->id, 'pagina_id' => $pagina->id, 'secciones' => count($seccionesLimpias)],
            nivel: 'exito',
            entidadTipo: 'SitioPagina',
            entidadId: $pagina->id
        );

        return back()->with('exito', 'Página de Inicio actualizada correctamente.');
    }

    private function sanitizarDatosSeccion(string $tipo, array $datos, Tenant $tenant): array
    {
        return match ($tipo) {
            'hero' => $this->sanitizarHero($datos, $tenant),
            'catalogo_servicios' => [
                'titulo' => $this->textoPlano($datos['titulo'] ?? 'Nuestros Servicios', 120),
                'subtitulo' => $this->textoPlano($datos['subtitulo'] ?? '', 240),
                'limite' => max(1, min(12, (int) ($datos['limite'] ?? 6))),
                'mostrar_boton_reservar' => (bool) ($datos['mostrar_boton_reservar'] ?? true),
            ],
            'catalogo_productos' => [
                'titulo' => $this->textoPlano($datos['titulo'] ?? 'Productos de Cuidado Masculino', 120),
                'subtitulo' => $this->textoPlano($datos['subtitulo'] ?? '', 240),
                'limite' => max(1, min(12, (int) ($datos['limite'] ?? 4))),
            ],
            'horarios_ubicacion' => [
                'titulo' => $this->textoPlano($datos['titulo'] ?? 'Horarios y Ubicación', 120),
                'subtitulo' => $this->textoPlano($datos['subtitulo'] ?? '', 240),
                'mostrar_mapa' => (bool) ($datos['mostrar_mapa'] ?? true),
                'mostrar_whatsapp' => (bool) ($datos['mostrar_whatsapp'] ?? true),
            ],
            'nosotros' => [
                'titulo' => $this->textoPlano($datos['titulo'] ?? 'Sobre Nosotros', 120),
                'destacado' => $this->textoPlano($datos['destacado'] ?? '', 220),
                'texto' => $this->textoPlano($datos['texto'] ?? '', 1200),
            ],
            'cta_reservar' => [
                'titulo' => $this->textoPlano($datos['titulo'] ?? '¿Listo para tu próximo corte?', 120),
                'subtitulo' => $this->textoPlano($datos['subtitulo'] ?? '', 240),
                'boton_texto' => $this->textoPlano($datos['boton_texto'] ?? 'Agendar Cita Ahora', 60),
            ],
            default => [],
        };
    }

    private function sanitizarHero(array $datos, Tenant $tenant): array
    {
        $rawSlides = is_array($datos['slides'] ?? null) ? $datos['slides'] : [];
        $slides = [];

        foreach (array_slice($rawSlides, 0, 6) as $i => $slide) {
            if (! is_array($slide)) {
                continue;
            }
            $imgUrl = $this->sanitizarUrlImagen((string) ($slide['imagen_url'] ?? ''), $tenant->hero_url);
            $ctaUrl = $this->sanitizarUrlDestino((string) ($slide['boton_primario_url'] ?? '/cita'));

            $slides[] = [
                'id' => preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) ($slide['id'] ?? '')) ?: 'slide-' . ($i + 1),
                'etiqueta_promo' => $this->textoPlano($slide['etiqueta_promo'] ?? '', 60),
                'titulo' => $this->textoPlano($slide['titulo'] ?? $tenant->nombre, 120),
                'subtitulo' => $this->textoPlano($slide['subtitulo'] ?? '', 240),
                'imagen_url' => $imgUrl,
                'boton_primario_texto' => $this->textoPlano($slide['boton_primario_texto'] ?? 'Reservar mi Cita', 60),
                'boton_primario_url' => $ctaUrl,
                'mostrar_whatsapp' => (bool) ($slide['mostrar_whatsapp'] ?? true),
            ];
        }

        if ($slides === []) {
            $slides[] = [
                'id' => 'slide-principal',
                'etiqueta_promo' => $tenant->sitioConfig()['etiqueta_superior'] ?: 'EST. BARBER SHOP',
                'titulo' => $tenant->nombre,
                'subtitulo' => $tenant->tagline ?: 'Corte Clásico · Barba · Estilo Artesanal',
                'imagen_url' => $tenant->hero_url,
                'boton_primario_texto' => 'Reservar mi Cita',
                'boton_primario_url' => '/cita',
                'mostrar_whatsapp' => true,
            ];
        }

        return [
            'etiqueta' => $slides[0]['etiqueta_promo'],
            'titulo' => $slides[0]['titulo'],
            'subtitulo' => $slides[0]['subtitulo'],
            'boton_primario_texto' => $slides[0]['boton_primario_texto'],
            'usar_portada_tenant' => true,
            'slides' => $slides,
        ];
    }

    private function textoPlano(mixed $valor, int $maxLen): string
    {
        $limpio = strip_tags(trim((string) $valor));

        return mb_substr($limpio, 0, $maxLen);
    }

    private function sanitizarUrlDestino(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '/cita';
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return '/cita';
    }

    private function sanitizarUrlImagen(string $url, string $fallback): string
    {
        $url = trim($url);
        if ($url === '') {
            return $fallback;
        }
        if ((str_starts_with($url, '/') && ! str_starts_with($url, '//')) || preg_match('#^https?://#i', $url)) {
            return $url;
        }

        return $fallback;
    }

    private function imagenesExistentesDelTenant(Tenant $tenant): array
    {
        $opciones = [
            [
                'label' => 'Portada actual de tu barbería',
                'url' => $tenant->hero_url,
                'origen' => 'Marca',
            ],
        ];

        if ($tenant->hero_url !== '/img/1.webp') {
            $opciones[] = [
                'label' => 'Portada editorial clásica',
                'url' => '/img/1.webp',
                'origen' => 'Base',
            ];
        }

        $serviciosConFoto = Servicio::where('tenant_id', $tenant->id)
            ->whereNotNull('imagen')
            ->orderBy('id')
            ->get(['id', 'nombre', 'tipo', 'imagen']);

        foreach ($serviciosConFoto as $serv) {
            if (! $serv->imagen_url) {
                continue;
            }
            $opciones[] = [
                'label' => $serv->nombre,
                'url' => $serv->imagen_url,
                'origen' => ($serv->tipo === 'producto') ? 'Producto' : 'Servicio',
            ];
        }

        return collect($opciones)->unique('url')->values()->all();
    }
}
