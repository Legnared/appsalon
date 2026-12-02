# Data Model — Spec 024: Pausas Dinámicas y Comida Habitual

## 1. Nueva tabla `barbero_pausas`
Migración reversible: `database/migrations/2026_01_01_000018_create_barbero_pausas_table.php`

| Columna | Tipo | Detalles |
| :--- | :--- | :--- |
| `id` | `bigIncrements` | PK |
| `tenant_id` | `foreignId nullable` | FK → `tenants(id)` `nullOnDelete` (aislamiento multi-tenant) |
| `barbero_id` | `foreignId` | FK → `usuarios(id)` `cascadeOnDelete` |
| `creado_por_id` | `foreignId nullable` | FK → `usuarios(id)` `nullOnDelete` |
| `tipo` | `string(20)` | `'pausa'` (default) o `'comida'` (sustituye la comida habitual de ese día) |
| `motivo` | `string(100) nullable` | Ej. `"Comida"`, `"Salida breve"`, `"Pausa rápida"` |
| `inicia_en` | `dateTime` | Inicio de la pausa en hora local (`America/Mexico_City`) |
| `termina_en` | `dateTime` | Fin estimado de la pausa en hora local (`America/Mexico_City`) |
| `finalizada_en` | `dateTime nullable` | Si se termina antes de tiempo, marca fin real y libera la pausa |
| `estado` | `string(20)` | `'pendiente'` (registrada por barbero) o `'confirmada'` (registrada/confirmada por dueño) |
| `confirmado_por_id` | `foreignId nullable` | FK → `usuarios(id)` `nullOnDelete` |
| `confirmado_en` | `dateTime nullable` | Momento de confirmación del barber master |
| `created_at` / `updated_at` | `timestamps` | Auditoría estándar |

**Índices:**
- `pausas_tenant_barbero_rango_idx`: `['tenant_id', 'barbero_id', 'inicia_en', 'termina_en']`
- `pausas_tenant_estado_idx`: `['tenant_id', 'estado']`

## 2. Columnas aditivas en `usuarios` (Comida habitual por barbero)
Incluidas en la misma migración (con guards `Schema::hasColumn` para reversibilidad limpia):

| Columna | Tipo | Detalles |
| :--- | :--- | :--- |
| `comida_inicio` | `time nullable` | Hora habitual de comida del barbero (ej. `14:00:00`). `NULL` = sin comida fija configurada |
| `comida_duracion_minutos` | `unsignedSmallInteger nullable` | Duración habitual en minutos (ej. `60`, rango `15..180`) |

## 3. Reglas de vigencia y resolución de ventanas del día
Para un `barbero_id` en una `fecha` (`Y-m-d`) en zona horaria `America/Mexico_City`:
1. **Pausas registradas (`barbero_pausas`):** registros donde `finalizada_en IS NULL` y `DATE(inicia_en) = $fecha`.
2. **Comida habitual efectiva:** si el barbero tiene `comida_inicio` y `comida_duracion_minutos > 0`, **y NO existe** una pausa de `tipo = 'comida'` (activa o ya finalizada hoy) para ese barbero en esa `fecha`, se agrega virtualmente la ventana `[comida_inicio, comida_inicio + comida_duracion_minutos]` con `origen = 'comida_habitual'`.
3. **Recorte al cierre de jornada:** si `termina_en` excede `hora_cierre` de `HorarioLaboral::porDia($diaSemana)`, la ventana efectiva de aviso/conflicto se acota hasta `hora_cierre` (nunca invade el día siguiente).
4. **Traslape con un slot o cita:** dado un `slotMin` (o hora de cita) y el `$intervalo` del día, existe coincidencia si `slotMin < pausaFinMin && (slotMin + intervalo) > pausaInicioMin`.
