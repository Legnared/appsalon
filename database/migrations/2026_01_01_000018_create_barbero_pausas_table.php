<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('barbero_pausas')) {
            Schema::create('barbero_pausas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->foreignId('barbero_id')->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('creado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->string('tipo', 20)->default('pausa'); // pausa | comida
                $table->string('motivo', 100)->nullable();
                $table->dateTime('inicia_en');
                $table->dateTime('termina_en');
                $table->dateTime('finalizada_en')->nullable();
                $table->string('estado', 20)->default('pendiente'); // pendiente | confirmada
                $table->foreignId('confirmado_por_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->dateTime('confirmado_en')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'barbero_id', 'inicia_en', 'termina_en'], 'pausas_tenant_barbero_rango_idx');
                $table->index(['tenant_id', 'estado'], 'pausas_tenant_estado_idx');
            });
        }

        Schema::table('usuarios', function (Blueprint $table) {
            if (! Schema::hasColumn('usuarios', 'comida_inicio')) {
                $table->time('comida_inicio')->nullable()->after('especialidad');
            }
            if (! Schema::hasColumn('usuarios', 'comida_duracion_minutos')) {
                $table->unsignedSmallInteger('comida_duracion_minutos')->nullable()->after('comida_inicio');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barbero_pausas');

        Schema::table('usuarios', function (Blueprint $table) {
            if (Schema::hasColumn('usuarios', 'comida_duracion_minutos')) {
                $table->dropColumn('comida_duracion_minutos');
            }
            if (Schema::hasColumn('usuarios', 'comida_inicio')) {
                $table->dropColumn('comida_inicio');
            }
        });
    }
};
