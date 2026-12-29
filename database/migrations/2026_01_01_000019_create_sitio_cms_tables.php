<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sitio_paginas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('slug', 80);
            $table->string('titulo', 120);
            $table->string('tipo_plantilla', 30)->default('personalizada');
            $table->boolean('es_inicio')->default(false);
            $table->string('estado', 20)->default('borrador');
            $table->json('secciones')->nullable();
            $table->string('seo_titulo', 120)->nullable();
            $table->string('seo_descripcion', 255)->nullable();
            $table->string('seo_imagen', 255)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamp('publicado_en')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'slug'], 'sitio_paginas_tenant_slug_unique');
            $table->index(['tenant_id', 'estado', 'es_inicio'], 'sitio_paginas_tenant_estado_inicio_idx');
        });

        Schema::create('sitio_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('ubicacion', 20)->default('header');
            $table->string('etiqueta', 60);
            $table->string('tipo_destino', 20)->default('pagina');
            $table->foreignId('pagina_id')->nullable()->constrained('sitio_paginas')->nullOnDelete();
            $table->string('url_externa', 255)->nullable();
            $table->boolean('abrir_nueva_pestana')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'ubicacion', 'orden'], 'sitio_menu_tenant_ubicacion_orden_idx');
        });

        Schema::create('sitio_medios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('titulo', 120)->nullable();
            $table->string('alt_text', 160)->nullable();
            $table->string('categoria', 30)->default('galeria');
            $table->string('disk', 20)->default('public');
            $table->string('ruta', 255);
            $table->string('mime_type', 40)->default('image/webp');
            $table->unsignedInteger('peso_bytes')->default(0);
            $table->unsignedSmallInteger('ancho')->nullable();
            $table->unsignedSmallInteger('alto')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('visible_galeria')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'categoria', 'visible_galeria', 'orden'], 'sitio_medios_tenant_cat_gal_orden_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sitio_medios');
        Schema::dropIfExists('sitio_menu_items');
        Schema::dropIfExists('sitio_paginas');
    }
};
