<?php

namespace App\Mail;

use App\Services\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReestablecerPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $marca;

    public string $remitenteEmail;

    public array $temaCorreo;

    public array $tpl;

    public function __construct(
        public string $nombre,
        public string $token,
        ?string $marca = null,
    ) {
        $ctx = app(TenantContext::class);
        $this->marca = $marca ?: $ctx->brandName();
        $this->remitenteEmail = $ctx->mailFromAddress();
        $this->temaCorreo = $ctx->mailTheme();

        $raw = CorreoPersonalizadoMail::forTenant($ctx->current(), 'reestablecer_password');
        $reemplazos = ['{barberia}' => $this->marca, '{nombre}' => $this->nombre];
        $this->tpl = array_map(fn ($v) => strtr((string) $v, $reemplazos), $raw);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                $this->remitenteEmail,
                $this->marca,
            ),
            subject: $this->tpl['asunto'] ?: "Reestablece tu contraseña - {$this->marca}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reestablecer-password',
        );
    }
}
