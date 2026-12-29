<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SitioMedio extends Model
{
    use BelongsToTenant;

    protected $table = 'sitio_medios';

    protected $fillable = [
        'tenant_id',
        'titulo',
        'alt_text',
        'categoria',
        'disk',
        'ruta',
        'mime_type',
        'peso_bytes',
        'ancho',
        'alto',
        'orden',
        'visible_galeria',
    ];

    protected $appends = [
        'url',
    ];

    protected function casts(): array
    {
        return [
            'peso_bytes' => 'integer',
            'ancho' => 'integer',
            'alto' => 'integer',
            'orden' => 'integer',
            'visible_galeria' => 'boolean',
        ];
    }

    protected function url(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if (! $this->ruta) {
                    return '';
                }

                if (str_starts_with($this->ruta, '/') || str_starts_with($this->ruta, 'http')) {
                    return $this->ruta;
                }

                $disk = $this->disk ?: (string) config('filesystems.cms_disk', 'public');

                return Storage::disk($disk)->url(ltrim($this->ruta, '/'));
            },
        );
    }
}
