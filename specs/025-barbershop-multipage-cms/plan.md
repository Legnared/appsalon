# Plan Técnico — Spec 025: Sitio Web Multipágina Administrable (Mini-CMS Híbrido)

## 1. Estrategia de Implementación por Fases (Con Paradas de Revisión)

El desarrollo se ejecuta **100% en local**, sin commits ni despliegues automáticos, avanzando fase por fase con reporte de verificación y visto bueno explícito del usuario entre fases.

---

### Fase 1: Base, Feature Flag, Modelos y Layout Público *(Entrega #1 — Parada obligatoria al terminar)*
1. **Feature Flag (`app/Services/FeatureManager.php`):**
   - Agregar `'sitio_web_cms'` a `CATALOG` (categoría `'Marca'`) con default **`false`** en `trial`, `mensual` y `anual`.
2. **Base de datos y Modelos:**
   - Crear migración aditiva reversible para `sitio_paginas`, `sitio_menu_items` y `sitio_medios` (ver `data-model.md`).
   - Crear modelos `SitioPagina`, `SitioMenuItem`, `SitioMedio` usando `App\Models\Concerns\BelongsToTenant`.
   - Agregar helper de configuración del sitio en `Tenant` (`sitioConfig()`, `cmsActivo()`).
3. **Servicio Core (`app/Services/SitioCmsService.php`):**
   - Lista canónica de `SLUGS_RESERVADOS`.
   - Resolución de página de inicio y página por slug filtrando `estado = 'publicado'` (o permitiendo `borrador` solo si el dueño autenticado pide `?preview=1`).
   - Construcción de menú público (Header/Footer) ocultando automáticamente ítems cuyas páginas estén en borrador o eliminadas.
   - Seeder/inicializador perezoso de páginas base cuando se habilita el CMS en un tenant.
   - Propuesta/soporte para resolución estricta de hosts desconocidos (`TENANT_STRICT_HOST_RESOLUTION`, default `false`) documentada en `ResolveTenant.php`.
4. **Enrutamiento y Auth (`routes/web.php`, `bootstrap/app.php`, `AuthController.php`):**
   - Agregar `GET /login` (`name('login.form')` o dinámica según estado del CMS) y `POST /login` apuntando a `AuthController::showLogin` / `AuthController::login`.
   - Mantener **`POST /`** apuntando a `AuthController::login` (compatibilidad con favoritos/formularios existentes).
   - `GET /` delega a un punto de entrada limpio (`SitioPublicoController::homeOrLogin`):
     - Si `cmsActivo()` es `true` → renderiza Inicio público.
     - Si `cmsActivo()` es `false` → renderiza `AuthController::showLogin` exactamente como hoy.
   - Ajustar `redirectGuestsTo` en `bootstrap/app.php` para que dirija a `/login` cuando `cmsActivo()` es `true` y a `/` cuando es `false`, preservando `intended('/cita')`.
   - Agregar `Route::get('/{slug}', ...)` al final de `routes/web.php` solo cuando el CMS está activo (de lo contrario `404` estándar).
5. **Frontend Layout Público (sin dependencias nuevas):**
   - Crear `resources/js/Layouts/PublicSiteLayout.jsx` (Header sticky con logo, enlaces de menú, botón **"Reservar Cita"** → `/cita`, enlace **"Iniciar sesión"** → `/login` o **"Mi cuenta"** / **"Ir al panel"** si hay sesión, drawer móvil, Footer y herencia de `--tenant-accent`, `--tenant-on-accent` y `data-design-template`).
   - Crear `resources/js/Pages/Sitio/PaginaPublica.jsx` + `resources/js/Components/Sitio/SeccionRenderer.jsx` (versión base para Hero, Servicios activos desde BD, Productos activos desde BD, Horarios reales desde BD y CTA Reservar).
   - Crear `resources/scss/layout/_sitio-publico.scss` e importarlo en `resources/scss/layout/_index.scss`.
   - *Regla Wayfinder:* Todas las navegaciones/acciones usan imports generados por `@laravel/vite-plugin-wayfinder`.
6. **Verificación de Fase 1 (Reporte antes de Fase 2):**
   - Probar en local con `sitio_web_cms` **apagado**: `/`, `/login`, `/cita`, `/admin`, `POST /`, `redirectGuestsTo` + `intended('/cita')`.
   - Probar en local con `sitio_web_cms` **encendido** + `sitio.habilitado = true`: `/`, `/login`, `POST /`, navbar con *"Iniciar sesión"* vs *"Mi cuenta"/"Ir al panel"*, `intended('/cita')` y 404 en slug inexistente.
   - `php -l` en todos los archivos nuevos/modificados + `npm run build`.
   - **Detenerse y esperar visto bueno del usuario.**

---

### Fase 2: Página de Inicio Editable *(Solo tras aprobación de Fase 1)*
- **Restricción explícita:** **NO** construir biblioteca de medios ni subidas nuevas en esta fase. El editor de Inicio reutiliza únicamente `logo_url` y `hero_url` existentes del tenant (más las fotos existentes de `servicios` y `usuarios`/barberos).
- Crear `AdminSitioController` (`index`, `actualizarConfiguracion`, `editarInicio`, `guardarInicio`) bajo `middleware(['auth', 'admin', 'feature:sitio_web_cms'])`.
- Agregar enlace **"Mi Sitio Web"** en `AppSidebar.jsx` / `BottomTabBar.jsx` visible solo para `admin` con `useFeature('sitio_web_cms')`.
- Panel `/admin/sitio`:
  - Interruptor *"Activar sitio web público en la página principal (`/`)"* + datos de contacto/redes/mapa/footer.
  - Editor estructurado de la página de Inicio: activar/desactivar y reordenar (`↑`/`↓`) secciones (*Hero, Servicios destacados, Productos, Horarios y Ubicación, Nosotros breve, CTA Reservar*), editar textos/botones y abrir **Vista Previa** (`/?preview=1`).
- **Verificación de Fase 2 y parada de revisión.**

---

### Fase 3: Páginas Multipágina y Menú *(Fases posteriores)*
- CRUD completo de páginas en `/admin/sitio/paginas` (Servicios, Productos, Galería, Nosotros, Promociones, Contacto, Personalizada) con estados `borrador`/`publicado`, validación de slugs reservados y 404 estilizado (`Errors/NotFound.jsx`).
- Gestor de Menú Header y Footer (`/admin/sitio/menu`) con manejo seguro de páginas en borrador o eliminadas.

---

### Fase 4: Biblioteca de Medios, Optimización WebP y Persistencia *(Fases posteriores)*
- Servicio `MediaStorageService` usando `config('filesystems.cms_disk', 'public')` y guardando `disk` en `sitio_medios` (sin rutas locales hardcodeadas, listo para migrar a Cloudflare R2 después).
- `ImageOptimizerService` con extensión PHP **`gd`** ya instalada en el contenedor (redimensionado máx. `1600px` + compresión WebP calidad 82, 0 dependencias).
- Galería pública + selector de medios en el editor de páginas.
- **Condición obligatoria de cierre de Fase 4:** Confirmar con el usuario que el **Railway Volume** está montado en `/var/www/html/storage/app/public` y que las imágenes sobreviven a un redeploy.

---

### Fase 5: SEO Técnico *(Fases posteriores)*
- Meta tags dinámicos (`description`, `canonical`, Open Graph `og:*`, `twitter:card`) y JSON-LD `BarberShop` inyectados desde servidor en `resources/views/app.blade.php` para rutas públicas del CMS (sin Node SSR).
- Rutas dinámicas `/sitemap.xml` (solo páginas publicadas del tenant actual) y `/robots.txt` (bloqueando `/admin`, `/super-admin`, `/cita`, `/api`, `/mi-perfil`, `/horarios`, `/servicios`, `/barberos`, `/clientes`, `/bitacora`).

---

### Fase 6: Pulido, Caché y Seguridad *(Fases posteriores)*
- Caché por tenant (`cms:tenant:{id}:...`) con invalidación automática al editar páginas, menú, marca, servicios u horarios.
- Registro en `BitacoraService` de cambios en el CMS.
- Verificación de aislamiento cross-tenant entre `barberia` y `demo` y revisión responsive móvil/escritorio.

## 2. Configuraciones y Variables de Entorno Previstas
- `FILESYSTEM_CMS_DISK=public` (default `'public'`; a futuro `'s3'` para Cloudflare R2 sin tocar código de negocio).
- `TENANT_STRICT_HOST_RESOLUTION=false` (default `'false'` para cero regresiones; opcional `'true'` en producción para responder 404 a hosts externos no registrados).
- **Cero dependencias nuevas** en `composer.json` y `package.json`.
