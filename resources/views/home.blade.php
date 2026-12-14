@extends('layouts.app')
@section('title', 'Inicio')
@section('content')
<section class="hero">
  <div>
    <span class="kicker"><x-icon name="star" class="icon--xs"/> Torneo de Artes Marciales</span>
    <h1>Dragon Ball <span>Torneo de Guerreros</span></h1>
    <p>Registra a los peleadores, programa los enfrentamientos, sigue cada duelo en tiempo real y consulta el historial de resultados del torneo. Toda la información se guarda en una base de datos relacional.</p>
    <div class="cta-row">
      <a class="btn btn--primary" href="{{ route('peleadores.index') }}"><x-icon name="users"/>Ver peleadores</a>
      <a class="btn" href="{{ route('duelos.index') }}"><x-icon name="swords"/>Ver duelos</a>
      <a class="btn" href="{{ route('resultados.index') }}"><x-icon name="trophy"/>Ver resultados</a>
    </div>
    @guest
    <div class="cta-row">
      <a class="btn btn--ghost" href="{{ route('registro') }}"><x-icon name="user-plus"/>Crear mi cuenta</a>
      <a class="btn btn--ghost" href="{{ route('login') }}"><x-icon name="log-in"/>Iniciar sesión</a>
    </div>
    @else
      @if(auth()->user()->esAdministrador())
      <div class="cta-row"><a class="btn btn--ghost" href="{{ route('dashboard') }}"><x-icon name="layout-dashboard"/>Ir al dashboard</a></div>
      @endif
    @endguest
  </div>
  <div class="hero-art" role="img" aria-label="Shenlong enroscado sobre una esfera del dragón de cuatro estrellas, con las otras seis esferas alrededor y una nube voladora">
    <img class="hero-fondo" src="{{ asset('img/ilustraciones/escena.svg') }}" alt="" width="500" height="600">
    <img class="hero-dragon" src="{{ asset('img/ilustraciones/shenlong.webp') }}" alt="" width="860" height="1407">
    <span class="hero-orbita" aria-hidden="true"><img src="{{ asset('img/ilustraciones/esfera-1.svg') }}" alt="" style="--i: 0"><img src="{{ asset('img/ilustraciones/esfera-2.svg') }}" alt="" style="--i: 1"><img src="{{ asset('img/ilustraciones/esfera-3.svg') }}" alt="" style="--i: 2"><img src="{{ asset('img/ilustraciones/esfera-4.svg') }}" alt="" style="--i: 3"><img src="{{ asset('img/ilustraciones/esfera-5.svg') }}" alt="" style="--i: 4"><img src="{{ asset('img/ilustraciones/esfera-6.svg') }}" alt="" style="--i: 5"><img src="{{ asset('img/ilustraciones/esfera-7.svg') }}" alt="" style="--i: 6"></span>
  </div>
</section>

<h2 class="section-title">El torneo en números</h2>
<div class="grid grid--stats">
  <div class="card stat"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-1.svg') }}" alt="" width="46" height="46"><span class="stat-value">{{ $stats['peleadores_activos'] }}</span><span class="stat-label">Peleadores activos</span></div>
  <div class="card stat stat--blue"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-2.svg') }}" alt="" width="46" height="46"><span class="stat-value">{{ $stats['duelos_programados'] }}</span><span class="stat-label">Duelos programados</span></div>
  <div class="card stat stat--green"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-3.svg') }}" alt="" width="46" height="46"><span class="stat-value">{{ $stats['duelos_finalizados'] }}</span><span class="stat-label">Duelos finalizados</span></div>
  <div class="card stat stat--orange"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-4.svg') }}" alt="" width="46" height="46"><span class="stat-value">{{ $stats['total_resultados'] }}</span><span class="stat-label">Resultados registrados</span></div>
</div>

<h2 class="section-title">¿Qué puedes hacer?</h2>
<div class="grid grid--cards">
  <article class="card feature"><img class="feature-art" src="{{ asset('img/ilustraciones/radar.svg') }}" alt="" width="84" height="84"><h3>Peleadores</h3><p class="muted">Consulta nombre, alias, raza, procedencia, categoría y nivel de experiencia de cada guerrero.</p></article>
  <article class="card feature"><img class="feature-art" src="{{ asset('img/ilustraciones/arena.svg') }}" alt="" width="84" height="84"><h3>Duelos</h3><p class="muted">Enfrentamientos con fecha, hora, arena, ronda y estado: programado, en curso, finalizado o cancelado.</p></article>
  <article class="card feature"><img class="feature-art" src="{{ asset('img/ilustraciones/pergamino.svg') }}" alt="" width="84" height="84"><h3>Resultados</h3><p class="muted">Ganador, tipo de victoria, duración y observaciones de cada combate concluido.</p></article>
  <article class="card feature"><img class="feature-art" src="{{ asset('img/ilustraciones/capsula.svg') }}" alt="" width="84" height="84"><h3>Administración segura</h3><p class="muted">Solo los administradores pueden registrar, editar y dar de baja; los usuarios normales consultan.</p></article>
</div>
@endsection
