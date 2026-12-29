@extends('errors.layout')

@section('code', '404')
@section('title', 'Página no encontrada')
@section('heading', 'No encontramos esta página')
@section('message', 'El enlace que abriste puede haber cambiado, expirado o no existir en esta barbería.')

@section('actions')
    <a href="{{ url('/') }}" class="err-btn err-btn-primary">Volver al inicio</a>
    <a href="{{ url('/cita') }}" class="err-btn err-btn-secondary">Reservar cita</a>
@endsection
