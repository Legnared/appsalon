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

    public function __construct(
        public string $nombre,
        public string $token,
        ?string $marca = null,
    ) {
        $ctx = app(TenantContext::class);
        $this->marca = $marca ?: $ctx->brandName();
        $this->remitenteEmail = $ctx->mailFromAddress();
        $this->temaCorreo = $ctx->mailTheme();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                $this->remitenteEmail,
                $this->marca,
            ),
            subject: "Reestablece tu contraseña - {$this->marca}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reestablecer-password',
        );
    }
}
