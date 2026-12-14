<!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Inicio') · Dragon Ball Torneos</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('img/favicon.svg') }}">
  <link rel="preload" href="{{ asset('fonts/SaiyanSans.ttf') }}" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
  <a class="skip-link" href="#contenido">Saltar al contenido</a>
  @php($usuario = auth()->user())
  @php($esAdmin = $usuario?->esAdministrador())

  <header class="topbar">
    <a class="brand" href="{{ route('inicio') }}" aria-label="Dragon Ball Torneos — Inicio">
      <img src="{{ asset('img/esfera.svg') }}" alt="" width="36" height="36">
      <span><b>Dragon Ball</b><small>Torneo de Artes Marciales</small></span>
    </a>

    <nav class="nav" id="main-nav" aria-label="Navegación principal">
      <a href="{{ route('inicio') }}" @class(['is-active' => request()->is('/')])><x-icon name="house"/>Inicio</a>
      <a href="{{ route('peleadores.index') }}" @class(['is-active' => request()->is('peleadores*')])><x-icon name="users"/>Peleadores</a>
      <a href="{{ route('duelos.index') }}" @class(['is-active' => request()->is('duelos*')])><x-icon name="swords"/>Duelos</a>
      <a href="{{ route('resultados.index') }}" @class(['is-active' => request()->is('resultados*')])><x-icon name="trophy"/>Resultados</a>
      @auth
        <a href="{{ route('perfil') }}" @class(['nav-admin', 'is-active' => request()->is('cuentas/perfil')])><x-icon name="user"/>Mi perfil</a>
      @endauth
      @if($esAdmin)
        <span class="nav-sep">Administración</span>
        <a class="nav-admin" href="{{ route('dashboard') }}"><x-icon name="layout-dashboard"/>Dashboard</a>
        <a class="nav-admin" href="{{ route('peleadores.create') }}"><x-icon name="user-plus"/>Nuevo peleador</a>
        <a class="nav-admin" href="{{ route('duelos.create') }}"><x-icon name="calendar-clock"/>Programar duelo</a>
        <a class="nav-admin" href="{{ route('resultados.create') }}"><x-icon name="medal"/>Registrar resultado</a>
      @endif
    </nav>

    <div class="topbar-actions">
      @auth
        <a class="user-chip" href="{{ route('perfil') }}" title="Mi perfil">
          <span class="avatar">{{ $usuario->inicial() }}</span>
          <span class="who"><span class="role">{{ $esAdmin ? 'Administrador' : 'Usuario' }}</span>{{ $usuario->nombreCorto() }}</span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="inline-form">
          @csrf
          <button type="submit" class="btn btn--ghost btn--sm" data-no-loading><x-icon name="log-out"/><span>Salir</span></button>
        </form>
      @else
        <a class="btn btn--ghost btn--sm" href="{{ route('login') }}"><x-icon name="log-in"/>Iniciar sesión</a>
        <a class="btn btn--primary btn--sm" href="{{ route('registro') }}"><x-icon name="user-plus"/>Registrarse</a>
      @endauth
    </div>
    <button type="button" class="btn btn--ghost btn--icon menu-toggle" id="menu-toggle" aria-controls="main-nav" aria-expanded="false" aria-label="Abrir menú"><x-icon name="menu" class="icon--lg"/></button>
  </header>

  <div class="shell">
    @if($esAdmin)
    <aside class="sidebar" aria-label="Administración">
      <h2>Administración</h2>
      <a @class(['is-active' => request()->is('panel')]) href="{{ route('dashboard') }}"><x-icon name="layout-dashboard"/>Dashboard</a>
      <h2>Peleadores</h2>
      <a @class(['is-active' => request()->is('peleadores')]) href="{{ route('peleadores.index') }}"><x-icon name="users"/>Listado</a>
      <a @class(['is-active' => request()->is('peleadores/nuevo')]) href="{{ route('peleadores.create') }}"><x-icon name="user-plus"/>Nuevo peleador</a>
      <h2>Duelos</h2>
      <a @class(['is-active' => request()->is('duelos')]) href="{{ route('duelos.index') }}"><x-icon name="swords"/>Listado</a>
      <a @class(['is-active' => request()->is('duelos/nuevo')]) href="{{ route('duelos.create') }}"><x-icon name="calendar-clock"/>Programar duelo</a>
      <h2>Resultados</h2>
      <a @class(['is-active' => request()->is('resultados')]) href="{{ route('resultados.index') }}"><x-icon name="trophy"/>Historial</a>
      <a @class(['is-active' => request()->is('resultados/nuevo')]) href="{{ route('resultados.create') }}"><x-icon name="medal"/>Registrar resultado</a>
    </aside>
    @endif

    <main class="main" id="contenido">
      @yield('content')
    </main>
  </div>

  <footer class="footer">
    <span class="footer-balls" aria-hidden="true">@for($i = 1; $i <= 7; $i++)<img src="{{ asset('img/ilustraciones/esfera-'.$i.'.svg') }}" alt="" width="22" height="22">@endfor</span>
    <span>Proyecto académico inspirado en el universo de Dragon Ball · Datos de demostración · Zona horaria: Ciudad de México</span>
  </footer>

  <x-mensajes/>
  <dialog class="modal" id="confirm-modal" aria-labelledby="confirm-title">
    <h2 id="confirm-title"><x-icon name="triangle-alert" class="icon--lg"/><span data-modal-title>¿Confirmas esta acción?</span></h2>
    <p class="muted" data-modal-text></p>
    <div class="modal-actions">
      <button type="button" class="btn btn--ghost" data-modal-cancel>Cancelar</button>
      <button type="button" class="btn btn--primary" data-modal-ok>Confirmar</button>
    </div>
  </dialog>
  <script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
