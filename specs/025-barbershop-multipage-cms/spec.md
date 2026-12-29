# Spec 025: Sitio Web Multipágina Administrable (Mini-CMS Híbrido Multi-Tenant)

## 1. Propósito
Evolucionar **AppSalon (Barbería Shop)** para que cada barbería del SaaS pueda activar opcionalmente un **sitio web multipágina administrable** (Inicio, Servicios, Productos, Galería, Nosotros, Promociones, Contacto y páginas personalizadas), gestionado por el dueño desde `/admin/sitio` sin tocar código, **sin romper ni reemplazar el sistema de reservas (`/cita`)** ni el comportamiento actual de las barberías que no activen el módulo.

## 2. Arquitectura Elegida (Opción C — Híbrido Estructurado)
- **Secciones estructuradas sobre plantillas fijas:** En lugar de un constructor libre tipo page-builder (que permite romper diseños o inyectar HTML/XSS), cada página se compone de **secciones tipadas y reordenables** (Hero, Servicios destacados, Productos, Galería, Nosotros, Promociones, Horarios y Ubicación, CTA Reservar, Texto libre seguro) renderizadas automáticamente sobre las **3 plantillas visuales ya existentes** (`rustico_editorial`, `moderno_urbano`, `boutique_claro`) y el color/logo del tenant.
- **Stack constitucional 100% respetado:** Laravel 12 + Inertia.js + React + Wayfinder + SASS (`dart-sass`). **Cero dependencias nuevas** (sin Tailwind/Bootstrap, sin paquetes CMS externos, sin `league/flysystem-aws-s3-v3`, sin Node SSR).

## 3. Reglas de Negocio (Decisiones Aprobadas)

### 3.1 Modelo Comercial y Activación (`FeatureManager`)
- Se agrega la clave `sitio_web_cms` a `App\Services\FeatureManager::CATALOG`.
- **Desactivado por defecto en todos los planes (`trial`, `mensual`, `anual`) y en todos los tenants existentes.** No se asigna automáticamente a ningún plan todavía.
- El Super-Admin lo habilita manualmente por barbería en `/super-admin/barberias/{tenant}/editar`.
- Adicionalmente, el dueño controla un interruptor propio `configuracion_extra['sitio']['habilitado']` (`true|false`) para poder armar sus páginas en borrador antes de publicar su sitio web en `/`.

### 3.2 Convivencia de Rutas (`/` vs `/login` y `/{slug}`)
1. **Con CMS inactivo** (`sitio_web_cms = false` **o** `sitio.habilitado !== true`):
   - `GET /`, `POST /`, `/cita`, `/admin`, `/login` y todo el flujo actual se comportan **exactamente igual que hoy (cero regresiones)**.
2. **Con CMS activo** (`sitio_web_cms = true` **y** `sitio.habilitado === true`):
   - `GET /` renderiza la página de **Inicio** publicada del tenant (`es_inicio = true`, `estado = 'publicado'`).
   - El acceso de clientes/staff vive en **`GET /login`** y **`POST /login`**.
   - **`POST /` sigue funcionando** (apuntando a `AuthController::login` con el mismo `throttle:10,1`) para no romper formularios, clientes o favoritos existentes.
   - **Navbar pública obligatoria:** Incluye botón principal *"Reservar Cita"* y enlace visible **"Iniciar sesión"** (`/login`); si el visitante ya tiene sesión activa, muestra **"Mi cuenta"** (cliente → `/cita` o `/mi-perfil`) o **"Ir al panel"** (dueño/barbero → `/admin`).
   - **`redirectGuestsTo` y `intended`:** Cuando un visitante no autenticado intenta entrar a `/cita`, Laravel lo redirige a la ruta de login correspondiente (`/` sin CMS, `/login` con CMS) y, tras autenticarse, `redirect()->intended(...)` lo lleva automáticamente de regreso a `/cita`. Debe verificarse con pruebas tanto con CMS activo como apagado.
3. **Rutas dinámicas `/{slug}` y slugs reservados:**
   - Registradas al final de `routes/web.php` restringidas a `[a-z0-9\-]+`.
   - Slugs reservados bloqueados en validación y enrutamiento: `login`, `logout`, `saas`, `olvide`, `reestablecer`, `crear-cuenta`, `mensaje`, `confirmar-cuenta`, `cita`, `mi-perfil`, `admin`, `servicios`, `barberos`, `clientes`, `horarios`, `mi-marca`, `bitacora`, `super-admin`, `api`, `storage`, `img`, `build`, `up`, `sitemap.xml`, `robots.txt`, `sitio`, `reservar`.
   - Si un slug no existe para el tenant actual o está en `borrador` (salvo preview autenticado del dueño `?preview=1`), responde `404` limpio con la identidad visual del tenant.

### 3.3 Protección ante Host Desconocido cuando el CMS está Activo
- **Problema detectado en auditoría:** En `ResolveTenant::resolveFromRequest()`, el paso 4 hace fallback al Tenant #1 cuando un host no coincide con `dominio_custom` ni con un subdominio `slug`.
- **Solución propuesta (sin romper el comportamiento actual):**
  - El fallback al Tenant #1 se mantiene intacto en entornos locales (`localhost`, `127.0.0.1`, `*.test`), en el dominio técnico por defecto de Railway (`*.up.railway.app`) y para cualquier tenant cuyo CMS esté apagado.
  - Cuando llega un **host externo desconocido** en producción (que no coincide con ningún `dominio_custom`, ningún `slug.{APP_BASE_DOMAIN}`, ni `admin.*`, ni `*.up.railway.app`) y el tenant fallback tiene el CMS activo, `ResolveTenant` marcará `$request->attributes->set('unknown_host', true)` o devolverá **`404` neutro** si se activa una bandera explícita `TENANT_STRICT_HOST_RESOLUTION=true` (por defecto `false` hasta validar los hosts activos en Railway). Así se evita que un dominio mal apuntado muestre el sitio web público del Tenant #1 sin romper ningún entorno actual.

### 3.4 Roles y Permisos
- **Dueño (`admin`):** Único rol del tenant que puede gestionar `/admin/sitio` (páginas, secciones, menú, configuración del sitio y medios).
- **Barbero (`staff` sin `admin`):** Sin acceso a `/admin/sitio` (redirigido por middleware `admin`).
- **Super-Admin (`bitacora_admin`):** Activa/desactiva el feature flag `sitio_web_cms` en `/super-admin` y puede previsualizar tenants.
- **Público anónimo:** Solo lee páginas en `estado = 'publicado'` del tenant resuelto.

### 3.5 Almacenamiento de Imágenes y Persistencia
- **Sin `league/flysystem-aws-s3-v3` por ahora.** Se usará **Railway Volume** montado en `/var/www/html/storage/app/public`.
- **No se asume que el Volume esté montado:** el usuario lo verificará en Railway. **Ninguna fase que dependa de subidas nuevas (Fase 4 en adelante) se dará por terminada hasta confirmar persistencia real en el Volume.**
- **Diseño listo para Cloudflare R2 a futuro:** El servicio de medios y la tabla `sitio_medios` guardan la columna `disk` y resuelven el disco desde configuración (`config('filesystems.cms_disk', 'public')`), sin rutas fijas al disco local, de modo que migrar después a R2/S3 solo requiera instalar el driver y cambiar una variable de entorno.
- **Fase 2 sin subidas nuevas:** En la Fase 2 (Inicio editable), el editor **no** construye la biblioteca de medios ni subidas nuevas; reutiliza únicamente las imágenes ya existentes del tenant (`logo_url` y `hero_url`) y las fotos existentes de `servicios`/`barberos`.

### 3.6 Integración con Reservas y Fuera de Alcance
- El flujo actual de `/cita` no se modifica. Al hacer clic en *"Reservar Cita"* desde el sitio público, el visitante pasa por el flujo vigente (login o registro → regreso automático a `/cita`).
- **Fuera de alcance de Spec 025 (Mejora futura):**
  - Reserva como invitado sin cuenta (*guest checkout*).
  - Migración a Cloudflare R2 / S3.
  - Inertia SSR con runtime Node en producción.
  - Editor WYSIWYG con HTML libre (prohibido por política anti-XSS).

## 4. Especificación Visual y Tokens (Fase 2A — Validada en Local)
1. **Única fuente de color (cero hex/rgb sueltos en el CMS):**
   - Todos los estilos del sitio público (`resources/scss/layout/_sitio-publico.scss`) consumen exclusivamente tokens semánticos `--theme-*` declarados en `resources/scss/layout/_tenant-theme.scss` (`--theme-bg`, `--theme-bg-alt`, `--theme-surface`, `--theme-surface-2`, `--theme-ink`, `--theme-muted`, `--theme-hero-ink`, `--theme-hero-muted`, `--theme-accent`, `--theme-accent-bright`, `--theme-accent-ink`, `--theme-on-accent`, `--theme-border`, `--theme-border-strong`, `--theme-soft`, `--theme-soft-hover`, `--theme-glow`, `--theme-overlay-{strong,mid,soft}`, `--theme-font-{heading,body}`, `--theme-radius-{card,btn}`, `--theme-shadow-card`).
   - Compatible con los 3 temas (`rustico_editorial`, `moderno_urbano`, `boutique_claro`) + `data-custom-theme="true"`, garantizando contraste WCAG AA (fórmula sRGB en `PublicSiteLayout.jsx` y `--theme-accent-ink` oscurecido en `boutique_claro`).
2. **Navbar transparente con transición al scroll y menú flotante (`PublicSiteLayout.jsx`, `AccessibilityToggle.jsx`):**
   - `position: fixed` sobre el Hero en estado `.is-transparent` (degradado superior sutil + texto `--theme-hero-ink`) y transición suave a `.is-scrolled` (`scrollY > 36px` o menú móvil abierto) con `backdrop-filter: blur(16px)`, borde `--theme-border`, sombra y altura compacta (`6.6rem`).
   - Sin píldoras intrusivas de vista previa sobre el Hero: el botón flotante de accesibilidad (`A+`) despliega al clic un menú compacto (`.sitio-a11y-menu`) con opción de aumentar/restaurar texto, acceso *"Ir al panel"* (para staff/admin) e indicador discreto de vista previa cuando `esPreview = true`.
   - Regla `.sitio-main > :first-child:not(.sitio-hero) { padding-top: 11rem; }` para que futuras páginas sin Hero no queden cubiertas por el navbar fijo.
3. **Hero Slider Fullscreen (`HeroSlider.jsx`):**
   - `min-height: 100svh`, overlay cinematográfico dual (vertical + lateral) basado en `--theme-overlay-*` (sin negro puro), parallax por `transform` (`useParallax`), autoplay 6s con pausa automática en hover/focus (sin botón de stop/reproducir), controles **centrados** abajo con flechas más grandes pero discretas (`‹` / `›`) e indicadores en barritas (activa en `--theme-accent`), swipe con Pointer Events, `fetchPriority="high"` en el primer slide (LCP) y `loading="lazy"` en los demás. Con 1 solo slide actúa como hero estático sin controles.
4. **Tarjetas Flip Uiverse (`FlipServiceCard.jsx`):**
   - Adaptación de Uiverse `gharsh11032000/selfish-owl-57` (licencia MIT acreditada en JSX y SASS): `rotateX(-90deg)` → `0deg`, `perspective: 1000px`, `cubic-bezier(0.175, 0.885, 0.32, 1.275)`, `scale(1.03)` + `scale(0)` frontal, grid fluido `auto-fit/minmax` + `aspect-ratio: 4/3`, hover/`focus-visible` en escritorio, tap toggle en móvil, teclado (`Enter`/`Space`/`Escape`) y `aria-expanded`.
5. **Animaciones al Scroll (`useScrollReveal.js`):**
   - `IntersectionObserver` bidireccional (`translate3d` + `opacity` con stagger `--stagger-delay`), `useParallax` (`requestAnimationFrame` + `{ passive: true }`) en Hero y en la franja CTA final, y respeto estricto a `prefers-reduced-motion: reduce`.

## 5. Criterios de Aceptación Globales
1. Con `sitio_web_cms` apagado, `/`, `/login`, `/cita` y `/admin` funcionan idéntico a antes de Spec 025.
2. Con `sitio_web_cms` activo y `sitio.habilitado = true`, `/` muestra el Inicio público del tenant, `/login` y `POST /` autentican correctamente, y `intended('/cita')` funciona en ambos modos.
3. Aislamiento estricto por `tenant_id` en páginas, menú, medios y caché (cero fuga entre barberías).
4. Cero HTML crudo editable (`dangerouslySetInnerHTML` prohibido); todas las URLs externas validadas con esquema `http`/`https`.
5. Cada fase se entrega en local con reporte de verificación y pausa de aprobación antes de pasar a la siguiente.
