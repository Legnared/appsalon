<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SitioPagina extends Model
{
    use BelongsToTenant;

    protected $table = 'sitio_paginas';

    public const ESTADO_BORRADOR = 'borrador';
    public const ESTADO_PUBLICADO = 'publicado';

    protected $fillable = [
        'tenant_id',
        'slug',
        'titulo',
        'tipo_plantilla',
        'es_inicio',
        'estado',
        'secciones',
        'seo_titulo',
        'seo_descripcion',
        'seo_imagen',
        'orden',
        'publicado_en',
    ];

    protected function casts(): array
    {
        return [
            'es_inicio' => 'boolean',
            'secciones' => 'array',
            'orden' => 'integer',
            'publicado_en' => 'datetime',
        ];
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(SitioMenuItem::class, 'pagina_id');
    }

    public function estaPublicada(): bool
    {
        return $this->estado === self::ESTADO_PUBLICADO;
    }
}
