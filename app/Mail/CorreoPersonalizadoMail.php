<?php

namespace App\Mail;

use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CorreoPersonalizadoMail extends Mailable
{
    use Queueable, SerializesModels;

    public const TIPOS = [
        'bienvenida' => 'Bienvenida / Comunicado Oficial',
        'confirmar_cuenta' => 'Confirmación de Cuenta (Registro)',
        'reestablecer_password' => 'Restablecimiento de Contraseña',
    ];

    public string $marca;
    public string $remitenteEmail;
    public string $tagline;
    public string $colorPrimario;
    public string $logoUrl;
    public string $enlaceCta;
    public string $encabezado;
    public string $asuntoFinal;
    public string $saludo;
    public string $cuerpo;
    public string $botonTexto;
    public string $pie;

    public function __construct(?Tenant $tenant = null, ?array $override = null, string $tipo = 'bienvenida')
    {
        $tipoValido = array_key_exists($tipo, self::TIPOS) ? $tipo : 'bienvenida';
        $this->marca = $tenant?->nombre ?: (string) config('app.name', 'BarberShop');
        $this->tagline = $tenant?->tagline ?: 'Corte Clásico · Barba · Estilo Artesanal';
        $this->colorPrimario = $tenant?->color_primario ?: '#d4a259';
        $this->enlaceCta = $tenant ? $tenant->publicUrl() : (string) config('app.url', 'https://barberia.angeldevsign.com');

        $ctx = app(TenantContext::class);
        if ($tenant) {
            $prev = $ctx->current();
            $ctx->set($tenant);
            $this->remitenteEmail = $ctx->mailFromAddress();
            $ctx->set($prev);
        } else {
            $this->remitenteEmail = $ctx->mailFromAddress();
        }

        $rawLogo = $tenant?->logo_url ?: '/img/icono.png';
        $this->logoUrl = str_starts_with($rawLogo, 'http')
            ? $rawLogo
            : rtrim($this->enlaceCta, '/') . '/' . ltrim($rawLogo, '/');

        $tpl = array_merge(self::forTenant($tenant, $tipoValido), $override ?? []);

        $reemplazos = [
            '{barberia}' => $this->marca,
            '{nombre}' => 'Cliente Demo',
            '{url}' => $this->enlaceCta,
        ];

        $this->encabezado = strtr((string) $tpl['encabezado'], $reemplazos);
        $this->asuntoFinal = strtr((string) $tpl['asunto'], $reemplazos);
        $this->saludo = strtr((string) $tpl['saludo'], $reemplazos);
        $this->cuerpo = strtr((string) $tpl['cuerpo'], $reemplazos);
        $this->botonTexto = strtr((string) $tpl['boton_texto'], $reemplazos);
        $this->pie = strtr((string) $tpl['pie'], $reemplazos);
    }

    public static function catalog(): array
    {
        return [
            [
                'id' => 'bienvenida',
                'nombre' => 'Bienvenida / Comunicado Oficial',
                'descripcion' => 'Correo promocional, de bienvenida o prueba general.',
            ],
            [
                'id' => 'confirmar_cuenta',
                'nombre' => 'Confirmación de Cuenta (Registro)',
                'descripcion' => 'Se envía automáticamente cuando un cliente crea su cuenta nueva.',
            ],
            [
                'id' => 'reestablecer_password',
                'nombre' => 'Restablecimiento de Contraseña',
                'descripcion' => 'Se envía automáticamente al solicitar recuperación de contraseña.',
            ],
        ];
    }

    public static function defaults(string $marca = '{barberia}', string $tipo = 'bienvenida'): array
    {
        return match ($tipo) {
            'confirmar_cuenta' => [
                'encabezado' => 'EST. BARBER SHOP · CONFIRMACIÓN DE CUENTA',
                'asunto' => "Confirma tu cuenta - {$marca}",
                'saludo' => '¡Hola, {nombre}!',
                'cuerpo' => "Has creado tu cuenta en {$marca}. Para comenzar a reservar tus citas, elegir a tu barbero favorito y disfrutar de nuestros servicios, confirma tu correo presionando el siguiente botón:",
                'boton_texto' => 'Confirmar mi Cuenta',
                'pie' => "{$marca} · Todos los derechos reservados · Tecnología por Angel DevSign.",
            ],
            'reestablecer_password' => [
                'encabezado' => 'EST. BARBER SHOP · SEGURIDAD',
                'asunto' => "Reestablece tu contraseña - {$marca}",
                'saludo' => 'Hola, {nombre}',
                'cuerpo' => "Has solicitado reestablecer la contraseña de tu cuenta en {$marca}. Presiona el siguiente botón para crear una nueva contraseña de forma segura:",
                'boton_texto' => 'Reestablecer Contraseña',
                'pie' => "{$marca} · Todos los derechos reservados · Tecnología por Angel DevSign.",
            ],
            default => [
                'encabezado' => 'EST. BARBER SHOP · COMUNICADO OFICIAL',
                'asunto' => "Bienvenido a {$marca} · Agenda tu cita en línea",
                'saludo' => "¡Hola! Qué gusto saludarte desde {$marca}",
                'cuerpo' => 'Ya puedes agendar tu próximo corte o servicio de barba en segundos, elegir a tu barbero favorito y confirmar tu horario sin llamadas ni esperas.',
                'boton_texto' => 'Agendar mi Cita Ahora',
                'pie' => "{$marca} · Todos los derechos reservados · Tecnología por Angel DevSign.",
            ],
        };
    }

    public static function allDefaults(string $marca = '{barberia}'): array
    {
        $res = [];
        foreach (array_keys(self::TIPOS) as $tipo) {
            $res[$tipo] = self::defaults($marca, $tipo);
        }

        return $res;
    }

    public static function forTenant(?Tenant $tenant, string $tipo = 'bienvenida'): array
    {
        $marca = $tenant?->nombre ?: '{barberia}';
        $defaults = self::defaults($marca, $tipo);
        $extra = is_array($tenant?->configuracion_extra) ? $tenant->configuracion_extra : [];

        $saved = is_array($extra['email_templates'][$tipo] ?? null)
            ? $extra['email_templates'][$tipo]
            : ($tipo === 'bienvenida' && is_array($extra['email_template'] ?? null) ? $extra['email_template'] : []);

        return array_merge($defaults, $saved);
    }

    public static function allForTenant(?Tenant $tenant): array
    {
        $res = [];
        foreach (array_keys(self::TIPOS) as $tipo) {
            $res[$tipo] = self::forTenant($tenant, $tipo);
        }

        return $res;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                $this->remitenteEmail,
                $this->marca,
            ),
            subject: $this->asuntoFinal,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.personalizado',
        );
    }
}
