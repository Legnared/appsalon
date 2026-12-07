<?php

namespace App\Services;

use App\Models\Tenant;

class TenantContext
{
    private ?Tenant $tenant = null;

    private bool $masterPortal = false;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function setMasterPortal(bool $value): void
    {
        $this->masterPortal = $value;
    }

    public function isMasterPortal(): bool
    {
        return $this->masterPortal;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function brandName(): string
    {
        return $this->tenant?->nombre ?: (string) config('app.name', "Danny's BarberShop");
    }

    /**
     * Devuelve el correo remitente dinámico según el subdominio/slug del tenant
     * sobre el dominio verificado en Resend (ej. demo@angeldevsign.com, barberia@angeldevsign.com).
     */
    public function mailFromAddress(): string
    {
        $fallback = (string) config('mail.from.address', 'citas@angeldevsign.com');
        $slug = strtolower(trim((string) ($this->tenant?->slug ?? '')));

        if ($slug === '' || ! str_contains($fallback, '@')) {
            return $fallback;
        }

        [, $dominio] = explode('@', $fallback, 2);
        $localPart = preg_replace('/[^a-z0-9._-]/', '', $slug) ?: 'citas';

        // Si el dominio es onboarding@resend.dev (sandbox), conservar fallback
        if (strtolower($dominio) === 'resend.dev') {
            return $fallback;
        }

        return "{$localPart}@{$dominio}";
    }

    /**
     * Paleta y estilo visual dinámico para correos según el tenant activo.
     */
    public function mailTheme(): array
    {
        $tenant = $this->tenant;
        $acento = (string) ($tenant?->color_primario ?: '#d4a259');
        $tema = $tenant ? $tenant->temaDiseno() : 'rustico_editorial';
        $tagline = (string) ($tenant?->tagline ?: 'Estilo & Precisión');

        if ($tema === 'boutique_claro') {
            return [
                'acento' => $acento,
                'btn_texto' => '#ffffff',
                'bg_outer' => '#f5f2ec',
                'bg_card' => '#ffffff',
                'bg_header' => '#faf7f2',
                'bg_footer' => '#f3efe7',
                'border' => '#e2d9cb',
                'texto' => '#1e1b18',
                'texto_suave' => '#5c5347',
                'tagline' => $tagline,
            ];
        }

        if ($tema === 'moderno_urbano') {
            return [
                'acento' => $acento,
                'btn_texto' => '#ffffff',
                'bg_outer' => '#0b1120',
                'bg_card' => '#111827',
                'bg_header' => '#0f172a',
                'bg_footer' => '#0a0f1d',
                'border' => '#1f2937',
                'texto' => '#f8fafc',
                'texto_suave' => '#94a3b8',
                'tagline' => $tagline,
            ];
        }

        return [
            'acento' => $acento,
            'btn_texto' => '#141210',
            'bg_outer' => '#141210',
            'bg_card' => '#1f1b17',
            'bg_header' => '#241e19',
            'bg_footer' => '#161310',
            'border' => '#4a3a26',
            'texto' => '#f5efe6',
            'texto_suave' => '#b9afa1',
            'tagline' => $tagline,
        ];
    }

    /**
     * Genera la ruta de almacenamiento aislada por tenant dentro del disco público.
     */
    public function storagePath(string $folder): string
    {
        $cleanFolder = trim($folder, '/');

        if ($this->tenant) {
            return "tenants/{$this->tenant->id}/{$cleanFolder}";
        }

        return $cleanFolder;
    }

    /**
     * Devuelve la configuración efectiva de pagos para el tenant activo,
     * con fallback seguro a config/payments.php.
     */
    public function paymentConfig(): array
    {
        $tenant = $this->tenant;

        return [
            'driver' => $tenant?->payment_driver ?: (string) config('payments.default', 'sandbox'),
            'currency' => $tenant?->moneda ?: (string) config('payments.currency', 'MXN'),
            'anticipo_tipo' => $tenant?->anticipo_tipo ?: (string) config('payments.anticipo.tipo', 'fijo'),
            'anticipo_valor' => $tenant?->anticipo_valor !== null
                ? (float) $tenant->anticipo_valor
                : (float) config('payments.anticipo.valor', 100),
            'spei' => [
                'banco' => $tenant?->spei_banco ?: (string) config('payments.spei.banco', 'Mercado Pago / STP'),
                'titular' => $tenant?->spei_titular ?: (string) config('payments.spei.titular', 'Barber Dani'),
                'clabe' => $tenant?->spei_clabe ?: (string) config('payments.spei.clabe', ''),
            ],
            'whatsapp_negocio' => $tenant?->whatsapp_negocio ?: (string) config('payments.whatsapp_negocio', ''),
            'mercadopago' => [
                'access_token' => $tenant?->mercadopago_access_token ?: (string) config('payments.drivers.mercadopago.access_token', ''),
                'public_key' => $tenant?->mercadopago_public_key ?: (string) config('payments.drivers.mercadopago.public_key', ''),
                'point_device_id' => $tenant?->mercadopago_point_device_id ?: (string) config('payments.drivers.mercadopago.point_device_id', ''),
                'notification_url' => $tenant?->mercadopago_webhook_url ?: (string) config('payments.drivers.mercadopago.notification_url', ''),
            ],
        ];
    }

    /**
     * Representación segura del tenant actual para compartir vía Inertia.
     */
    public function frontendPayload(): array
    {
        if ($this->masterPortal) {
            return [
                'id' => $this->tenant?->id,
                'nombre' => 'Angel DevSign · Consola SaaS',
                'slug' => 'admin',
                'tagline' => 'Panel Maestro Multi-Tenant de Barberías',
                'logo_url' => '/img/icono.png',
                'hero_url' => '/img/1.webp',
                'color_primario' => '#d4a259',
                'tema_diseno' => 'moderno_urbano',
                'whatsapp_negocio' => '',
                'plan' => 'anual',
                'es_portal_maestro' => true,
            ];
        }

        if ($this->tenant) {
            return $this->tenant->toFrontendArray();
        }

        return [
            'id' => null,
            'nombre' => (string) config('app.name', "Danny's BarberShop"),
            'slug' => 'dannys',
            'tagline' => 'Estilo & Precisión',
            'logo_url' => '/img/icono.png',
            'hero_url' => '/img/1.webp',
            'color_primario' => '#d4a259',
            'tema_diseno' => 'rustico_editorial',
            'whatsapp_negocio' => (string) config('payments.whatsapp_negocio', ''),
            'plan' => 'anual',
        ];
    }
}
