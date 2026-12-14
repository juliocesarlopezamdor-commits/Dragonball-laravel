@extends('layouts.app')
@section('title', 'Mi perfil')
@section('content')
<div class="page-head"><div><span class="eyebrow"><x-icon name="user" class="icon--xs"/> Cuenta</span><h1>Mi perfil</h1><p>Información básica de tu cuenta.</p></div></div>
<div class="grid grid--2">
  <section class="card">
    <div class="card-head"><h2><x-icon name="shield-check"/>Datos de la cuenta</h2></div>
    <dl class="kv">
      <div><dt>Nombre</dt><dd>{{ auth()->user()->nombre }}</dd></div>
      <div><dt>Correo</dt><dd>{{ auth()->user()->email }}</dd></div>
      <div><dt>Rol</dt><dd>@if(auth()->user()->esAdministrador())<x-badge valor="activo" etiqueta="Administrador"/>@else<x-badge valor="programado" etiqueta="Usuario registrado"/>@endif</dd></div>
      <div><dt>Miembro desde</dt><dd>{{ auth()->user()->created_at?->format('d/m/Y') }}</dd></div>
    </dl>
  </section>
  <section class="card form-card">
    <div class="card-head"><h2><x-icon name="pencil"/>Editar nombre</h2></div>
    <form method="POST" action="{{ route('perfil.actualizar') }}" data-validate>
      @csrf
      <x-errores-form/>
      <x-campo name="nombre" label="Nombre" :value="auth()->user()->nombre" required maxlength="150"/>
      <div class="form-actions"><button type="submit" class="btn btn--primary"><x-icon name="check"/>Guardar</button></div>
    </form>
  </section>
</div>
@endsection
