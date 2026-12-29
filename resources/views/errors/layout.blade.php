<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $tenant = $currentTenant ?? null;
        $marca = $tenant?->nombre ?: config('app.name', 'BarberShop');
        $logoUrl = $tenant?->logo_url ?: '/img/icono.png';
        $acento = $tenant?->color_primario ?: '#d4a259';
        $tema = method_exists($tenant ?? new stdClass(), 'temaDiseno') ? $tenant->temaDiseno() : 'rustico_editorial';
        $esClaro = $tema === 'boutique_claro';
        $esUrbano = $tema === 'moderno_urbano';

        $bg = $esClaro ? '#f6f4ef' : ($esUrbano ? '#0b1019' : '#141210');
        $surface = $esClaro ? '#ffffff' : ($esUrbano ? '#131b2b' : '#1f1b17');
        $ink = $esClaro ? '#18181b' : '#f5efe6';
        $muted = $esClaro ? '#52525b' : '#b9afa1';
        $border = $esClaro ? 'rgba(24, 24, 27, 0.12)' : 'rgba(255, 255, 255, 0.1)';

        $cleanHex = ltrim($acento, '#');
        $onAccent = '#141210';
        if (strlen($cleanHex) === 6) {
            $r = hexdec(substr($cleanHex, 0, 2)) / 255;
            $g = hexdec(substr($cleanHex, 2, 2)) / 255;
            $b = hexdec(substr($cleanHex, 4, 2)) / 255;
            $lum = 0.2126 * ($r <= 0.03928 ? $r / 12.92 : pow(($r + 0.055) / 1.055, 2.4))
                 + 0.7152 * ($g <= 0.03928 ? $g / 12.92 : pow(($g + 0.055) / 1.055, 2.4))
                 + 0.0722 * ($b <= 0.03928 ? $b / 12.92 : pow(($b + 0.055) / 1.055, 2.4));
            $onAccent = (($lum + 0.05) / 0.057) >= (1.05 / ($lum + 0.05)) ? '#141210' : '#ffffff';
        }
    @endphp
    <title>@yield('title', 'Error') · {{ $marca }}</title>
    <link rel="icon" href="{{ $logoUrl }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: radial-gradient(circle at top right, color-mix(in srgb, {{ $acento }} 14%, {{ $bg }}) 0%, {{ $bg }} 62%);
            color: {{ $ink }};
            font-family: 'Poppins', system-ui, -apple-system, sans-serif;
        }
        .err-card {
            width: 100%;
            max-width: 520px;
            background: {{ $surface }};
            border: 1px solid {{ $border }};
            border-top: 4px solid {{ $acento }};
            border-radius: {{ $esUrbano ? '12px' : '18px' }};
            padding: 36px 32px 28px;
            text-align: center;
            box-shadow: 0 24px 60px rgba(0, 0, 0, {{ $esClaro ? '0.08' : '0.45' }});
        }
        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
        }
        .err-brand img {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid {{ $border }};
        }
        .err-brand span {
            font-family: {{ $esUrbano ? "'Poppins', sans-serif" : "'Playfair Display', Georgia, serif" }};
            font-size: 18px;
            font-weight: 700;
            color: {{ $ink }};
        }
        .err-code {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 999px;
            background: color-mix(in srgb, {{ $acento }} 16%, transparent);
            border: 1px solid color-mix(in srgb, {{ $acento }} 45%, transparent);
            color: {{ $esClaro ? $ink : $acento }};
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        h1 {
            margin: 0 0 12px;
            font-family: {{ $esUrbano ? "'Poppins', sans-serif" : "'Playfair Display', Georgia, serif" }};
            font-size: clamp(24px, 4vw, 30px);
            line-height: 1.2;
            color: {{ $ink }};
        }
        p.err-msg {
            margin: 0 0 26px;
            font-size: 14.5px;
            line-height: 1.65;
            color: {{ $muted }};
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 22px;
            border-radius: {{ $esUrbano ? '8px' : '10px' }};
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .err-btn:hover { transform: translateY(-1px); }
        .err-btn-primary {
            background: {{ $acento }};
            color: {{ $onAccent }};
        }
        .err-btn-secondary {
            background: transparent;
            color: {{ $ink }};
            border-color: {{ $border }};
        }
        .err-footer {
            margin-top: 26px;
            padding-top: 16px;
            border-top: 1px dashed {{ $border }};
            font-size: 12px;
            color: {{ $muted }};
        }
        .err-footer a {
            color: {{ $esClaro ? $ink : $acento }};
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <main class="err-card">
        <div class="err-brand">
            <img src="{{ $logoUrl }}" alt="{{ $marca }}">
            <span>{{ $marca }}</span>
        </div>

        <div>
            <span class="err-code">Error @yield('code')</span>
        </div>

        <h1>@yield('heading')</h1>
        <p class="err-msg">@yield('message')</p>

        <div class="err-actions">
            @yield('actions')
        </div>

        <div class="err-footer">
            @yield('footer', 'Tecnología por Angel DevSign')
        </div>
    </main>
</body>
</html>
