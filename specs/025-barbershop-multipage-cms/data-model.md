# Modelo de Datos — Spec 025: Sitio Web Multipágina Administrable (Mini-CMS)

Todas las tablas nuevas son **aditivas** (no alteran `usuarios`, `servicios`, `citas`, `citasServicios`, `pagos`, `horarios_laborales`, `barbero_ausencias` ni `barbero_pausas`) y aplican aislamiento estricto mediante el trait `App\Models\Concerns\BelongsToTenant`.

---

## 1. Configuración Global del Sitio (sin tabla nueva)
Se almacena dentro de la columna JSON existente `tenants.configuracion_extra['sitio']`:

```json
{
  "habilitado": false,
  "etiqueta_superior": "EST. BARBER SHOP",
  "direccion": "",
  "ciudad": "",
  "telefono_publico": "",
  "google_maps_url": "",
  "instagram_url": "",
  "facebook_url": "",
  "tiktok_url": "",
  "footer_texto": "",
  "mostrar_boton_reservar_nav": true,
  "seo_titulo_default": "",
  "seo_descripcion_default": ""
}
```

- **Regla de activación efectiva:** Un tenant sirve su sitio web en `/` únicamente si `FeatureManager::enabled('sitio_web_cms') === true` **Y** `configuracion_extra['sitio']['habilitado'] === true`.
- **Imágenes reutilizadas en Fase 1–2:** `tenants.logo` (`logo_url`) y `tenants.hero_imagen` (`hero_url`).

---

## 2. Tabla `sitio_paginas`
Almacena las páginas administrables de cada barbería y sus secciones estructuradas.

| Columna | Tipo | Restricciones / Detalles |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | PK, auto-increment |
| `tenant_id` | `BIGINT UNSIGNED` | FK → `tenants.id` (`ON DELETE CASCADE`) |
| `slug` | `VARCHAR(80)` | Normalizado (`a-z0-9-`), validado contra `SLUGS_RESERVADOS` |
| `titulo` | `VARCHAR(120)` | Obligatorio |
| `tipo_plantilla` | `VARCHAR(30)` | `'inicio' \| 'servicios' \| 'productos' \| 'galeria' \| 'nosotros' \| 'contacto' \| 'promociones' \| 'personalizada'` |
| `es_inicio` | `BOOLEAN` | Default `false` (solo 1 página activa marcada como inicio por tenant) |
| `estado` | `VARCHAR(20)` | `'borrador' \| 'publicado'`, default `'borrador'` |
| `secciones` | `JSON` | Arreglo ordenado de bloques estructurados (`[{ id, tipo, visible, orden, datos }]`) |
| `seo_titulo` | `VARCHAR(120)` | Nullable (fallback a `titulo` + nombre del tenant) |
| `seo_descripcion` | `VARCHAR(255)` | Nullable |
| `seo_imagen` | `VARCHAR(255)` | Nullable (fallback a `hero_url` del tenant) |
| `orden` | `SMALLINT UNSIGNED` | Default `0` |
| `publicado_en` | `TIMESTAMP` | Nullable |
| `created_at` / `updated_at` | `TIMESTAMP` | Laravel timestamps |

**Índices:**
- `UNIQUE(tenant_id, slug)`
- `INDEX(tenant_id, estado, es_inicio)`

### Esquema de `secciones` (JSON tipado, sin HTML crudo)
Tipos soportados de forma incremental:
- `hero`: `{ etiqueta, titulo, subtitulo, boton_primario_texto, usar_portada_tenant, slides: [{ id, etiqueta_promo, titulo, subtitulo, imagen_url, boton_primario_texto, boton_primario_url, mostrar_whatsapp }] }`
  *(En Fase 2A/2B `imagen_url` reutiliza únicamente la portada del tenant, imágenes de servicios existentes o estáticos de `/img/*`; en Fase 4 podrá vincularse a `sitio_medios`.)*
- `catalogo_servicios`: `{ titulo, subtitulo, limite, mostrar_boton_reservar }` *(lee dinámicamente `servicios` con `tipo='servicio'` y `activo=true`)*
- `catalogo_productos`: `{ titulo, subtitulo, limite }` *(lee dinámicamente `servicios` con `tipo='producto'` y `activo=true`)*
- `horarios_ubicacion`: `{ titulo, subtitulo, mostrar_mapa, mostrar_whatsapp }` *(lee dinámicamente `horarios_laborales` + `configuracion_extra['sitio']`)*
- `nosotros`: `{ titulo, texto, destacado }`
- `cta_reservar`: `{ titulo, subtitulo, boton_texto }` *(enlaza a `/cita`)*
- `promociones` *(Fase 3)*: `{ titulo, items: [{ titulo, descripcion, vigencia, etiqueta }] }`
- `galeria` *(Fase 4)*: `{ titulo, subtitulo, categoria, limite }` *(lee `sitio_medios`)*
- `equipo_barberos` *(Fase 3)*: `{ titulo, subtitulo }` *(lee `usuarios` barberos activos)*

---

## 3. Tabla `sitio_menu_items`
Controla la navegación de Header y Footer por barbería.

| Columna | Tipo | Restricciones / Detalles |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | PK, auto-increment |
| `tenant_id` | `BIGINT UNSIGNED` | FK → `tenants.id` (`ON DELETE CASCADE`) |
| `ubicacion` | `VARCHAR(20)` | `'header' \| 'footer'`, default `'header'` |
| `etiqueta` | `VARCHAR(60)` | Texto visible en el menú |
| `tipo_destino` | `VARCHAR(20)` | `'pagina' \| 'reservar' \| 'url_externa'` |
| `pagina_id` | `BIGINT UNSIGNED` | Nullable, FK → `sitio_paginas.id` (`ON DELETE SET NULL`) |
| `url_externa` | `VARCHAR(255)` | Nullable (solo esquemas `http://` o `https://`) |
| `abrir_nueva_pestana` | `BOOLEAN` | Default `false` |
| `orden` | `SMALLINT UNSIGNED` | Default `0` |
| `visible` | `BOOLEAN` | Default `true` |
| `created_at` / `updated_at` | `TIMESTAMP` | Laravel timestamps |

**Índices:**
- `INDEX(tenant_id, ubicacion, orden)`

---

## 4. Tabla `sitio_medios` *(Creada en migración base; UI de subida y biblioteca hasta Fase 4)*
Diseñada con **disco configurable** (`disk`) para operar inicialmente sobre Railway Volume (`public`) y migrar a Cloudflare R2 (`s3`) sin cambiar el esquema ni las referencias.

| Columna | Tipo | Restricciones / Detalles |
| --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | PK, auto-increment |
| `tenant_id` | `BIGINT UNSIGNED` | FK → `tenants.id` (`ON DELETE CASCADE`) |
| `titulo` | `VARCHAR(120)` | Nullable |
| `alt_text` | `VARCHAR(160)` | Nullable (accesibilidad y SEO) |
| `categoria` | `VARCHAR(30)` | `'galeria' \| 'hero' \| 'nosotros' \| 'promocion' \| 'general'`, default `'galeria'` |
| `disk` | `VARCHAR(20)` | Default `'public'` (resuelto vía `Storage::disk($medio->disk)->url($medio->ruta)`) |
| `ruta` | `VARCHAR(255)` | Relativa al disco, ej. `tenants/{tenant_id}/cms/{uuid}.webp` (nunca ruta absoluta del SO) |
| `mime_type` | `VARCHAR(40)` | Default `'image/webp'` |
| `peso_bytes` | `INT UNSIGNED` | Default `0` |
| `ancho` | `SMALLINT UNSIGNED` | Nullable |
| `alto` | `SMALLINT UNSIGNED` | Nullable |
| `orden` | `SMALLINT UNSIGNED` | Default `0` |
| `visible_galeria` | `BOOLEAN` | Default `true` |
| `created_at` / `updated_at` | `TIMESTAMP` | Laravel timestamps |

**Índices:**
- `INDEX(tenant_id, categoria, visible_galeria, orden)`
