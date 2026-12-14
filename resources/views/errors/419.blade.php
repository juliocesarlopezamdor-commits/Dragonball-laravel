@extends('layouts.app')
@section('title', 'Sesión expirada')
@section('content')
<div class="error-page">
  <img src="{{ asset('img/ilustraciones/nube.webp') }}" alt="" width="140" height="140">
  <div class="code">419</div>
  <h1>Formulario expirado</h1>
  <p class="muted">Tu sesión de formulario expiró o no es válida. Recarga la página e inténtalo de nuevo.</p>
  <div class="cta-row" style="justify-content:center"><a class="btn btn--primary" href="{{ route('inicio') }}"><x-icon name="house"/>Volver al inicio</a></div>
</div>
@endsection
