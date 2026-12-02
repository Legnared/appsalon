<?php

namespace App\Http\Controllers;

use App\Models\BarberoPausa;
use App\Models\Cita;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $esSoloBarbero = $user && ! $user->esAdmin() && $user->esBarbero();

        $ahoraMx = BarberoPausa::ahoraMx();
        $fecha = (string) $request->query('fecha', $ahoraMx->toDateString());
        $partes = explode('-', $fecha);

        if (
            count($partes) !== 3 ||
            ! ctype_digit($partes[0]) ||
            ! ctype_digit($partes[1]) ||
            ! ctype_digit($partes[2]) ||
            ! checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])
        ) {
            abort(404);
        }

        $barberoFiltro = $esSoloBarbero
            ? (string) $user->id
            : (string) $request->query('barbero_id', 'todos');

        $query = Cita::with(['usuario', 'barbero:id,nombre,apellido', 'servicios', 'pago'])
            ->where('fecha', $fecha)
            ->orderBy('hora');

        if ($esSoloBarbero) {
            $query->where('barberoId', $user->id);
        } elseif ($barberoFiltro === 'sin_asignar') {
            $query->whereNull('barberoId');
        } elseif (is_numeric($barberoFiltro)) {
            $query->where('barberoId', (int) $barberoFiltro);
        }

        $citas = $query->get()
            ->map(function (Cita $cita) {
                $servicios = $cita->servicios->map(fn ($s) => [
                    'id' => $s->id,
                    'nombre' => $s->nombre,
                    'precio' => (float) $s->precio,
                ])->values();

                $pago = $cita->pago;

                return [
                    'id' => $cita->id,
                    'fecha' => $cita->fecha,
                    'hora' => $cita->hora,
                    'barberoId' => $cita->barberoId,
                    'barbero' => $cita->barbero?->nombre_completo,
                    'para_quien' => $cita->para_quien ?? 'titular',
                    'nombre_beneficiario' => $cita->nombre_beneficiario,
                    'cliente' => $cita->usuario?->nombreCompleto ?? 'Sin cliente',
                    'email' => $cita->usuario?->email ?? '',
                    'telefono' => $cita->usuario?->telefono ?? '',
                    'servicios' => $servicios,
                    'total' => $servicios->sum('precio'),
                    'pago' => $pago ? [
                        'id' => $pago->id,
                        'metodo' => $pago->metodo,
                        'tipo_cobro' => $pago->tipo_cobro ?? 'total',
                        'metodo_liquidacion' => $pago->metodo_liquidacion,
                        'estado' => $pago->estado,
                        'monto' => (float) $pago->monto,
                        'monto_total' => (float) ($pago->monto_total > 0 ? $pago->monto_total : $pago->monto),
                        'monto_pagado' => (float) $pago->monto_pagado,
                        'saldo_pendiente' => (float) $pago->saldo_pendiente,
                        'moneda' => $pago->moneda,
                        'gateway' => $pago->gateway,
                        'referencia_bancaria' => $pago->referencia_bancaria,
                        'link_pago' => $pago->link_pago,
                        'codigo_autorizacion' => $pago->codigo_autorizacion,
                        'ultimos_4' => $pago->ultimos_4,
                        'marca_tarjeta' => $pago->marca_tarjeta,
                        'terminal_id' => $pago->terminal_id,
                    ] : null,
                ];
            })
            ->values();

        $todosBarberos = Usuario::barberos()
            ->orderByDesc('activo')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido', 'activo', 'comida_inicio', 'comida_duracion_minutos']);

        $barberos = $esSoloBarbero ? [] : $todosBarberos;
        $colegasActivos = $todosBarberos
            ->where('activo', true)
            ->map(fn (Usuario $b) => [
                'id' => $b->id,
                'nombre_completo' => $b->nombre_completo,
                'comida_inicio' => $b->comida_inicio ? substr((string) $b->comida_inicio, 0, 5) : '',
                'comida_duracion_minutos' => (int) ($b->comida_duracion_minutos ?? 60),
            ])
            ->values();

        $hoyMx = $ahoraMx->toDateString();
        $pausasHoy = Schema::hasTable('barbero_pausas')
            ? BarberoPausa::with(['barbero:id,nombre,apellido', 'confirmadoPor:id,nombre,apellido'])
                ->whereNull('finalizada_en')
                ->whereDate('inicia_en', $hoyMx)
                ->when($esSoloBarbero, fn ($q) => $q->where('barbero_id', $user->id))
                ->orderBy('inicia_en')
                ->get()
                ->map(function (BarberoPausa $p) use ($ahoraMx, $hoyMx) {
                    $inicia = Carbon::parse($p->inicia_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);
                    $termina = Carbon::parse($p->termina_en->format('Y-m-d H:i:s'), BarberoPausa::TIMEZONE);
                    $inicioMin = BarberoPausa::horaAMinutos($p->inicia_en->format('H:i')) ?? 0;
                    $finMin = BarberoPausa::horaAMinutos($p->termina_en->format('H:i')) ?? 0;
                    $conflictos = BarberoPausa::detectarConflictos($p->barbero_id, $hoyMx, $inicioMin, $finMin);

                    return [
                        'id' => $p->id,
                        'barbero_id' => $p->barbero_id,
                        'barbero_nombre' => $p->barbero?->nombre_completo ?? 'Barbero',
                        'tipo' => $p->tipo,
                        'motivo' => $p->motivo,
                        'inicia_en' => $p->inicia_en?->format('H:i'),
                        'termina_en' => $p->termina_en?->format('H:i'),
                        'en_curso' => $ahoraMx->between($inicia, $termina),
                        'ya_termino' => $ahoraMx->greaterThanOrEqualTo($termina),
                        'minutos_restantes' => max(0, (int) ceil($ahoraMx->diffInSeconds($termina, false) / 60)),
                        'estado' => $p->estado,
                        'confirmado_por' => $p->confirmadoPor?->nombre_completo,
                        'citas_en_conflicto' => $conflictos['citas'],
                    ];
                })
                ->values()
            : [];

        return Inertia::render('Admin/Index', [
            'citas' => $citas,
            'fecha' => $fecha,
            'barberos' => $barberos,
            'colegasActivos' => $colegasActivos,
            'pausasHoy' => $pausasHoy,
            'miComidaHabitual' => [
                'comida_inicio' => $user?->comida_inicio ? substr((string) $user->comida_inicio, 0, 5) : '',
                'comida_duracion_minutos' => (int) ($user?->comida_duracion_minutos ?? 60),
            ],
            'barberoFiltro' => $barberoFiltro,
            'soloBarbero' => $esSoloBarbero,
        ]);
    }
}
