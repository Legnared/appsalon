<?php

namespace Database\Seeders;

use App\Models\BarberoAusencia;
use App\Models\HorarioLaboral;
use App\Models\Servicio;
use App\Models\Tenant;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DemoBarberiaAzulSeeder extends Seeder
{
    /**
     * Siembra la barbería demo pública ("Kingsman Barber Club", slug: demo,
     * plantilla Moderno Urbano + Azul Barbería #2f80ed) con 3 barberos, servicios,
     * productos de cuidado masculino, horarios y 1 ausencia próxima.
     *
     * Uso manual:
     *   php artisan db:seed --class=DemoBarberiaAzulSeeder
     */
    public function run(): void
    {
        $tenant = Tenant::updateOrCreate(
            ['slug' => 'demo'],
            [
                'nombre' => 'Kingsman Barber Club',
                'dominio_custom' => null,
                'activo' => true,
                'plan' => 'anual',
                'suscripcion_vence_en' => now()->addYear()->toDateString(),
                'tagline' => 'Estilo Ejecutivo · Fade · Barba de Precisión',
                'logo' => '/img/icono.png',
                'hero_imagen' => '/img/1.webp',
                'color_primario' => '#2f80ed', // Azul Barbería moderno
                'whatsapp_negocio' => '5214431234567',
                'payment_driver' => 'sandbox',
                'moneda' => 'MXN',
                'anticipo_tipo' => 'fijo',
                'anticipo_valor' => 100.00,
                'spei_banco' => 'BBVA / STP',
                'spei_titular' => 'Carlos Mendoza · Kingsman',
                'spei_clabe' => '012180001234567890',
                'configuracion_extra' => [
                    'tema_diseno' => 'moderno_urbano',
                    'features' => [
                        'pagos_online' => true,
                        'spei' => true,
                        'multi_barbero' => true,
                        'citas_familiares' => true,
                        'visagismo' => true,
                        'crm_clientes' => true,
                        'dominio_propio' => true,
                    ],
                ],
            ]
        );

        // 1. Dueño / Admin operativo de Kingsman
        Usuario::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'carlos@kingsman.test'],
            [
                'nombre' => 'Carlos',
                'apellido' => 'Mendoza',
                'password' => 'kingsman123',
                'telefono' => '4431234567',
                'admin' => true,
                'rol' => 'admin',
                'es_barbero' => true,
                'especialidad' => 'Master Barber · Skin Fade & Ejecutivo',
                'activo' => true,
                'confirmado' => true,
                'token' => null,
            ]
        );

        // 2. Segundo barbero del equipo
        $mateo = Usuario::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'mateo@kingsman.test'],
            [
                'nombre' => 'Mateo',
                'apellido' => 'Ríos',
                'password' => 'mateo123',
                'telefono' => '4438765432',
                'admin' => false,
                'rol' => 'barbero',
                'es_barbero' => true,
                'especialidad' => 'Barba a Navaja · Crop & Taper',
                'activo' => true,
                'confirmado' => true,
                'token' => null,
            ]
        );

        // 3. Tercer barbero del equipo (ideal para demostrar multi-barbero)
        Usuario::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'emiliano@kingsman.test'],
            [
                'nombre' => 'Emiliano',
                'apellido' => 'Cruz',
                'password' => 'emiliano123',
                'telefono' => '4435566778',
                'admin' => false,
                'rol' => 'barbero',
                'es_barbero' => true,
                'especialidad' => 'Mid Fade · Freestyles & Barba',
                'activo' => true,
                'confirmado' => true,
                'token' => null,
            ]
        );

        // 4. Cliente de demostración en Kingsman
        Usuario::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'cliente@kingsman.test'],
            [
                'nombre' => 'Luis',
                'apellido' => 'Hernández',
                'password' => 'cliente123',
                'telefono' => '4434433221',
                'admin' => false,
                'rol' => 'cliente',
                'es_barbero' => false,
                'activo' => true,
                'confirmado' => true,
                'token' => null,
            ]
        );

        // 4. Horarios propios (L-S 09:00 a 20:00, Domingo cerrado)
        $dias = [
            [1, 'Lunes', true, '09:00:00', '20:00:00'],
            [2, 'Martes', true, '09:00:00', '20:00:00'],
            [3, 'Miércoles', true, '09:00:00', '20:00:00'],
            [4, 'Jueves', true, '09:00:00', '20:00:00'],
            [5, 'Viernes', true, '09:00:00', '20:00:00'],
            [6, 'Sábado', true, '09:00:00', '19:00:00'],
            [0, 'Domingo', false, '10:00:00', '15:00:00'],
        ];

        foreach ($dias as [$diaSemana, $nombreDia, $abierto, $apertura, $cierre]) {
            HorarioLaboral::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'dia_semana' => $diaSemana],
                [
                    'nombre_dia' => $nombreDia,
                    'abierto' => $abierto,
                    'hora_apertura' => $apertura,
                    'hora_cierre' => $cierre,
                    'intervalo_minutos' => 60,
                ]
            );
        }

        // 5. Catálogo de servicios propio de Kingsman
        $servicios = [
            [
                'nombre' => 'Corte Ejecutivo Kingsman',
                'precio' => 260.00,
                'duracion_minutos' => 45,
                'descripcion' => 'Asesoría de estilo, corte a tijera/máquina, lavado y peinado con pomada mate.',
                'tipos_rostro' => ['ovalado', 'cuadrado'],
                'recomendacion_rostro' => 'Ideal para perfiles ejecutivos y rostros definidos.',
            ],
            [
                'nombre' => 'Skin Fade & Navaja',
                'precio' => 240.00,
                'duracion_minutos' => 40,
                'descripcion' => 'Degradado limpio a cero con acabado a navaja y loción refrescante.',
                'tipos_rostro' => ['redondo', 'ovalado', 'diamante'],
                'recomendacion_rostro' => 'Estiliza laterales y resalta la parte superior.',
            ],
            [
                'nombre' => 'Ritual de Barba Vapor & Toalla',
                'precio' => 190.00,
                'duracion_minutos' => 30,
                'descripcion' => 'Toalla caliente, aceite esencial de eucalipto, perfilado a navaja y bálsamo.',
                'tipos_rostro' => ['alargado', 'redondo'],
                'recomendacion_rostro' => 'Aporta simetría y contorno limpio a la mandíbula.',
            ],
            [
                'nombre' => 'Combo Club (Corte + Barba + Mascarilla)',
                'precio' => 420.00,
                'duracion_minutos' => 75,
                'descripcion' => 'Experiencia completa Kingsman con exfoliación facial de carbón activado.',
                'tipos_rostro' => ['ovalado', 'cuadrado', 'redondo'],
                'recomendacion_rostro' => 'El paquete insignia de la casa.',
            ],
            [
                'nombre' => 'Corte Junior / Escolar',
                'precio' => 170.00,
                'duracion_minutos' => 30,
                'descripcion' => 'Corte moderno y rápido pensado para niños y adolescentes.',
                'tipos_rostro' => ['ovalado', 'redondo'],
                'recomendacion_rostro' => 'Cómodo y fácil de peinar todos los días.',
            ],
        ];

        foreach ($servicios as $serv) {
            Servicio::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'nombre' => $serv['nombre']],
                [
                    'tipo' => 'servicio',
                    'precio' => $serv['precio'],
                    'duracion_minutos' => $serv['duracion_minutos'],
                    'stock' => null,
                    'descripcion' => $serv['descripcion'],
                    'tipos_rostro' => $serv['tipos_rostro'],
                    'recomendacion_rostro' => $serv['recomendacion_rostro'],
                    'activo' => true,
                ]
            );
        }

        // 6. Catálogo de productos de cuidado masculino (Spec 023)
        $productos = [
            [
                'nombre' => 'Pomada Mate Fijación Fuerte 100g',
                'precio' => 220.00,
                'stock' => 14,
                'descripcion' => 'Acabado seco natural sin brillo, ideal para crops, quiffs y estilos ejecutivos.',
            ],
            [
                'nombre' => 'Aceite Premium para Barba 50ml',
                'precio' => 260.00,
                'stock' => 9,
                'descripcion' => 'Blend de argán, jojoba y notas de sándalo para hidratar y dar suavidad.',
            ],
            [
                'nombre' => 'Cera Moldeadora Efecto Natural',
                'precio' => 195.00,
                'stock' => 12,
                'descripcion' => 'Fijación flexible durante todo el día sin dejar residuos blancos.',
            ],
            [
                'nombre' => 'Shampoo Carbón Activado & Menta',
                'precio' => 240.00,
                'stock' => 7,
                'descripcion' => 'Limpieza profunda refrescante para cuero cabelludo y barba.',
            ],
        ];

        foreach ($productos as $prod) {
            Servicio::withoutGlobalScope('tenant')->updateOrCreate(
                ['tenant_id' => $tenant->id, 'nombre' => $prod['nombre']],
                [
                    'tipo' => 'producto',
                    'precio' => $prod['precio'],
                    'duracion_minutos' => 0,
                    'stock' => $prod['stock'],
                    'descripcion' => $prod['descripcion'],
                    'tipos_rostro' => [],
                    'recomendacion_rostro' => null,
                    'activo' => true,
                ]
            );
        }

        // 7. Ausencia próxima de ejemplo para demostrar avisos anticipados (Spec 022)
        if (Schema::hasTable('barbero_ausencias') && $mateo) {
            $inicioAusencia = now('America/Mexico_City')->addDays(4)->toDateString();
            $finAusencia = now('America/Mexico_City')->addDays(5)->toDateString();

            BarberoAusencia::withoutGlobalScope('tenant')->updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'barbero_id' => $mateo->id,
                    'motivo' => 'Capacitación de barbería',
                ],
                [
                    'fecha_inicio' => $inicioAusencia,
                    'fecha_fin' => $finAusencia,
                    'visible_clientes' => true,
                ]
            );
        }

        $this->command?->info("Barbería demo 'Kingsman Barber Club' (slug: demo, plantilla: moderno_urbano, color: #2f80ed) sembrada correctamente.");
    }
}
