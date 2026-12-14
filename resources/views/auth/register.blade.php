@extends('layouts.app')
@section('title', 'Crear cuenta')
@section('content')
<div class="auth-wrap">
  <div class="card auth-card">
    <img class="brand-orb" src="{{ asset('img/ilustraciones/esfera-5.svg') }}" alt="">
    <h1>Crear cuenta</h1>
    <p class="sub">Regístrate para consultar peleadores, duelos y resultados.</p>
    <form method="POST" action="{{ route('registro') }}" data-validate>
      @csrf
      <x-errores-form/>
      <x-campo name="nombre" label="Nombre" required autocomplete="name" placeholder="Tu nombre" maxlength="150"/>
      <x-campo name="email" label="Correo electrónico" type="email" required autocomplete="email" placeholder="tu@correo.com"/>
      <x-campo name="password" label="Contraseña" type="password" required autocomplete="new-password" minlength="8" help="Mínimo 8 caracteres; no puede ser común ni solo numérica."/>
      <x-campo name="password_confirmation" label="Confirmar contraseña" type="password" required autocomplete="new-password" data-match="password"/>
      <div class="form-actions"><button type="submit" class="btn btn--primary btn--block"><x-icon name="user-plus"/>Crear cuenta</button></div>
    </form>
    <p class="muted" style="text-align:center;margin-top:1.2rem">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
  </div>
</div>
@endsection
