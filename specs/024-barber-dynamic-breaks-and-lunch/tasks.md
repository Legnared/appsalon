# Tasks — Spec 024: Pausas Dinámicas, Comida Habitual y Cobertura entre Barberos

## Fase A — Datos y Modelo
- [x] **T1.** Crear migración reversible `database/migrations/2026_01_01_000018_create_barbero_pausas_table.php` (tabla `barbero_pausas` + columnas `comida_inicio` y `comida_duracion_minutos` en `usuarios`).
- [x] **T2.** Crear modelo `app/Models/BarberoPausa.php` (`BelongsToTenant`, relaciones, lógica en `America/Mexico_City`: `ventanasDelDia`, `pausasActivasAhora`, `detectarConflictos`, recorte a `hora_cierre`) y actualizar `$fillable`/`casts` en `app/Models/Usuario.php`.

## Fase B — Backend y Rutas
- [x] **T3.** Crear `app/Http/Controllers/BarberoPausaController.php` (`crear`, `actualizar`, `terminar`, `confirmar`, `guardarComidaHabitual`, `cubrirCita`) con validación multi-tenant, cero empalmes en cobertura y registro en `BitacoraService`.
- [x] **T4.** Registrar rutas en `routes/web.php` bajo `middleware(['auth', 'staff'])` (y `confirmar` restringida a `admin`).
- [x] **T5.** Enganchar `BarberoPausa::ventanasDelDia()` en `APIController::disponibilidad()` devolviendo metadatos de aviso suave **sin bloquear** slots (`disponible` intacto; `APIController::guardar()` sin rechazo 422).
- [x] **T6.** Actualizar `AdminController::index()` (pasar `pausasDelDia`, `colegasActivos`, `miComidaHabitual`) y `CitaController::index()` (pasar `pausasEnCurso`).

## Fase C — Frontend (React + Wayfinder + SASS)
- [x] **T7.** Crear `resources/js/Components/PausasBarberoPanel.jsx` (pausa rápida 15/30/60 min, hora de inicio opcional, comida habitual, extender/acortar/terminar, confirmación del barber master, resolución de conflictos con cobertura de colega / reprogramación / WhatsApp) e integrarlo en `resources/js/Pages/Admin/Index.jsx`.
- [x] **T8.** Actualizar `resources/js/Pages/Cita/Index.jsx` para mostrar aviso suave informativo de pausas en curso y el aviso no-bloqueante debajo del selector al elegir un horario en comida/pausa.

## Fase D — Validación y Cierre Local
- [x] **T9.** Ejecutar migración en base de datos local, `php -l` en todos los archivos PHP y `npm run build` (Wayfinder + Vite).
- [x] **T10.** Ejecutar suite de verificación lógica para los 5 casos clave (pausa cruzando citas, reasignación sin empalmes, pausa al final de jornada, varios barberos ausentes y aviso al cliente sin bloqueo) — 11/11 PASS.
- [x] **T11.** Verificación local de servidor (`http://appsalon.test` HTTP 200) y actualización de `tasks.md` (pendiente solo vistazo visual interactivo del usuario en móvil/escritorio).
