<?php

namespace App\Http\Controllers;

use App\Models\BarberoAusencia;
use App\Models\BarberoPausa;
use App\Models\Cita;
use App\Models\HorarioLaboral;
use App\Models\Usuario;
use App\Services\BitacoraService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberoPausaController extends Controller
{
    public function crear(Request $request): JsonResponse
    {
        $user = $request->user();
        $esAdmin = $user && $user->esAdmin();

        $validated = $request->validate([
            'barbero_id' => ['nullable', 'integer'],
            'tipo' => ['nullable', 'in:pausa,comida'],
            'motivo' => ['nullable', 'string', 'max:100'],
            'duracion_minutos' => ['nullable', 'integer', 'min:10', 'max:240'],
            'hora_inicio' => ['nullable', 'date_format:H:i'],
            'hora_fin' => ['nullable', 'date_format:H:i', 'after:hora_inicio'],
        ], [
            'duracion_minutos.min' => 'La pausa mínima es de 10 minutos.',
            'duracion_minutos.max' => 'Para ausencias mayores a 4 horas usa el bloqueo de días en Horarios.',
            'hora_inicio.date_format' => 'Formato de hora de salida inválido (HH:MM).',
            'hora_fin.date_format' => 'Formato de hora de regreso inválido (HH:MM).',
            'hora_fin.after' => 'La hora de regreso debe ser posterior a la hora de salida.',
        ]);

        if (empty($validated['duracion_minutos']) && (empty($validated['hora_inicio']) || empty($validated['hora_fin']))) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Indica una duración o selecciona hora de salida y hora de regreso.',
            ], 422);
        }

        $barberoId = $esAdmin && ! empty($validated['barbero_id'])
            ? (int) $validated['barbero_id']
            : (int) $user->id;

        $barbero = Usuario::barberos()->where('id', $barberoId)->first();
        if (! $barbero) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'El barbero seleccionado no pertenece a esta barbería.',
            ], 422);
        }

        $ahora = BarberoPausa::ahoraMx();
        $fechaHoy = $ahora->toDateString();

        $inicia = ! empty($validated['hora_inicio'])
            ? Carbon::parse("{$fechaHoy} {$validated['hora_inicio']}:00", BarberoPausa::TIMEZONE)
            : $ahora->copy()->second(0);

        if (! empty($validated['hora_inicio']) && ! empty($validated['hora_fin'])) {
            $termina = Carbon::parse("{$fechaHoy} {$validated['hora_fin']}:00", BarberoPausa::TIMEZONE);
            $duracion = (int) $inicia->diffInMinutes($termina, false);
            if ($duracion < 10 || $duracion > 240) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'El rango de pausa debe durar entre 10 minutos y 4 horas.',
                ], 422);
            }
        } else {
            $duracion = (int) $validated['duracion_minutos'];
            $termina = $inicia->copy()->addMinutes($duracion);
        }

        // Acotar al final del mismo día (23:59) para no cruzar a otro día
        $finDia = Carbon::parse("{$fechaHoy} 23:59:00", BarberoPausa::TIMEZONE);
        if ($termina->greaterThan($finDia)) {
            $termina = $finDia;
        }

        $tipo = $validated['tipo'] ?? 'pausa';
        $motivo = trim((string) ($validated['motivo'] ?? ''))
            ?: ($tipo === 'comida' ? 'Hora de comida' : "Pausa {$duracion} min");

        // Evitar duplicados: si ya existe una pausa activa traslapada del mismo barbero, extender/actualizar esa
        $existente = BarberoPausa::where('barbero_id', $barbero->id)
            ->whereNull('finalizada_en')
            ->whereDate('inicia_en', $fechaHoy)
            ->where('inicia_en', '<', $termina->format('Y-m-d H:i:s'))
            ->where('termina_en', '>', $inicia->format('Y-m-d H:i:s'))
            ->first();

        if ($existente) {
            $nuevoFin = $termina->greaterThan($existente->termina_en) ? $termina : $existente->termina_en;
            $existente->update([
                'tipo' => $tipo,
                'motivo' => $motivo,
                'termina_en' => $nuevoFin->format('Y-m-d H:i:s'),
                'estado' => $esAdmin ? 'confirmada' : $existente->estado,
                'confirmado_por_id' => $esAdmin ? $user->id : $existente->confirmado_por_id,
                'confirmado_en' => $esAdmin ? $ahora->format('Y-m-d H:i:s') : $existente->confirmado_en,
            ]);
            $pausa = $existente->fresh(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido']);
            $accionBitacora = 'pausa_extendida_por_traslape';
        } else {
            $pausa = BarberoPausa::create([
                'tenant_id' => app(TenantContext::class)->id(),
                'barbero_id' => $barbero->id,
                'creado_por_id' => $user->id,
                'tipo' => $tipo,
                'motivo' => $motivo,
                'inicia_en' => $inicia->format('Y-m-d H:i:s'),
                'termina_en' => $termina->format('Y-m-d H:i:s'),
                'estado' => $esAdmin ? 'confirmada' : 'pendiente',
                'confirmado_por_id' => $esAdmin ? $user->id : null,
                'confirmado_en' => $esAdmin ? $ahora->format('Y-m-d H:i:s') : null,
            ])->load(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido']);
            $accionBitacora = 'pausa_creada';
        }

        $inicioMin = BarberoPausa::horaAMinutos($pausa->inicia_en->format('H:i')) ?? 0;
        $finMin = BarberoPausa::horaAMinutos($pausa->termina_en->format('H:i')) ?? ($inicioMin + $duracion);
        $conflictos = BarberoPausa::detectarConflictos($barbero->id, $fechaHoy, $inicioMin, $finMin);

        BitacoraService::registrar(
            modulo: 'horarios',
            accion: $accionBitacora,
            descripcion: "Pausa registrada para {$barbero->nombre_completo} ({$pausa->inicia_en->format('H:i')}–{$pausa->termina_en->format('H:i')}, {$pausa->motivo}, estado: {$pausa->estado}).",
            detalles: [
                'pausa_id' => $pausa->id,
                'barbero_id' => $barbero->id,
                'tipo' => $pausa->tipo,
                'motivo' => $pausa->motivo,
                'inicia_en' => $pausa->inicia_en->format('Y-m-d H:i'),
                'termina_en' => $pausa->termina_en->format('Y-m-d H:i'),
                'estado' => $pausa->estado,
                'citas_en_conflicto' => count($conflictos['citas']),
            ],
            nivel: count($conflictos['citas']) > 0 ? 'alerta' : 'info',
            entidadTipo: 'BarberoPausa',
            entidadId: $pausa->id
        );

        return response()->json([
            'ok' => true,
            'mensaje' => $esAdmin
                ? "Pausa confirmada para {$barbero->nombre_completo} hasta las {$pausa->termina_en->format('H:i')} hrs."
                : "Pausa activa hasta las {$pausa->termina_en->format('H:i')} hrs (aviso enviado al barber master).",
            'pausa' => $this->formatearPausa($pausa),
            'citas_en_conflicto' => $conflictos['citas'],
        ]);
    }

    public function actualizar(Request $request, BarberoPausa $pausa): JsonResponse
    {
        $user = $request->user();
        if (! $user->esAdmin() && (int) $pausa->barbero_id !== (int) $user->id) {
            abort(403, 'Solo puedes ajustar tus propias pausas.');
        }

        if ($pausa->finalizada_en !== null) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Esta pausa ya fue finalizada.',
            ], 422);
        }

        $validated = $request->validate([
            'ajuste_minutos' => ['nullable', 'integer', 'between:-120,180'],
            'termina_en_hora' => ['nullable', 'date_format:H:i'],
        ]);

        $fecha = $pausa->inicia_en->toDateString();
        $terminaActual = Carbon::parse($pausa->termina_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);
        $inicia = Carbon::parse($pausa->inicia_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);

        if (! empty($validated['termina_en_hora'])) {
            $nuevoFin = Carbon::parse("{$fecha} {$validated['termina_en_hora']}:00", BarberoPausa::TIMEZONE);
        } else {
            $delta = (int) ($validated['ajuste_minutos'] ?? 15);
            $nuevoFin = $terminaActual->copy()->addMinutes($delta);
        }

        $finDia = Carbon::parse("{$fecha} 23:59:00", BarberoPausa::TIMEZONE);
        if ($nuevoFin->greaterThan($finDia)) {
            $nuevoFin = $finDia;
        }

        if ($nuevoFin->lessThanOrEqualTo($inicia->copy()->addMinutes(5))) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'La hora de regreso debe ser al menos 5 minutos después del inicio. Si ya regresaste, pulsa "Ya regresé".',
            ], 422);
        }

        $antes = $pausa->termina_en->format('H:i');
        $pausa->update([
            'termina_en' => $nuevoFin->format('Y-m-d H:i:s'),
        ]);
        $pausa->load(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido']);

        $inicioMin = BarberoPausa::horaAMinutos($pausa->inicia_en->format('H:i')) ?? 0;
        $finMin = BarberoPausa::horaAMinutos($pausa->termina_en->format('H:i')) ?? 0;
        $conflictos = BarberoPausa::detectarConflictos($pausa->barbero_id, $fecha, $inicioMin, $finMin);

        BitacoraService::registrar(
            modulo: 'horarios',
            accion: 'pausa_ajustada',
            descripcion: "Pausa #{$pausa->id} de {$pausa->barbero?->nombre_completo} ajustada de {$antes} a {$pausa->termina_en->format('H:i')}.",
            detalles: [
                'pausa_id' => $pausa->id,
                'antes_termina' => $antes,
                'despues_termina' => $pausa->termina_en->format('H:i'),
                'citas_en_conflicto' => count($conflictos['citas']),
            ],
            nivel: 'info',
            entidadTipo: 'BarberoPausa',
            entidadId: $pausa->id
        );

        return response()->json([
            'ok' => true,
            'mensaje' => "Hora de regreso actualizada a las {$pausa->termina_en->format('H:i')} hrs.",
            'pausa' => $this->formatearPausa($pausa),
            'citas_en_conflicto' => $conflictos['citas'],
        ]);
    }

    public function terminar(Request $request, BarberoPausa $pausa): JsonResponse
    {
        $user = $request->user();
        if (! $user->esAdmin() && (int) $pausa->barbero_id !== (int) $user->id) {
            abort(403, 'Solo puedes finalizar tus propias pausas.');
        }

        $ahora = BarberoPausa::ahoraMx();
        $pausa->update([
            'finalizada_en' => $ahora->format('Y-m-d H:i:s'),
        ]);
        $pausa->load('barbero:id,nombre,apellido');

        BitacoraService::registrar(
            modulo: 'horarios',
            accion: 'pausa_terminada',
            descripcion: "Pausa #{$pausa->id} de {$pausa->barbero?->nombre_completo} terminada anticipadamente a las {$ahora->format('H:i')}.",
            detalles: ['pausa_id' => $pausa->id, 'finalizada_en' => $ahora->format('Y-m-d H:i')],
            nivel: 'exito',
            entidadTipo: 'BarberoPausa',
            entidadId: $pausa->id
        );

        return response()->json([
            'ok' => true,
            'mensaje' => 'Pausa finalizada. Ya apareces disponible nuevamente.',
        ]);
    }

    public function confirmar(Request $request, BarberoPausa $pausa): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! $user->esAdmin()) {
            abort(403, 'Solo el barber master (administrador) puede confirmar pausas.');
        }

        $ahora = BarberoPausa::ahoraMx();
        $pausa->update([
            'estado' => 'confirmada',
            'confirmado_por_id' => $user->id,
            'confirmado_en' => $ahora->format('Y-m-d H:i:s'),
        ]);
        $pausa->load(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido']);

        BitacoraService::registrar(
            modulo: 'horarios',
            accion: 'pausa_confirmada',
            descripcion: "Barber master {$user->nombre_completo} confirmó la pausa #{$pausa->id} de {$pausa->barbero?->nombre_completo}.",
            detalles: ['pausa_id' => $pausa->id, 'confirmado_por_id' => $user->id],
            nivel: 'exito',
            entidadTipo: 'BarberoPausa',
            entidadId: $pausa->id
        );

        return response()->json([
            'ok' => true,
            'mensaje' => "Pausa de {$pausa->barbero?->nombre_completo} confirmada.",
            'pausa' => $this->formatearPausa($pausa),
        ]);
    }

    public function guardarComidaHabitual(Request $request): JsonResponse
    {
        $user = $request->user();
        $esAdmin = $user && $user->esAdmin();

        $validated = $request->validate([
            'barbero_id' => ['nullable', 'integer'],
            'comida_inicio' => ['nullable', 'date_format:H:i'],
            'comida_duracion_minutos' => ['nullable', 'integer', 'min:15', 'max:180'],
        ], [
            'comida_inicio.date_format' => 'Formato de hora inválido (HH:MM).',
        ]);

        $barberoId = $esAdmin && ! empty($validated['barbero_id'])
            ? (int) $validated['barbero_id']
            : (int) $user->id;

        $barbero = Usuario::barberos()->where('id', $barberoId)->first();
        if (! $barbero) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'Barbero no encontrado en esta barbería.',
            ], 422);
        }

        $inicio = ! empty($validated['comida_inicio']) ? $validated['comida_inicio'] . ':00' : null;
        $duracion = $inicio ? (int) ($validated['comida_duracion_minutos'] ?: 60) : null;

        $barbero->update([
            'comida_inicio' => $inicio,
            'comida_duracion_minutos' => $duracion,
        ]);

        BitacoraService::registrar(
            modulo: 'horarios',
            accion: 'comida_habitual_actualizada',
            descripcion: $inicio
                ? "Hora de comida habitual de {$barbero->nombre_completo} configurada a las " . substr($inicio, 0, 5) . " ({$duracion} min)."
                : "Hora de comida habitual de {$barbero->nombre_completo} desactivada.",
            detalles: ['barbero_id' => $barbero->id, 'comida_inicio' => $inicio, 'comida_duracion_minutos' => $duracion],
            nivel: 'info',
            entidadTipo: 'Usuario',
            entidadId: $barbero->id
        );

        return response()->json([
            'ok' => true,
            'mensaje' => $inicio
                ? "Comida habitual guardada: " . substr($inicio, 0, 5) . " hrs ({$duracion} min)."
                : 'Hora de comida habitual eliminada.',
            'comida_inicio' => $inicio ? substr($inicio, 0, 5) : '',
            'comida_duracion_minutos' => $duracion ?? 60,
        ]);
    }

    /**
     * Cobertura directa entre barberos o reprogramación de una cita en conflicto.
     * Accesible para dueño o para el barbero dueño de la cita.
     */
    public function cubrirCita(Request $request, Cita $cita): JsonResponse
    {
        $user = $request->user();
        if (! $user->esAdmin() && (int) $cita->barberoId !== (int) $user->id) {
            abort(403, 'Solo puedes cubrir o reprogramar citas asignadas a tu agenda.');
        }

        $validated = $request->validate([
            'accion' => ['required', 'in:cubrir,reprogramar'],
            'nuevo_barbero_id' => ['required_if:accion,cubrir', 'nullable', 'integer'],
            'nueva_fecha' => ['required_if:accion,reprogramar', 'nullable', 'date'],
            'nueva_hora' => ['required_if:accion,reprogramar', 'nullable', 'date_format:H:i'],
        ]);

        $cita->load(['usuario:id,nombre,apellido,telefono', 'barbero:id,nombre,apellido']);
        $antes = [
            'fecha' => $cita->fecha,
            'hora' => substr((string) $cita->hora, 0, 5),
            'barbero_id' => $cita->barberoId,
            'barbero' => $cita->barbero?->nombre_completo,
        ];

        $fechaObjetivo = $validated['accion'] === 'reprogramar'
            ? (string) $validated['nueva_fecha']
            : (string) $cita->fecha;
        $horaObjetivo = $validated['accion'] === 'reprogramar'
            ? (string) $validated['nueva_hora']
            : substr((string) $cita->hora, 0, 5);
        $barberoObjetivoId = $validated['accion'] === 'cubrir'
            ? (int) $validated['nuevo_barbero_id']
            : (int) $cita->barberoId;

        $diaSemana = (int) date('w', strtotime($fechaObjetivo));
        $configDia = HorarioLaboral::porDia($diaSemana);
        if (! ($configDia['abierto'] ?? true)) {
            return response()->json([
                'ok' => false,
                'mensaje' => "La barbería no abre los días {$configDia['nombre_dia']}.",
            ], 422);
        }

        $intervalo = max(15, (int) ($configDia['intervalo_minutos'] ?? 60));
        $horaMin = BarberoPausa::horaAMinutos($horaObjetivo);
        if ($horaMin === null) {
            return response()->json(['ok' => false, 'mensaje' => 'Hora inválida.'], 422);
        }

        $barberoObjetivo = Usuario::barberos()
            ->where('activo', true)
            ->where('id', $barberoObjetivoId)
            ->first();

        if (! $barberoObjetivo) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'El barbero seleccionado no está activo o no pertenece a esta barbería.',
            ], 422);
        }

        if ($validated['accion'] === 'cubrir') {
            if (! BarberoPausa::colegaDisponibleEnHora($barberoObjetivo->id, $fechaObjetivo, $horaMin, $intervalo, $cita->id)) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => "{$barberoObjetivo->nombre_completo} ya tiene una cita, pausa o ausencia en ese horario. Elige otro colega o reprograma.",
                ], 422);
            }

            $cita->update(['barberoId' => $barberoObjetivo->id]);
            $accionLog = 'cita_cubierta_por_colega';
            $descripcion = "Cita #{$cita->id} ({$fechaObjetivo} {$horaObjetivo}) reasignada de {$antes['barbero']} a {$barberoObjetivo->nombre_completo}.";
            $textoWhatsapp = "Hola {$cita->usuario?->nombre_completo}! Te avisamos sobre tu cita #{$cita->id} del {$fechaObjetivo} a las {$horaObjetivo} hrs: para atenderte puntual sin demora, te atenderá nuestro compañero {$barberoObjetivo->nombre_completo}. ¡Te esperamos!";
        } else {
            // Validar que el barbero no tenga ausencia de día completo ni empalme en la nueva hora
            if (BarberoAusencia::barberoAusenteEnFecha($barberoObjetivo->id, $fechaObjetivo) !== null) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => "{$barberoObjetivo->nombre_completo} tiene ausencia registrada en esa fecha.",
                ], 422);
            }

            $hayEmpalme = Cita::where('fecha', $fechaObjetivo)
                ->where('barberoId', $barberoObjetivo->id)
                ->where('id', '!=', $cita->id)
                ->pluck('hora')
                ->contains(function ($h) use ($horaMin, $intervalo) {
                    $m = BarberoPausa::horaAMinutos((string) $h);

                    return $m !== null && abs($horaMin - $m) < $intervalo;
                });

            if ($hayEmpalme) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => "Ya existe otra cita con {$barberoObjetivo->nombre_completo} cerca de las {$horaObjetivo} hrs.",
                ], 422);
            }

            $cita->update([
                'fecha' => $fechaObjetivo,
                'hora' => $horaObjetivo . ':00',
            ]);
            $accionLog = 'cita_reprogramada_por_pausa';
            $descripcion = "Cita #{$cita->id} reprogramada de {$antes['fecha']} {$antes['hora']} a {$fechaObjetivo} {$horaObjetivo} por pausa de barbero.";
            $textoWhatsapp = "Hola {$cita->usuario?->nombre_completo}! Por una breve salida de tu barbero, ajustamos tu cita #{$cita->id} para el {$fechaObjetivo} a las {$horaObjetivo} hrs con {$barberoObjetivo->nombre_completo}. ¿Te queda bien ese horario?";
        }

        BitacoraService::registrar(
            modulo: 'citas',
            accion: $accionLog,
            descripcion: $descripcion,
            detalles: [
                'cita_id' => $cita->id,
                'antes' => $antes,
                'despues' => [
                    'fecha' => $cita->fecha,
                    'hora' => substr((string) $cita->hora, 0, 5),
                    'barbero_id' => $cita->barberoId,
                    'barbero' => $barberoObjetivo->nombre_completo,
                ],
                'ejecutado_por_id' => $user->id,
            ],
            nivel: 'alerta',
            entidadTipo: 'Cita',
            entidadId: $cita->id
        );

        $telefono = preg_replace('/\D+/', '', (string) ($cita->usuario?->telefono ?? ''));
        $whatsappUrl = $telefono !== ''
            ? 'https://wa.me/' . $telefono . '?text=' . rawurlencode($textoWhatsapp)
            : null;

        return response()->json([
            'ok' => true,
            'mensaje' => $validated['accion'] === 'cubrir'
                ? "Cita #{$cita->id} cubierta por {$barberoObjetivo->nombre_completo}."
                : "Cita #{$cita->id} reprogramada para {$fechaObjetivo} a las {$horaObjetivo} hrs.",
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    private function formatearPausa(BarberoPausa $pausa): array
    {
        $ahora = BarberoPausa::ahoraMx();
        $termina = Carbon::parse($pausa->termina_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);
        $inicia = Carbon::parse($pausa->inicia_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);

        return [
            'id' => $pausa->id,
            'barbero_id' => $pausa->barbero_id,
            'barbero_nombre' => $pausa->barbero?->nombre_completo ?? 'Barbero',
            'tipo' => $pausa->tipo,
            'motivo' => $pausa->motivo,
            'inicia_en' => $pausa->inicia_en?->format('H:i'),
            'termina_en' => $pausa->termina_en?->format('H:i'),
            'en_curso' => $pausa->finalizada_en === null && $ahora->between($inicia, $termina),
            'minutos_restantes' => max(0, (int) ceil($ahora->diffInSeconds($termina, false) / 60)),
            'estado' => $pausa->estado,
            'confirmado_por' => $pausa->confirmadoPor?->nombre_completo,
        ];
    }
}
