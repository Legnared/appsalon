<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitioMenuItem extends Model
{
    use BelongsToTenant;

    protected $table = 'sitio_menu_items';

    public const UBICACION_HEADER = 'header';
    public const UBICACION_FOOTER = 'footer';

    public const DESTINO_PAGINA = 'pagina';
    public const DESTINO_RESERVAR = 'reservar';
    public const DESTINO_URL_EXTERNA = 'url_externa';

    protected $fillable = [
        'tenant_id',
        'ubicacion',
        'etiqueta',
        'tipo_destino',
        'pagina_id',
        'url_externa',
        'abrir_nueva_pestana',
        'orden',
        'visible',
    ];

    protected function casts(): array
    {
        return [
            'abrir_nueva_pestana' => 'boolean',
            'visible' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function pagina(): BelongsTo
    {
        return $this->belongsTo(SitioPagina::class, 'pagina_id');
    }
}
