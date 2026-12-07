<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reestablece tu contraseña - {{ $marca ?? config('app.name') }}</title>
</head>
@php
    $enlace = url('/reestablecer?token=' . urlencode($token));
    $nombreMarca = $marca ?? config('app.name', 'Barbería');
    $t = $temaCorreo ?? [
        'acento' => '#d4a259',
        'btn_texto' => '#141210',
        'bg_outer' => '#141210',
        'bg_card' => '#1f1b17',
        'bg_header' => '#241e19',
        'bg_footer' => '#161310',
        'border' => '#4a3a26',
        'texto' => '#f5efe6',
        'texto_suave' => '#b9afa1',
        'tagline' => 'Recuperación de Contraseña',
    ];
    $p = $tpl ?? [];
    $encabezadoTxt = $p['encabezado'] ?? 'EST. BARBER SHOP · SEGURIDAD';
    $saludoTxt = $p['saludo'] ?? "Hola, {$nombre}";
    $cuerpoTxt = $p['cuerpo'] ?? "Has solicitado reestablecer la contraseña de tu cuenta en {$nombreMarca}. Presiona el siguiente botón para crear una nueva contraseña de forma segura:";
    $botonTxt = $p['boton_texto'] ?? 'Reestablecer Contraseña';
    $pieTxt = $p['pie'] ?? "© " . date('Y') . " {$nombreMarca}. Todos los derechos reservados.";
@endphp
<body style="margin:0;padding:0;background-color:{{ $t['bg_outer'] }};font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:{{ $t['texto'] }};">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:{{ $t['bg_outer'] }};padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:{{ $t['bg_card'] }};border:1px solid {{ $t['border'] }};border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px 20px;text-align:center;background-color:{{ $t['bg_header'] }};border-bottom:1px solid {{ $t['border'] }};">
                            <p style="margin:0 0 6px;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:{{ $t['acento'] }};font-weight:700;">
                                {{ $encabezadoTxt }}
                            </p>
                            <h1 style="margin:0;font-family:Georgia,'Times New Roman',serif;font-size:28px;color:{{ $t['texto'] }};font-weight:700;">
                                {{ $nombreMarca }}
                            </h1>
                            <p style="margin:6px 0 0;font-size:13px;color:{{ $t['texto_suave'] }};">
                                Recuperación de Contraseña
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px;">
                            <h2 style="margin:0 0 14px;font-family:Georgia,'Times New Roman',serif;font-size:22px;color:{{ $t['texto'] }};">
                                {{ $saludoTxt }}
                            </h2>
                            <p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:{{ $t['texto'] }};">
                                {!! nl2br(e($cuerpoTxt)) !!}
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:26px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $enlace }}" style="display:inline-block;padding:14px 32px;background-color:{{ $t['acento'] }};color:{{ $t['btn_texto'] }};text-decoration:none;font-size:15px;font-weight:700;border-radius:10px;letter-spacing:0.3px;">
                                            {{ $botonTxt }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 10px;font-size:13px;line-height:1.5;color:{{ $t['texto_suave'] }};">
                                Si el botón no funciona, copia y pega este enlace en tu navegador:
                            </p>
                            <p style="margin:0 0 22px;font-size:12px;word-break:break-all;color:{{ $t['acento'] }};">
                                <a href="{{ $enlace }}" style="color:{{ $t['acento'] }};text-decoration:underline;">{{ $enlace }}</a>
                            </p>

                            <p style="margin:0;font-size:13px;line-height:1.5;color:{{ $t['texto_suave'] }};border-top:1px dashed {{ $t['border'] }};padding-top:16px;">
                                Si tú no solicitaste este cambio, puedes ignorar este correo; tu contraseña actual seguirá intacta.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 32px;text-align:center;background-color:{{ $t['bg_footer'] }};border-top:1px solid {{ $t['border'] }};">
                            <p style="margin:0;font-size:12px;color:{{ $t['texto_suave'] }};">
                                {{ $pieTxt }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
