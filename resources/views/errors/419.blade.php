@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesión expirada')
@section('heading', 'Tu sesión expiró')
@section('message', 'Por seguridad, la página caducó por inactividad. Recarga e inténtalo nuevamente.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">Recargar página</button>
    <a href="{{ url('/login') }}" class="err-btn err-btn-secondary">Iniciar sesión</a>
@endsection
