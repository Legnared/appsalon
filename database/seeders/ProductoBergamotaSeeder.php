<?php

namespace Database\Seeders;

use App\Models\Servicio;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class ProductoBergamotaSeeder extends Seeder
{
    /**
     * Registra el producto "Aceite de bergamota" en el catálogo local de Danny's BarberShop.
     * NOTA: Precio, stock y descripción son placeholders marcados para edición posterior en /servicios.
     *
     * Uso manual:
     *   php artisan db:seed --class=ProductoBergamotaSeeder
     */
    public function run(): void
    {
        $tenant = Tenant::where('slug', 'dannys')->first()
            ?? Tenant::orderBy('id')->first();

        if (! $tenant) {
            $this->command?->warn('No se encontró ningún tenant en la base local.');

            return;
        }

        Servicio::withoutGlobalScope('tenant')->updateOrCreate(
            [
                'tenant_id' => $tenant->id,
                'nombre' => 'Aceite de bergamota',
            ],
            [
                'tipo' => 'producto',
                'precio' => 199.00, // PLACEHOLDER: ajustar precio real en /servicios
                'duracion_minutos' => 0,
                'stock' => 10, // PLACEHOLDER: ajustar existencias reales en /servicios
                'descripcion' => '[PLACEHOLDER] Aceite hidratante profesional de bergamota (60 ml) para cabello, barba y bigote. Edita el precio y descripción real desde /servicios.',
                'imagen' => 'servicios/bergamota-styled.png',
                'tipos_rostro' => [],
                'recomendacion_rostro' => null,
                'activo' => true,
            ]
        );

        $this->command?->info("Producto 'Aceite de bergamota' registrado en '{$tenant->nombre}' (tenant_id: {$tenant->id}).");
    }
}
