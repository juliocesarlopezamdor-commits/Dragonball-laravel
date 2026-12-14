@extends('layouts.app')
@section('title', 'Acceso denegado')
@section('content')
@php($mensaje = $exception->getMessage() && ! str_contains($exception->getMessage(), 'This action') ? $exception->getMessage() : 'No tienes permiso para acceder a esta página.')
<div class="error-page">
  <img src="{{ asset('img/ilustraciones/esfera-6.svg') }}" alt="" width="140" height="140">
  <div class="code">403</div>
  <h1>Acceso denegado</h1>
  <p class="muted">{{ $mensaje }}</p>
  <div class="cta-row" style="justify-content:center">
    <a class="btn btn--primary" href="{{ route('inicio') }}"><x-icon name="house"/>Volver al inicio</a>
    @guest<a class="btn" href="{{ route('login') }}"><x-icon name="log-in"/>Iniciar sesión</a>@endguest
  </div>
</div>
@endsection
