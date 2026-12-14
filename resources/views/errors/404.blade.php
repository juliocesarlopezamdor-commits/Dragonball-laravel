@extends('layouts.app')
@section('title', 'Página no encontrada')
@section('content')
<div class="error-page">
  <img src="{{ asset('img/ilustraciones/shenlong.webp') }}" alt="" width="150" height="245" class="error-art">
  <div class="code">404</div>
  <h1>Esta página no existe</h1>
  <p class="muted">El recurso que buscas no se encontró. Pudo haber sido eliminado o la dirección es incorrecta.</p>
  <div class="cta-row" style="justify-content:center">
    <a class="btn btn--primary" href="{{ route('inicio') }}"><x-icon name="house"/>Volver al inicio</a>
    <a class="btn" href="{{ route('peleadores.index') }}"><x-icon name="users"/>Ver peleadores</a>
  </div>
</div>
@endsection
