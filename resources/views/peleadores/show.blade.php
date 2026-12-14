@extends('layouts.app')
@section('title', $peleador->nombre)
@section('content')
@php($admin = auth()->user()->esAdministrador())
<div class="breadcrumb"><a href="{{ route('peleadores.index') }}">Peleadores</a> / {{ $peleador->nombre }}</div>
<div class="page-head">
  <div class="profile-head">
    <x-retrato :peleador="$peleador" class="retrato--lg"/>
    <div><h2>{{ $peleador->nombre }}</h2><p class="muted" style="margin:0 0 .5rem">«{{ $peleador->alias }}»</p><x-badge :valor="$peleador->estado->value" :etiqueta="$peleador->estado->label()"/></div>
  </div>
  @if($admin)
  <div class="actions">
    <a class="btn btn--primary" href="{{ route('peleadores.edit', $peleador) }}"><x-icon name="pencil"/>Editar</a>
    <form method="POST" action="{{ route('peleadores.imagen_api', $peleador) }}" class="inline-form">
      @csrf<button class="btn" type="submit" title="Busca a este personaje en la API de Dragon Ball y le asigna su imagen"><x-icon name="search"/>Buscar imagen en la API</button></form>
    @if($peleador->esActivo())
    <form method="POST" action="{{ route('peleadores.baja', $peleador) }}" class="inline-form" data-confirm="«{{ $peleador->nombre }}» pasará a estado inactivo, pero su registro y su historial se conservarán." data-confirm-title="¿Dar de baja a este peleador?" data-confirm-ok="Dar de baja">
      @csrf<button class="btn btn--danger" type="submit" data-no-loading><x-icon name="ban"/>Dar de baja</button></form>
    @else
    <form method="POST" action="{{ route('peleadores.reactivar', $peleador) }}" class="inline-form">
      @csrf<button class="btn btn--success" type="submit" data-no-loading><x-icon name="rotate-ccw"/>Reactivar</button></form>
    @endif
    @if($tieneDuelos)
      <button class="btn btn--ghost" type="button" disabled title="Participa en duelos del historial: usa «Dar de baja»."><x-icon name="trash-2"/>Eliminar</button>
    @else
    <form method="POST" action="{{ route('peleadores.destroy', $peleador) }}" class="inline-form" data-confirm="Se eliminará definitivamente a «{{ $peleador->nombre }}». Esta acción no se puede deshacer." data-confirm-title="¿Eliminar peleador?" data-confirm-ok="Eliminar" data-confirm-kind="danger">
      @csrf @method('DELETE')<button class="btn btn--danger" type="submit" data-no-loading><x-icon name="trash-2"/>Eliminar</button></form>
    @endif
  </div>
  @endif
</div>

<div class="grid grid--2">
  <section class="card">
    <div class="card-head"><h2><x-icon name="user"/>Datos del peleador</h2></div>
    <dl class="kv">
      <div><dt>Procedencia</dt><dd>{{ $peleador->procedencia }}</dd></div>
      <div><dt>Raza / especie</dt><dd>{{ $peleador->raza }}</dd></div>
      <div><dt>Edad</dt><dd>{{ $peleador->edad }} años</dd></div>
      <div><dt>Categoría</dt><dd>{{ $peleador->categoria->label() }}</dd></div>
      <div><dt>Experiencia</dt><dd>{{ $peleador->experiencia->label() }}</dd></div>
      <div><dt>Estado</dt><dd>{{ $peleador->estado->label() }}</dd></div>
    </dl>
  </section>
  <section class="card">
    <div class="card-head"><h2><x-icon name="trophy"/>Récord en el torneo</h2></div>
    <div class="stat-trio">
      <div><b>{{ $stats['disputados'] }}</b><span>Combates</span></div>
      <div><b style="color:var(--green)">{{ $stats['victorias'] }}</b><span>Victorias</span></div>
      <div><b style="color:var(--red)">{{ $stats['derrotas'] }}</b><span>Derrotas</span></div>
    </div>
    <p class="help" style="margin-top:.8rem">Calculado a partir de los resultados registrados.</p>
  </section>
</div>

<section class="card" style="margin-top:1.1rem">
  <div class="card-head"><h2><x-icon name="swords"/>Duelos recientes</h2></div>
  @forelse($duelos as $d)
    <div class="duel-list-item">
      <div><strong><a href="{{ route('duelos.show', $d) }}">{{ $d->peleador1->nombre }} VS {{ $d->peleador2->nombre }}</a></strong>
        <div class="meta"><span><x-icon name="calendar" class="icon--xs"/>{{ $d->fecha->format('d/m/Y') }} {{ $d->horaCorta() }}</span><span><x-icon name="map-pin" class="icon--xs"/>{{ $d->arena }}</span><span><x-icon name="hash" class="icon--xs"/>{{ $d->ronda }}</span>
          @if($d->resultado)<span><x-icon name="crown" class="icon--xs"/>Ganó {{ $d->resultado->ganador->nombre }}</span>@endif</div></div>
      <x-badge :valor="$d->estado->value" :etiqueta="$d->estado->label()"/>
    </div>
  @empty
    <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/arena.svg') }}" alt="" width="120" height="120"><h3>Sin duelos todavía</h3><p>Este peleador aún no participa en ningún enfrentamiento.</p></div>
  @endforelse
</section>
@endsection
