@extends('errors.layout')

@section('code', '429')
@section('title', 'Demasiados intentos')
@section('heading', 'Espera un momento')
@section('message', 'Recibimos demasiadas solicitudes seguidas desde tu conexión. Espera un minuto e intenta de nuevo.')

@section('actions')
    <a href="{{ url('/') }}" class="err-btn err-btn-primary">Volver al inicio</a>
@endsection
