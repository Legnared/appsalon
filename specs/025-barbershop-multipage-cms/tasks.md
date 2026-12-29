# Tasks — Spec 025: Sitio Web Multipágina Administrable (Mini-CMS)

> **Regla de ejecución:** Todo en local. Cero dependencias nuevas. Sin commits, push ni cambios en Railway. **Parada obligatoria al finalizar la Fase 1** para revisión y visto bueno antes de iniciar la Fase 2.

---

## Fase 1 — Base, Feature Flag, Enrutamiento y Layout Público *(STOP tras completar T1.7)*
- [x] **T1.1.** Agregar `'sitio_web_cms'` a `App\Services\FeatureManager::CATALOG` con default **`false`** en todos los planes (`trial`, `mensual`, `anual`) y exponerlo en `/super-admin`.
- [x] **T1.2.** Crear migración aditiva reversible para `sitio_paginas`, `sitio_menu_items` y `sitio_medios` (con columna `disk` configurable y `tenant_id` indexado).
- [x] **T1.3.** Crear modelos `SitioPagina`, `SitioMenuItem` y `SitioMedio` (`BelongsToTenant`, resolución de URL vía `Storage::disk($this->disk)->url(...)`) y helpers `sitioConfig()` / `cmsActivo()` en `App\Models\Tenant`.
- [x] **T1.4.** Crear `App\Services\SitioCmsService` (lista de `SLUGS_RESERVADOS`, carga de Inicio/página publicada con soporte `?preview=1` para dueño, menú público filtrado, inicializador de Home base sin subidas nuevas) y documentar/preparar guardia opcional `TENANT_STRICT_HOST_RESOLUTION` en `ResolveTenant.php`.
- [x] **T1.5.** Actualizar `routes/web.php`, `bootstrap/app.php` y `SitioPublicoController`:
  - `GET /` muestra Inicio si `cmsActivo()` y Login si no.
  - `GET /login` y `POST /login` operativos; **`POST /` conservado** para compatibilidad.
  - `redirectGuestsTo` dinámico preservando `intended('/cita')` con CMS activo y apagado.
  - Ruta final `GET /{slug}` restringida a `[a-z0-9\-]+` con 404 limpio.
- [x] **T1.6.** Crear `resources/js/Layouts/PublicSiteLayout.jsx` (navbar con *"Reservar Cita"* + *"Iniciar sesión"* o *"Mi cuenta"/"Ir al panel"* si hay sesión, footer, herencia de los 3 temas y `--tenant-accent`), `Pages/Sitio/PaginaPublica.jsx`, `Components/Sitio/SeccionRenderer.jsx` y `resources/scss/layout/_sitio-publico.scss`.
- [x] **T1.7 (Verificación Fase 1 + PARADA):**
  - Ejecutar `php -l`, `npm run build` y pruebas locales de rutas (`/` sin CMS, `/?preview=1&tenant=dannys` con CMS). *(Validado por el usuario en local)*

---

## Fase 2A — Diseño Visual del Sitio Público (Tokens del Panel, Hero Slider, Tarjetas Uiverse, Animaciones Scroll) *(STOP tras T2A.5)*
> *Restricción:* Sin dependencias nuevas, sin subidas de imágenes nuevas, cero colores hex/rgb fijos en componentes nuevos (todo desde tokens del panel en `_tenant-theme.scss`).
- [x] **T2A.1 (Paso 0):** Auditar tokens de color, los 3 temas (`rustico_editorial`, `moderno_urbano`, `boutique_claro`), `--tenant-accent`/`--tenant-on-accent`, `AccessibilityToggle` y exponer tokens semánticos `--theme-*` reutilizables en `resources/scss/layout/_tenant-theme.scss`.
- [x] **T2A.2:** Definir estructura `slides` en la sección `hero` dentro de `SitioCmsService` (usando solo portada y fotos existentes de servicios/public/img; lista para ser editada en Fase 2B).
- [x] **T2A.3:** Crear `HeroSlider.jsx` (carrusel fullscreen con promos, fade/slide, autoplay con pausa en hover/focus y botón de pausa, indicadores, flechas, swipe con Pointer Events, parallax por `transform`, LCP en primer slide y modo estático si hay 1 slide).
- [x] **T2A.4:** Crear `FlipServiceCard.jsx` (adaptación Uiverse `selfish-owl-57` con licencia MIT, `rotateX` + `perspective` + `cubic-bezier(0.175, 0.885, 0.32, 1.275)`, fluido con CSS Grid + `aspect-ratio`, teclado + `aria-expanded` + tap móvil) y hook `useScrollReveal.js` (`IntersectionObserver` bidireccional + `useParallax` con `requestAnimationFrame` passive + `prefers-reduced-motion`).
- [x] **T2A.5 (Verificación Fase 2A + PARADA):** Reescrito `_sitio-publico.scss` con 0 hex/rgb fijos, navbar transparente con transición suave al scroll (`.is-transparent` → `.is-scrolled`), Hero `100svh` con overlay dual, píldora discreta de vista previa, `php -l` y `npm run build` limpios, WCAG AA verificado y **aprobado visualmente por el usuario en local**.

---

## Fase 2B — Panel `/admin/sitio` (Página de Inicio Editable) *(STOP tras T2B.4)*
> *Restricción:* Sin biblioteca de medios ni subidas nuevas; reutiliza únicamente `logo_url`, `hero_url` y fotos existentes de servicios/barberos del tenant.
- [x] **T2B.1.** Crear `AdminSitioController` (`index`, `actualizarConfiguracion`, `guardarInicio`) protegido con `['auth', 'admin', 'feature:sitio_web_cms']` y rutas en `routes/web.php`.
- [x] **T2B.2.** Agregar acceso **"Mi Sitio Web"** en `AppSidebar.jsx` (solo `admin` + `useFeature('sitio_web_cms')`) y ajustar estado activo de `/admin` en `AppSidebar.jsx` y `BottomTabBar.jsx`.
- [x] **T2B.3.** Crear vista `/admin/sitio` (`Pages/Admin/Sitio/Index.jsx` + `_sitio-admin.scss` con 0 hex/rgb fijos) con interruptor de publicación en `/`, datos de contacto/redes/mapa/footer, editor estructurado de slides del Hero (imágenes existentes) y secciones de la Home (activar/desactivar, reordenar `↑`/`↓`, textos y botones) y botón **Vista Previa** (`/?preview=1`).
- [x] **T2B.4 (Verificación Fase 2B + PARADA):** `php -l`, 0 colores fijos, scrollbar fino del sidebar ajustado y `npm run build` limpios. Aprobado por el usuario para continuar con Fase 3.

---

## Fase 3 — Páginas Multipágina y Menú *(Fases posteriores)*
- [ ] **T3.1.** CRUD de páginas en `/admin/sitio/paginas` (Servicios, Productos, Galería, Nosotros, Promociones, Contacto, Personalizada) con estados `borrador`/`publicado` y validación de slugs reservados.
- [ ] **T3.2.** Gestor de Menú Header/Footer (`/admin/sitio/menu`) con manejo seguro de páginas eliminadas o en borrador.
- [ ] **T3.3.** Página 404 estilizada con marca del tenant (`Pages/Errors/NotFound.jsx`).

---

## Fase 4 — Biblioteca de Medios, Optimización WebP y Persistencia *(Fases posteriores)*
> *Condición de cierre:* No dar por terminada hasta confirmar con el usuario que el **Railway Volume** está montado en `/var/www/html/storage/app/public` y persiste tras redeploy.
- [ ] **T4.1.** Crear `MediaStorageService` (disco configurable vía `FILESYSTEM_CMS_DISK`, columna `disk`, listo para R2) e `ImageOptimizerService` (PHP `gd` → WebP máx. 1600px, 0 dependencias).
- [ ] **T4.2.** Crear Biblioteca de Medios en `/admin/sitio/medios`, selector de imágenes en el editor de páginas y bloque público `galeria`.
- [ ] **T4.3.** Confirmación de persistencia en Railway Volume.

---

## Fase 5 — SEO Técnico *(Fases posteriores)*
- [ ] **T5.1.** Meta tags dinámicos (`description`, `canonical`, Open Graph, Twitter Card) y JSON-LD `BarberShop` inyectados desde servidor en `resources/views/app.blade.php` para rutas públicas del CMS.
- [ ] **T5.2.** Endpoints dinámicos `/sitemap.xml` (solo páginas publicadas del tenant) y `/robots.txt` (bloqueando rutas privadas).

---

## Fase 6 — Pulido, Caché y Seguridad *(Fases posteriores)*
- [ ] **T6.1.** Caché por tenant con invalidación automática al editar CMS, marca, servicios u horarios.
- [ ] **T6.2.** Auditoría en `BitacoraService` y pruebas de aislamiento cross-tenant (`barberia` vs `demo`).
