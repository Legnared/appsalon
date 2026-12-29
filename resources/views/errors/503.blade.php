@extends('errors.layout')

@section('code', '503')
@section('title', 'En mantenimiento')
@section('heading', 'Estamos actualizando el sistema')
@section('message', 'Volveremos a estar en línea en unos minutos. Gracias por tu paciencia.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="err-btn err-btn-primary">Volver a intentar</button>
@endsection
