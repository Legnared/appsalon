<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class AdminUsuarioSeeder extends Seeder
{
    /**
     * Crea o actualiza el Super-Admin técnico inicial (tenant_id = null)
     * y, si está configurado en .env, el Dueño/Barber Admin del tenant principal.
     */
    public function run(): void
    {
        $email = trim((string) env('INITIAL_ADMIN_EMAIL', 'admin@appsalon.test'));
        $password = (string) env('INITIAL_ADMIN_PASSWORD', 'admin123');

        if ($email !== '') {
            Usuario::withoutGlobalScope('tenant')->updateOrCreate(
                ['email' => $email],
                [
                    'tenant_id' => null,
                    'nombre' => 'Administrador',
                    'apellido' => 'AppSalon',
                    'telefono' => '4430000000',
                    'password' => $password,
                    'admin' => true,
                    'rol' => 'admin',
                    'es_barbero' => false,
                    'confirmado' => true,
                    'token' => null,
                ]
            );
        }

        $barberAdminEmail = trim((string) env('INITIAL_BARBER_ADMIN_EMAIL', ''));
        $barberAdminPassword = (string) env('INITIAL_BARBER_ADMIN_PASSWORD', env('BARBER_DANI_PASSWORD', 'barberadmin123'));

        if ($barberAdminEmail !== '') {
            $tenantId = Tenant::orderBy('id')->value('id');

            Usuario::withoutGlobalScope('tenant')->updateOrCreate(
                ['email' => $barberAdminEmail, 'tenant_id' => $tenantId],
                [
                    'tenant_id' => $tenantId,
                    'nombre' => 'Admin Barbería',
                    'apellido' => '',
                    'telefono' => '4430000000',
                    'password' => $barberAdminPassword,
                    'admin' => true,
                    'rol' => 'admin',
                    'es_barbero' => true,
                    'especialidad' => 'Dueño & Master Barber',
                    'activo' => true,
                    'confirmado' => true,
                    'token' => null,
                ]
            );
        }
    }
}
