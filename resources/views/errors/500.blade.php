@extends('errors.layout')

@section('code', '500')
@section('title', 'Error interno')
@section('heading', 'Ocurrió un problema inesperado')
@section('message', 'Algo falló de nuestro lado al procesar tu solicitud. Intenta nuevamente en unos segundos.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">Reintentar</button>
    <a href="{{ url('/') }}" class="err-btn err-btn-secondary">Volver al inicio</a>
@endsection
