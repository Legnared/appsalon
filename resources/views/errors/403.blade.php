@extends('errors.layout')

@php
    $rawMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $esSuspendida = str_contains(mb_strtolower($rawMessage), 'suspendida');
    $waDigits = preg_replace('/\D+/', '', (string) (($currentTenant->whatsapp_negocio ?? '') ?: config('payments.whatsapp_negocio', '')));
@endphp

@section('code', '403')
@section('title', $esSuspendida ? 'Servicio Temporalmente Suspendido' : 'Acceso Restringido')
@section('heading', $esSuspendida ? 'Sitio temporalmente no disponible' : 'No tienes permiso para entrar aquí')
@section('message', $rawMessage !== '' ? $rawMessage : 'No cuentas con los permisos necesarios para consultar esta sección.')

@section('actions')
    @if ($esSuspendida)
        @if ($waDigits !== '')
            <a href="https://wa.me/{{ $waDigits }}" target="_blank" rel="noopener noreferrer" class="err-btn err-btn-primary">
                Contactar soporte por WhatsApp
            </a>
        @endif
        <a href="{{ url('/saas') }}" class="err-btn err-btn-secondary">
            Acceso administrador
        </a>
    @else
        <a href="{{ url('/') }}" class="err-btn err-btn-primary">Volver al inicio</a>
        <a href="{{ url('/login') }}" class="err-btn err-btn-secondary">Iniciar sesión</a>
    @endif
@endsection
