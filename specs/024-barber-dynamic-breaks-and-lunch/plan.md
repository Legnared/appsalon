# Plan Técnico — Spec 024: Pausas Dinámicas y Comida Habitual

## 1. Principios y Restricciones
- **Constitución Spec Kit:** Laravel 12 + Inertia + React + **Laravel Wayfinder** (cero URLs hardcodeadas en React) + SASS puro (sin Tailwind/Bootstrap ni dependencias nuevas).
- **Solo local:** sin commit, push ni cambios a producción/Railway.
- **No tocar `barbero_ausencias` (Spec 022):** las vacaciones de día completo siguen bloqueando el día como hoy.
- **Multi-Tenant (`BelongsToTenant`):** todas las consultas, pausas y reasignaciones validan pertenencia al tenant activo.

## 2. Arquitectura Backend

### 2.1 Modelo `App\Models\BarberoPausa` + actualización mínima de `App\Models\Usuario`
- `BarberoPausa` usa `BelongsToTenant`, relaciones `barbero()`, `creadoPor()`, `confirmadoPor()`.
- Helpers estáticos en zona horaria `America/Mexico_City`:
  - `ventanasDelDia(int $barberoId, string $fecha): array` → combina pausas registradas del día (`finalizada_en IS NULL`) + comida habitual del barbero (si no fue movida/sustituida ese día por una pausa `tipo = 'comida'`).
  - `pausasActivasAhora(): Collection` → pausas en curso en este instante (`inicia_en <= $ahora && termina_en > $ahora && finalizada_en IS NULL`) para banners informativos.
  - `detectarConflictos(int $barberoId, string $fecha, int $inicioMin, int $finMin): array` → devuelve citas del barbero que caen en la ventana + barberos sustitutos realmente libres (activos, mismo tenant, sin ausencia de día completo, sin pausa/comida en esa hora y sin cita empalmada).
- En `Usuario.php`: agregar `'comida_inicio'` y `'comida_duracion_minutos'` a `$fillable` y cast `'comida_duracion_minutos' => 'integer'`.

### 2.2 Controlador `App\Http\Controllers\BarberoPausaController`
Rutas en `routes/web.php` dentro de `Route::middleware(['auth', 'staff'])`:
- `POST /api/pausas` (`crear`):
  - Si el usuario es solo barbero, fuerza `barbero_id = $user->id` y `estado = 'pendiente'`.
  - Si es admin (barber master), permite elegir cualquier barbero del tenant y guarda `estado = 'confirmada'`, `confirmado_por_id = $user->id`, `confirmado_en = now('America/Mexico_City')`.
  - Si ya existe una pausa activa solapada del mismo barbero, extiende/ajusta la existente o informa limpio sin duplicar.
  - Devuelve JSON `{ ok, pausa, citas_en_conflicto, barberos_disponibles }` y registra en `BitacoraService`.
- `PATCH /api/pausas/{pausa}` (`actualizar`): extiende (`+15 / +30 min`), acorta (`-15 min`) o cambia `termina_en`. Valida dueño o propietario de la pausa. Devuelve conflictos actualizados.
- `POST /api/pausas/{pausa}/terminar` (`terminar`): asigna `finalizada_en = now('America/Mexico_City')`. Valida dueño o propietario.
- `POST /api/pausas/{pausa}/confirmar` (`confirmar`): exclusivo `admin` (barber master); marca `estado = 'confirmada'`, `confirmado_por_id`, `confirmado_en`.
- `POST /api/pausas/comida-habitual` (`guardarComidaHabitual`): guarda `comida_inicio` y `comida_duracion_minutos` del barbero (el barbero la suya; el dueño la de cualquiera del tenant).
- `POST /api/citas/{cita}/cubrir` (`cubrirCita`): bajo `middleware(['auth', 'staff'])`.
  - Autoriza al dueño o al barbero asignado a `$cita`.
  - Permite **reasignar a colega libre** (`nuevo_barbero_id`) o **reprogramar** (`nueva_fecha`, `nueva_hora`).
  - Valida estrictamente que el sustituto pertenezca al tenant, esté activo, no tenga ausencia Spec 022, no tenga pausa/comida en esa hora y no tenga empalme de citas.
  - Registra en `BitacoraService` y devuelve la cita actualizada + URL de WhatsApp prellenado para avisar al cliente.

### 2.3 Enganches no-bloqueantes en disponibilidad y controladores
- `APIController::disponibilidad()`:
  - **NO marca slots como `disponible: false`** por pausas ni comida habitual.
  - En cada slot que traslape con una ventana de `BarberoPausa::ventanasDelDia()`, agrega `aviso_pausa: true`, `aviso_pausa_motivo`, `aviso_pausa_texto`.
  - Si el barbero tiene una pausa en curso ahora mismo, incluye `pausa_en_curso` en la respuesta.
- `APIController::guardar()`: **sin cambios bloqueantes** (el cliente puede reservar libremente aunque haya aviso de pausa/comida).
- `CitaController::index()`: envía `pausasEnCurso` (para aviso suave informativo en `/cita`).
- `AdminController::index()`: envía `pausasDelDia`, `pausasPendientesConfirmacion`, `colegasActivos` (lista de barberos activos del tenant incluso cuando `soloBarbero = true`, para habilitar cobertura entre compañeros) y `miComidaHabitual`.

## 3. Arquitectura Frontend (React + Wayfinder + SASS)
- **Panel Staff (`resources/js/Pages/Admin/Index.jsx`):**
  - Nuevo componente modular `resources/js/Components/PausasBarberoPanel.jsx`:
    - Botones rápidos 1-clic: **`Pausa 15 min`**, **`Pausa 30 min`**, **`Salgo a comer (1 h)`** + opción de hora de inicio del mismo día y configuración rápida de **Hora de comida habitual**.
    - Tarjeta de pausa activa con estado (`Pendiente de confirmar por dueño` / `Confirmada`), hora estimada de regreso y botones **`+15 min`**, **`-15 min`**, **`Ya regresé`**.
    - Vista del Barber Master: lista pausas pendientes de confirmar con botón 1-clic **`Enterado / Confirmar`**.
    - Alerta de **citas en conflicto** con botones directos: **`Cubrir con [Colega libre]`**, **`Reprogramar`** y **`Avisar por WhatsApp`** (mensaje prellenado).
- **Portal Cliente (`resources/js/Pages/Cita/Index.jsx`):**
  - Banner informativo suave si algún barbero está en pausa actualmente.
  - Al seleccionar un horario con `slot.aviso_pausa === true`, mostrar debajo del grid un aviso suave no-bloqueante (*"Es posible que a esta hora el barbero esté ausente por comida u otra salida breve. Puedes continuar con tu reserva normalmente."*).

## 4. Plan de Pruebas y Verificación Local
- Pruebas PHP (script ejecutable de verificación unitaria/integración contra SQLite/lógica pura sin violar la regla de `php artisan test`, o validación directa con PHPUnit si el usuario lo autoriza — recordando que las reglas globales prohíben ejecutar `php artisan test`, así que verificaremos toda la lógica de dominio con un script PHP determinista dedicado en `scratch/` o comando `php` que pruebe los 5 escenarios: pausa que cruza citas, reasignación sin empalmes, pausa al final de la jornada, varios barberos ausentes, y aviso al cliente sin bloqueo).
- `php -l` en todos los archivos PHP + `npm run build` (Wayfinder + Vite).
- Verificación local en móvil y escritorio.
