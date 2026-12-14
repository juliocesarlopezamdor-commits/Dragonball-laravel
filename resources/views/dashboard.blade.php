@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-head">
  <div>
    <span class="eyebrow"><x-icon name="layout-dashboard" class="icon--xs"/> Panel administrativo</span>
    <h1>Dashboard del torneo</h1>
    <p>Cifras calculadas en vivo desde la base de datos.</p>
  </div>
  <div class="actions">
    <a class="btn btn--primary" href="{{ route('duelos.create') }}"><x-icon name="calendar-clock"/>Programar duelo</a>
    <a class="btn" href="{{ route('peleadores.create') }}"><x-icon name="user-plus"/>Nuevo peleador</a>
  </div>
</div>

<div class="grid grid--stats">
  <div class="card stat"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-1.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="total-peleadores">{{ $stats['total_peleadores'] }}</span><span class="stat-label">Peleadores registrados</span></div>
  <div class="card stat stat--green"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-2.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="peleadores-activos">{{ $stats['peleadores_activos'] }}</span><span class="stat-label">Peleadores activos</span></div>
  <div class="card stat stat--blue"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-3.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="programados">{{ $stats['duelos_programados'] }}</span><span class="stat-label">Duelos programados</span></div>
  <div class="card stat stat--orange"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-4.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="en-curso">{{ $stats['duelos_en_curso'] }}</span><span class="stat-label">Duelos en curso</span></div>
  <div class="card stat stat--green"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-5.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="finalizados">{{ $stats['duelos_finalizados'] }}</span><span class="stat-label">Duelos finalizados</span></div>
  <div class="card stat stat--red"><img class="stat-ball" src="{{ asset('img/ilustraciones/esfera-6.svg') }}" alt="" width="46" height="46"><span class="stat-value" data-stat="cancelados">{{ $stats['duelos_cancelados'] }}</span><span class="stat-label">Duelos cancelados</span></div>
</div>

<div class="grid grid--2" style="margin-top:1.1rem">
  <section class="card">
    <div class="card-head"><h2><x-icon name="calendar-clock"/>Próximos enfrentamientos</h2><a class="btn btn--ghost btn--sm" href="{{ route('duelos.index', ['estado' => 'programado']) }}">Ver todos</a></div>
    @forelse($proximos as $d)
      <div class="duel-list-item">
        <div><strong><a href="{{ route('duelos.show', $d) }}">{{ $d->peleador1->nombre }} VS {{ $d->peleador2->nombre }}</a></strong>
          <div class="meta"><span><x-icon name="calendar" class="icon--xs"/>{{ $d->fecha->format('d/m/Y') }}</span><span><x-icon name="clock" class="icon--xs"/>{{ $d->horaCorta() }}</span><span><x-icon name="map-pin" class="icon--xs"/>{{ $d->arena }}</span><span><x-icon name="hash" class="icon--xs"/>{{ $d->ronda }}</span></div></div>
        <x-badge :valor="$d->estado->value" :etiqueta="$d->estado->label()"/>
      </div>
    @empty
      <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/pergamino.svg') }}" alt="" width="120" height="120"><h3>Sin enfrentamientos próximos</h3><p>Programa un duelo para que aparezca aquí.</p></div>
    @endforelse
  </section>

  <section class="card">
    <div class="card-head"><h2><x-icon name="trophy"/>Últimos resultados</h2><a class="btn btn--ghost btn--sm" href="{{ route('resultados.index') }}">Ver historial</a></div>
    @forelse($ultimosResultados as $r)
      <div class="duel-list-item">
        <div><strong><a href="{{ route('duelos.show', $r->duelo) }}">{{ $r->duelo->peleador1->nombre }} VS {{ $r->duelo->peleador2->nombre }}</a></strong>
          <div class="meta"><span><x-icon name="crown" class="icon--xs"/>Ganó {{ $r->ganador->nombre }}</span><span><x-icon name="timer" class="icon--xs"/>{{ $r->duracion_minutos }} min</span><span>{{ $r->tipo_victoria->label() }}</span></div></div>
        <x-badge valor="finalizado" etiqueta="Finalizado"/>
      </div>
    @empty
      <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/esfera-7.svg') }}" alt="" width="120" height="120"><h3>Aún no hay resultados</h3><p>Los resultados registrados aparecerán aquí.</p></div>
    @endforelse
  </section>

  <section class="card">
    <div class="card-head"><h2><x-icon name="flame"/>Combates en curso</h2></div>
    @forelse($enCurso as $d)
      <div class="duel-list-item">
        <strong><a href="{{ route('duelos.show', $d) }}">{{ $d->peleador1->nombre }} VS {{ $d->peleador2->nombre }}</a></strong>
        <a class="btn btn--primary btn--sm" href="{{ route('resultados.create', ['duelo' => $d->id]) }}"><x-icon name="medal"/>Registrar resultado</a>
      </div>
    @empty
      <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/energia.svg') }}" alt="" width="120" height="120"><h3>No hay combates en curso</h3></div>
    @endforelse
  </section>

  <section class="card">
    <div class="card-head"><h2><x-icon name="list-filter"/>Distribución de duelos</h2><span class="muted">{{ $stats['total_duelos'] }} en total</span></div>
    @foreach($distribucion as [$nombre, $clave, $valor, $pct])
      <div class="progress-row"><span>{{ $nombre }}</span><div class="bar bar--{{ $clave }}"><i style="width: {{ $pct }}%"></i></div><b class="mono">{{ $valor }}</b></div>
    @endforeach
  </section>
</div>
@endsection
