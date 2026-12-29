<?php

namespace App\Services;

use App\Models\HorarioLaboral;
use App\Models\Servicio;
use App\Models\SitioMenuItem;
use App\Models\SitioPagina;
use App\Models\Tenant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SitioCmsService
{
    public const SLUGS_RESERVADOS = [
        'login',
        'logout',
        'saas',
        'olvide',
        'reestablecer',
        'crear-cuenta',
        'mensaje',
        'confirmar-cuenta',
        'cita',
        'mi-perfil',
        'admin',
        'servicios',
        'barberos',
        'clientes',
        'horarios',
        'mi-marca',
        'bitacora',
        'super-admin',
        'api',
        'storage',
        'img',
        'build',
        'up',
        'sitemap.xml',
        'robots.txt',
        'sitio',
        'reservar',
    ];

    public const DIAS_SEMANA = [
        0 => 'Domingo',
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
    ];

    public function normalizarSlug(string $slug): string
    {
        return Str::slug(trim($slug));
    }

    public function esSlugReservado(string $slug): bool
    {
        return in_array(strtolower(trim($slug)), self::SLUGS_RESERVADOS, true);
    }

    public function tablasDisponibles(): bool
    {
        return Schema::hasTable('sitio_paginas') && Schema::hasTable('sitio_menu_items');
    }

    public function defaultHomeSections(Tenant $tenant): array
    {
        $config = $tenant->sitioConfig();
        $marca = $tenant->nombre ?: 'BarberShop';
        $tagline = $tenant->tagline ?: 'Corte Clásico · Barba · Estilo Artesanal';

        $fotosServicios = Servicio::where('tenant_id', $tenant->id)
            ->where('activo', true)
            ->whereNotNull('imagen')
            ->orderBy('id')
            ->limit(2)
            ->get()
            ->map(fn (Servicio $s) => [
                'nombre' => $s->nombre,
                'imagen_url' => $s->imagen_url,
                'precio' => (float) $s->precio,
            ])
            ->filter(fn (array $item) => ! empty($item['imagen_url']))
            ->values()
            ->all();

        $slides = [
            [
                'id' => 'slide-principal',
                'etiqueta_promo' => $config['etiqueta_superior'] ?: 'EST. BARBER SHOP',
                'titulo' => $marca,
                'subtitulo' => $tagline,
                'imagen_url' => $tenant->hero_url,
                'boton_primario_texto' => 'Reservar mi Cita',
                'boton_primario_url' => '/cita',
                'mostrar_whatsapp' => true,
            ],
        ];

        if (! empty($fotosServicios[0])) {
            $slides[] = [
                'id' => 'slide-promo-servicio',
                'etiqueta_promo' => 'SERVICIO DESTACADO',
                'titulo' => $fotosServicios[0]['nombre'],
                'subtitulo' => 'Agenda en segundos con tu barbero favorito y asegura tu lugar sin filas.',
                'imagen_url' => $fotosServicios[0]['imagen_url'],
                'boton_primario_texto' => 'Agendar Ahora',
                'boton_primario_url' => '/cita',
                'mostrar_whatsapp' => true,
            ];
        }

        if (! empty($fotosServicios[1])) {
            $slides[] = [
                'id' => 'slide-promo-experiencia',
                'etiqueta_promo' => 'EXPERIENCIA DE BARBERÍA',
                'titulo' => $fotosServicios[1]['nombre'],
                'subtitulo' => 'Precisión, toalla caliente y productos de cuidado masculino seleccionados.',
                'imagen_url' => $fotosServicios[1]['imagen_url'],
                'boton_primario_texto' => 'Ver Horarios y Reservar',
                'boton_primario_url' => '/cita',
                'mostrar_whatsapp' => false,
            ];
        }

        return [
            [
                'id' => 'hero-principal',
                'tipo' => 'hero',
                'visible' => true,
                'orden' => 1,
                'datos' => [
                    'etiqueta' => $config['etiqueta_superior'] ?: 'EST. BARBER SHOP',
                    'titulo' => $marca,
                    'subtitulo' => $tagline,
                    'boton_primario_texto' => 'Reservar mi Cita',
                    'usar_portada_tenant' => true,
                    'slides' => $slides,
                ],
            ],
            [
                'id' => 'servicios-destacados',
                'tipo' => 'catalogo_servicios',
                'visible' => true,
                'orden' => 2,
                'datos' => [
                    'titulo' => 'Nuestros Servicios',
                    'subtitulo' => 'Cortes, perfilado de barba y cuidado clásico ejecutados con precisión.',
                    'limite' => 6,
                    'mostrar_boton_reservar' => true,
                ],
            ],
            [
                'id' => 'productos-destacados',
                'tipo' => 'catalogo_productos',
                'visible' => true,
                'orden' => 3,
                'datos' => [
                    'titulo' => 'Productos de Cuidado Masculino',
                    'subtitulo' => 'Mantén tu estilo todos los días con nuestra selección de barbería.',
                    'limite' => 4,
                ],
            ],
            [
                'id' => 'horarios-ubicacion',
                'tipo' => 'horarios_ubicacion',
                'visible' => true,
                'orden' => 4,
                'datos' => [
                    'titulo' => 'Horarios y Ubicación',
                    'subtitulo' => 'Agenda en línea en segundos o visítanos en nuestra sucursal.',
                    'mostrar_mapa' => true,
                    'mostrar_whatsapp' => true,
                ],
            ],
            [
                'id' => 'cta-final',
                'tipo' => 'cta_reservar',
                'visible' => true,
                'orden' => 5,
                'datos' => [
                    'titulo' => '¿Listo para tu próximo corte?',
                    'subtitulo' => 'Elige a tu barbero favorito, horario y servicio en menos de un minuto.',
                    'boton_texto' => 'Agendar Cita Ahora',
                ],
            ],
        ];
    }

    public function resolverInicio(Tenant $tenant, bool $permitirBorrador = false): array
    {
        if ($this->tablasDisponibles()) {
            $query = SitioPagina::where('tenant_id', $tenant->id)
                ->where('es_inicio', true);

            if (! $permitirBorrador) {
                $query->where('estado', SitioPagina::ESTADO_PUBLICADO);
            }

            $pagina = $query->orderBy('id')->first();
            if ($pagina) {
                return $this->serializarPagina($pagina, $tenant);
            }
        }

        return [
            'id' => null,
            'slug' => 'inicio',
            'titulo' => $tenant->nombre ?: 'Inicio',
            'tipo_plantilla' => 'inicio',
            'es_inicio' => true,
            'estado' => SitioPagina::ESTADO_PUBLICADO,
            'secciones' => $this->defaultHomeSections($tenant),
            'seo' => [
                'titulo' => $tenant->sitioConfig()['seo_titulo_default'] ?: $tenant->nombre,
                'descripcion' => $tenant->sitioConfig()['seo_descripcion_default'] ?: ($tenant->tagline ?: ''),
                'imagen' => $tenant->hero_url,
            ],
        ];
    }

    public function resolverPorSlug(Tenant $tenant, string $slug, bool $permitirBorrador = false): ?array
    {
        $limpio = $this->normalizarSlug($slug);
        if ($limpio === '' || $this->esSlugReservado($limpio) || ! $this->tablasDisponibles()) {
            return null;
        }

        $query = SitioPagina::where('tenant_id', $tenant->id)
            ->where('slug', $limpio);

        if (! $permitirBorrador) {
            $query->where('estado', SitioPagina::ESTADO_PUBLICADO);
        }

        $pagina = $query->first();

        return $pagina ? $this->serializarPagina($pagina, $tenant) : null;
    }

    public function buildMenuPublico(Tenant $tenant): array
    {
        $header = [];
        $footer = [];

        if ($this->tablasDisponibles()) {
            $items = SitioMenuItem::with('pagina:id,slug,titulo,estado,es_inicio')
                ->where('tenant_id', $tenant->id)
                ->where('visible', true)
                ->orderBy('orden')
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                $resuelto = $this->resolverDestinoMenu($item);
                if ($resuelto === null) {
                    continue;
                }

                if ($item->ubicacion === SitioMenuItem::UBICACION_FOOTER) {
                    $footer[] = $resuelto;
                } else {
                    $header[] = $resuelto;
                }
            }
        }

        if ($header === []) {
            $header[] = [
                'id' => 'default-inicio',
                'etiqueta' => 'Inicio',
                'href' => '/',
                'externo' => false,
                'abrir_nueva_pestana' => false,
                'tipo_destino' => 'pagina',
            ];
        }

        return [
            'header' => $header,
            'footer' => $footer,
        ];
    }

    public function buildDatosDinamicos(Tenant $tenant, array $secciones): array
    {
        $tiposActivos = collect($secciones)
            ->filter(fn ($s) => is_array($s) && ($s['visible'] ?? true))
            ->pluck('tipo')
            ->unique()
            ->all();

        $servicios = [];
        if (in_array('catalogo_servicios', $tiposActivos, true)) {
            $servicios = Servicio::where('tenant_id', $tenant->id)
                ->where('activo', true)
                ->where(function ($q) {
                    $q->where('tipo', 'servicio')->orWhereNull('tipo');
                })
                ->orderBy('id')
                ->get()
                ->map(fn (Servicio $s) => [
                    'id' => $s->id,
                    'nombre' => $s->nombre,
                    'precio' => (float) $s->precio,
                    'descripcion' => $s->descripcion,
                    'duracion_minutos' => $s->duracion_minutos,
                    'imagen_url' => $s->imagen_url,
                ])
                ->values()
                ->all();
        }

        $productos = [];
        if (in_array('catalogo_productos', $tiposActivos, true)) {
            $productos = Servicio::where('tenant_id', $tenant->id)
                ->where('activo', true)
                ->where('tipo', 'producto')
                ->orderBy('id')
                ->get()
                ->map(fn (Servicio $p) => [
                    'id' => $p->id,
                    'nombre' => $p->nombre,
                    'precio' => (float) $p->precio,
                    'descripcion' => $p->descripcion,
                    'stock' => $p->stock,
                    'imagen_url' => $p->imagen_url,
                ])
                ->values()
                ->all();
        }

        $horarios = [];
        if (in_array('horarios_ubicacion', $tiposActivos, true)) {
            $horarios = HorarioLaboral::where('tenant_id', $tenant->id)
                ->orderBy('dia_semana')
                ->get()
                ->map(fn (HorarioLaboral $h) => [
                    'dia_semana' => (int) $h->dia_semana,
                    'dia_nombre' => self::DIAS_SEMANA[(int) $h->dia_semana] ?? 'Día',
                    'activo' => (bool) $h->activo,
                    'hora_apertura' => $h->hora_apertura ? substr((string) $h->hora_apertura, 0, 5) : null,
                    'hora_cierre' => $h->hora_cierre ? substr((string) $h->hora_cierre, 0, 5) : null,
                ])
                ->values()
                ->all();
        }

        return [
            'servicios' => $servicios,
            'productos' => $productos,
            'horarios' => $horarios,
        ];
    }

    private function serializarPagina(SitioPagina $pagina, Tenant $tenant): array
    {
        $secciones = is_array($pagina->secciones) && count($pagina->secciones) > 0
            ? $pagina->secciones
            : ($pagina->es_inicio ? $this->defaultHomeSections($tenant) : []);

        usort($secciones, fn ($a, $b) => ((int) ($a['orden'] ?? 0)) <=> ((int) ($b['orden'] ?? 0)));

        $sitioConfig = $tenant->sitioConfig();

        return [
            'id' => $pagina->id,
            'slug' => $pagina->slug,
            'titulo' => $pagina->titulo,
            'tipo_plantilla' => $pagina->tipo_plantilla,
            'es_inicio' => (bool) $pagina->es_inicio,
            'estado' => $pagina->estado,
            'secciones' => array_values($secciones),
            'seo' => [
                'titulo' => $pagina->seo_titulo ?: ($sitioConfig['seo_titulo_default'] ?: $pagina->titulo),
                'descripcion' => $pagina->seo_descripcion ?: ($sitioConfig['seo_descripcion_default'] ?: ($tenant->tagline ?: '')),
                'imagen' => $pagina->seo_imagen ?: $tenant->hero_url,
            ],
        ];
    }

    private function resolverDestinoMenu(SitioMenuItem $item): ?array
    {
        if ($item->tipo_destino === SitioMenuItem::DESTINO_RESERVAR) {
            return [
                'id' => $item->id,
                'etiqueta' => $item->etiqueta,
                'href' => '/cita',
                'externo' => false,
                'abrir_nueva_pestana' => false,
                'tipo_destino' => 'reservar',
            ];
        }

        if ($item->tipo_destino === SitioMenuItem::DESTINO_URL_EXTERNA) {
            $url = trim((string) $item->url_externa);
            if ($url === '' || ! preg_match('#^https?://#i', $url)) {
                return null;
            }

            return [
                'id' => $item->id,
                'etiqueta' => $item->etiqueta,
                'href' => $url,
                'externo' => true,
                'abrir_nueva_pestana' => (bool) $item->abrir_nueva_pestana,
                'tipo_destino' => 'url_externa',
            ];
        }

        // Destino página interna: solo visible si existe y está publicada
        $pagina = $item->pagina;
        if (! $pagina || ! $pagina->estaPublicada()) {
            return null;
        }

        return [
            'id' => $item->id,
            'etiqueta' => $item->etiqueta,
            'href' => $pagina->es_inicio ? '/' : '/' . ltrim($pagina->slug, '/'),
            'externo' => false,
            'abrir_nueva_pestana' => false,
            'tipo_destino' => 'pagina',
        ];
    }
}
