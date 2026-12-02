<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class BarberoPausa extends Model
{
    use BelongsToTenant;

    public const TIMEZONE = 'America/Mexico_City';

    protected $table = 'barbero_pausas';

    protected $fillable = [
        'tenant_id',
        'barbero_id',
        'creado_por_id',
        'tipo',
        'motivo',
        'inicia_en',
        'termina_en',
        'finalizada_en',
        'estado',
        'confirmado_por_id',
        'confirmado_en',
    ];

    protected function casts(): array
    {
        return [
            'inicia_en' => 'datetime',
            'termina_en' => 'datetime',
            'finalizada_en' => 'datetime',
            'confirmado_en' => 'datetime',
        ];
    }

    public function barbero(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'barbero_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por_id');
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'confirmado_por_id');
    }

    public static function ahoraMx(): Carbon
    {
        return Carbon::now(self::TIMEZONE);
    }

    public static function horaAMinutos(?string $hora): ?int
    {
        if (! $hora) {
            return null;
        }
        $partes = explode(':', trim($hora));
        if (count($partes) < 2 || ! is_numeric($partes[0]) || ! is_numeric($partes[1])) {
            return null;
        }

        return ((int) $partes[0] * 60) + (int) $partes[1];
    }

    public static function minutosAHora(int $minutos): string
    {
        $clamped = max(0, min(1439, $minutos));

        return sprintf('%02d:%02d', intdiv($clamped, 60), $clamped % 60);
    }

    /**
     * Ventanas efectivas de pausa/comida de un barbero para una fecha (Y-m-d),
     * combinando pausas registradas vigentes + comida habitual (si no se registró
     * una pausa tipo 'comida' ese día) y acotando al cierre de la jornada.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function ventanasDelDia(?int $barberoId, string $fecha): array
    {
        if (! $barberoId || $fecha === '' || ! strtotime($fecha)) {
            return [];
        }

        $diaSemana = (int) date('w', strtotime($fecha));
        $configDia = HorarioLaboral::porDia($diaSemana);
        if (! ($configDia['abierto'] ?? true)) {
            return [];
        }

        $cierreMin = self::horaAMinutos($configDia['hora_cierre'] ?? '19:00') ?? 1140;
        $ventanas = [];
        $tieneComidaPuntualHoy = false;

        if (Schema::hasTable('barbero_pausas')) {
            $pausasDia = self::where('barbero_id', $barberoId)
                ->whereDate('inicia_en', $fecha)
                ->orderBy('inicia_en')
                ->get();

            foreach ($pausasDia as $pausa) {
                if ($pausa->tipo === 'comida') {
                    $tieneComidaPuntualHoy = true;
                }
                if ($pausa->finalizada_en !== null) {
                    continue;
                }

                $inicioMin = self::horaAMinutos($pausa->inicia_en?->format('H:i'));
                $finRawMin = self::horaAMinutos($pausa->termina_en?->format('H:i'));
                if ($inicioMin === null || $finRawMin === null) {
                    continue;
                }

                // Si cruza medianoche o supera el cierre de jornada, acotar al cierre del mismo día
                $finEfectivoMin = $pausa->termina_en?->toDateString() !== $fecha
                    ? $cierreMin
                    : min($finRawMin, $cierreMin);

                if ($finEfectivoMin <= $inicioMin) {
                    continue;
                }

                $ventanas[] = [
                    'id' => $pausa->id,
                    'origen' => $pausa->tipo === 'comida' ? 'comida_puntual' : 'pausa_dinamica',
                    'tipo' => $pausa->tipo,
                    'motivo' => $pausa->motivo ?: ($pausa->tipo === 'comida' ? 'Hora de comida' : 'Salida breve'),
                    'inicio_min' => $inicioMin,
                    'fin_min' => $finEfectivoMin,
                    'inicio_hora' => self::minutosAHora($inicioMin),
                    'fin_hora' => self::minutosAHora($finEfectivoMin),
                    'hasta_cierre' => $finRawMin > $cierreMin || ($pausa->termina_en?->toDateString() !== $fecha),
                    'estado' => $pausa->estado,
                ];
            }
        }

        // Agregar comida habitual del barbero si no fue movida/sustituida hoy
        if (! $tieneComidaPuntualHoy && Schema::hasColumn('usuarios', 'comida_inicio')) {
            $barbero = Usuario::find($barberoId);
            if ($barbero && $barbero->comida_inicio && (int) ($barbero->comida_duracion_minutos ?? 0) > 0) {
                $inicioComida = self::horaAMinutos((string) $barbero->comida_inicio);
                $duracion = (int) $barbero->comida_duracion_minutos;
                if ($inicioComida !== null) {
                    $finComida = min($inicioComida + $duracion, $cierreMin);
                    if ($finComida > $inicioComida) {
                        $ventanas[] = [
                            'id' => null,
                            'origen' => 'comida_habitual',
                            'tipo' => 'comida',
                            'motivo' => 'Hora de comida habitual',
                            'inicio_min' => $inicioComida,
                            'fin_min' => $finComida,
                            'inicio_hora' => self::minutosAHora($inicioComida),
                            'fin_hora' => self::minutosAHora($finComida),
                            'hasta_cierre' => ($inicioComida + $duracion) > $cierreMin,
                            'estado' => 'confirmada',
                        ];
                    }
                }
            }
        }

        return $ventanas;
    }

    /**
     * Evalúa si un horario (en minutos desde 00:00) coincide con alguna ventana
     * de pausa o comida del barbero (traslape de [slotMin, slotMin + intervalo)).
     *
     * @param  array<int, array<string, mixed>>  $ventanas
     * @return array<string, mixed>|null
     */
    public static function ventanaEnSlot(array $ventanas, int $slotMin, int $intervalo = 60): ?array
    {
        $slotFin = $slotMin + max(15, $intervalo);

        foreach ($ventanas as $ventana) {
            if ($slotMin < $ventana['fin_min'] && $slotFin > $ventana['inicio_min']) {
                return $ventana;
            }
        }

        return null;
    }

    /**
     * Pausas dinámicas en curso en este instante (America/Mexico_City) para el tenant actual.
     */
    public static function pausasActivasAhora(): Collection
    {
        if (! Schema::hasTable('barbero_pausas')) {
            return collect();
        }

        $ahora = self::ahoraMx();
        $ahoraStr = $ahora->format('Y-m-d H:i:s');

        return self::with(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido'])
            ->whereNull('finalizada_en')
            ->where('inicia_en', '<=', $ahoraStr)
            ->where('termina_en', '>', $ahoraStr)
            ->orderBy('termina_en')
            ->get()
            ->map(function (self $p) use ($ahora) {
                $termina = Carbon::parse($p->termina_en->format('Y-m-d H:i:s'), self::TIMEZONE);
                $minRestantes = max(1, (int) ceil($ahora->diffInSeconds($termina, false) / 60));

                return [
                    'id' => $p->id,
                    'barbero_id' => $p->barbero_id,
                    'barbero_nombre' => $p->barbero?->nombre_completo ?? 'Barbero',
                    'tipo' => $p->tipo,
                    'motivo' => $p->motivo ?: ($p->tipo === 'comida' ? 'Hora de comida' : 'Salida breve'),
                    'inicia_en' => $p->inicia_en?->format('H:i'),
                    'termina_en' => $p->termina_en?->format('H:i'),
                    'minutos_restantes' => $minRestantes,
                    'estado' => $p->estado,
                    'confirmado_por' => $p->confirmadoPor?->nombre_completo,
                ];
            })
            ->values();
    }

    /**
     * Detecta citas del barbero que caen dentro de una ventana [inicioMin, finMin)
     * en una fecha y devuelve los colegas realmente libres para cubrir cada cita.
     *
     * @return array{citas: array<int, array<string, mixed>>, intervalo: int}
     */
    public static function detectarConflictos(int $barberoId, string $fecha, int $inicioMin, int $finMin): array
    {
        $diaSemana = (int) date('w', strtotime($fecha));
        $configDia = HorarioLaboral::porDia($diaSemana);
        $intervalo = max(15, (int) ($configDia['intervalo_minutos'] ?? 60));

        $citasBarbero = Cita::with(['usuario:id,nombre,apellido,telefono', 'servicios:id,nombre,precio'])
            ->where('fecha', $fecha)
            ->where('barberoId', $barberoId)
            ->orderBy('hora')
            ->get();

        $colegasActivos = Usuario::barberos()
            ->where('activo', true)
            ->where('id', '!=', $barberoId)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido']);

        $conflictos = [];

        foreach ($citasBarbero as $cita) {
            $citaMin = self::horaAMinutos((string) $cita->hora);
            if ($citaMin === null) {
                continue;
            }
            $citaFin = $citaMin + $intervalo;
            if (! ($citaMin < $finMin && $citaFin > $inicioMin)) {
                continue;
            }

            $colegasLibres = $colegasActivos
                ->filter(fn (Usuario $colega) => self::colegaDisponibleEnHora($colega->id, $fecha, $citaMin, $intervalo, $cita->id))
                ->map(fn (Usuario $colega) => [
                    'id' => $colega->id,
                    'nombre_completo' => $colega->nombre_completo,
                ])
                ->values()
                ->all();

            $conflictos[] = [
                'id' => $cita->id,
                'fecha' => $cita->fecha,
                'hora' => substr((string) $cita->hora, 0, 5),
                'cliente' => $cita->usuario?->nombre_completo ?? 'Cliente',
                'telefono' => $cita->usuario?->telefono ?? '',
                'servicios' => $cita->servicios->pluck('nombre')->values()->all(),
                'colegas_libres' => $colegasLibres,
            ];
        }

        return [
            'citas' => $conflictos,
            'intervalo' => $intervalo,
        ];
    }

    /**
     * Valida que un barbero sustituto NO tenga ausencia Spec 022,
     * NO tenga pausa/comida en esa hora y NO tenga empalme de citas.
     */
    public static function colegaDisponibleEnHora(
        int $colegaId,
        string $fecha,
        int $horaMin,
        int $intervalo = 60,
        ?int $excluirCitaId = null
    ): bool {
        // 1. Ausencia de día completo (Spec 022)
        if (BarberoAusencia::barberoAusenteEnFecha($colegaId, $fecha) !== null) {
            return false;
        }

        // 2. Pausa dinámica o comida habitual del colega en esa hora
        $ventanasColega = self::ventanasDelDia($colegaId, $fecha);
        if (self::ventanaEnSlot($ventanasColega, $horaMin, $intervalo) !== null) {
            return false;
        }

        // 3. Empalme con citas existentes del colega
        $query = Cita::where('fecha', $fecha)->where('barberoId', $colegaId);
        if ($excluirCitaId !== null) {
            $query->where('id', '!=', $excluirCitaId);
        }

        foreach ($query->pluck('hora') as $horaExistente) {
            $existenteMin = self::horaAMinutos((string) $horaExistente);
            if ($existenteMin !== null && abs($horaMin - $existenteMin) < $intervalo) {
                return false;
            }
        }

        return true;
    }
}
