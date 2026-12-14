@extends('layouts.app')
@section('title', 'Iniciar sesión')
@section('content')
<div class="auth-wrap">
  <div class="card auth-card">
    <img class="brand-orb" src="{{ asset('img/ilustraciones/esfera-3.svg') }}" alt="">
    <h1>Iniciar sesión</h1>
    <p class="sub">Ingresa con tu correo electrónico y contraseña.</p>
    <form method="POST" action="{{ route('login') }}" data-validate>
      @csrf
      <x-errores-form/>
      <x-campo name="email" label="Correo electrónico" type="email" required autofocus autocomplete="email" placeholder="tu@correo.com"/>
      <x-campo name="password" label="Contraseña" type="password" required autocomplete="current-password"/>
      <div class="form-actions"><button type="submit" class="btn btn--primary btn--block"><x-icon name="log-in"/>Entrar</button></div>
    </form>
    <p class="muted" style="text-align:center;margin-top:1.2rem">¿No tienes cuenta? <a href="{{ route('registro') }}">Regístrate</a></p>
  </div>
</div>
@endsection
