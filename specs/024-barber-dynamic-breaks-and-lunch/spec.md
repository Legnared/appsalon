# Spec 024: Pausas Dinámicas, Hora de Comida Habitual y Cobertura entre Barberos

## 1. Propósito
Permitir que los barberos (con horario corrido) y el barber master (dueño) registren y coordinen **pausas cortas dinámicas** durante el día (comida, salida breve de 15/30/60 min) y **horas de comida habituales** por barbero, **sin bloquear** la reserva del cliente (avisando suavemente) y facilitando la **cobertura directa entre barberos** cuando una cita coincide con una pausa.

## 2. Reglas de Negocio (Decisiones del Dueño)

1. **Entidad separada (sin tocar Spec 022):**
   - Las ausencias de día completo / vacaciones (`barbero_ausencias`, Spec 022) permanecen intactas y siguen bloqueando el día completo.
   - Las pausas del día viven en su propia tabla `barbero_pausas` (`BarberoPausa`, multi-tenant con `BelongsToTenant`).

2. **Coordinación Barbero ↔ Barber Master (sin bloqueo):**
   - El barbero registra su pausa (después de avisarlo con el barber master). La pausa entra en vigor **de inmediato** con `estado = 'pendiente'` (no bloquea al barbero mientras espera).
   - El barber master ve el aviso en su panel `/admin` y puede marcar **`Enterado / Confirmar`** en 1 clic (`estado = 'confirmada'`, `confirmado_por_id`, `confirmado_en`).
   - Si el barber master registra la pausa directamente (para sí mismo o para un barbero), se guarda directamente como `estado = 'confirmada'`.

3. **Dos tipos de pausa:**
   - **Hora de comida habitual por barbero:** campos opcionales `comida_inicio` (`TIME`) y `comida_duracion_minutos` (ej. `60`) en `usuarios`. Aplica automáticamente en días laborales salvo que exista una pausa de `tipo = 'comida'` registrada para esa fecha puntual (que la sustituye/mueve solo ese día).
   - **Pausas dinámicas del día (`barbero_pausas`):** accesos rápidos desde *ahora* (`15 min`, `30 min`, `Salgo a comer 1 h`) + selector opcional de hora de inicio dentro del mismo día. Se pueden **extender**, **acortar** o **terminar antes de tiempo** (`finalizada_en`).

4. **Experiencia del cliente — AVISAR, NO BLOQUEAR:**
   - Los horarios en `/cita` siguen mostrándose corridos y **reservables** (`disponible: true` mientras no exista empalme con otra cita ni día cerrado/vacaciones).
   - Cuando el cliente selecciona una hora que coincide con la comida habitual o una pausa del barbero, se muestra debajo del selector un **aviso suave informativo** (ej. *"Es posible que a esta hora el barbero esté ausente por comida u otra salida breve"*).
   - El aviso **jamás impide** avanzar ni confirmar la reserva (`APIController::guardar()` NO rechaza con `422` por pausa/comida).

5. **Detección de conflictos, cobertura directa entre barberos y WhatsApp:**
   - Al registrar o extender una pausa, y en la vista diaria `/admin`, el sistema detecta las citas que caen dentro de la ventana de pausa/comida.
   - El **dueño** o el **barbero dueño de la cita** puede reasignarla directamente a un colega libre del mismo tenant (`POST /api/citas/{cita}/cubrir`).
   - El backend valida que el barbero sustituto pertenezca al mismo tenant, esté activo, y **no** tenga cita empalmada, ausencia de día completo ni pausa/comida en esa hora.
   - Si no hay colegas libres, ofrece **reprogramar** horario y/o abrir **WhatsApp con mensaje prellenado** al cliente (sin envío de correo ni costos extra).
   - Toda creación, confirmación, ajuste, finalización y cobertura queda registrada en `BitacoraService`.

6. **Zona horaria:**
   - Todo cálculo de *"ahora"*, fecha actual y minutos restantes usa explícitamente `America/Mexico_City`.
