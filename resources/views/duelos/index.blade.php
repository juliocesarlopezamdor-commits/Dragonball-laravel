@extends('layouts.app')
@section('title', 'Duelos')
@section('content')
@php($admin = auth()->user()->esAdministrador())
<div class="page-head">
  <div><span class="eyebrow"><x-icon name="swords" class="icon--xs"/> Enfrentamientos</span><h1>Duelos</h1><p>Próximos combates, duelos en curso, finalizados y cancelados.</p></div>
  @if($admin)<div class="actions"><a class="btn btn--primary" href="{{ route('duelos.create') }}"><x-icon name="calendar-clock"/>Programar duelo</a></div>@endif
</div>

<div class="chips" role="tablist" aria-label="Filtrar por estado">
  @foreach($pestanas as [$valor, $etiqueta, $n])
    <a @class(['chip', 'is-active' => (string) request('estado', '') === $valor]) href="{{ request()->fullUrlWithQuery(['estado' => $valor ?: null, 'page' => null]) }}">{{ $etiqueta }}<em>{{ $n }}</em></a>
  @endforeach
</div>

<form method="GET" class="card filters" role="search" aria-label="Buscar y filtrar duelos">
  <input type="hidden" name="estado" value="{{ request('estado') }}">
  <div class="field field--search"><label for="f-q">Buscar peleador, arena o ronda</label>
    <div class="search-wrap"><x-icon name="search"/><input class="input" id="f-q" type="search" name="q" value="{{ request('q') }}" placeholder="Ej. Goku, Vegeta…" maxlength="100"></div></div>
  <div class="field"><label for="f-fecha">Fecha</label><input class="input" id="f-fecha" type="date" name="fecha" value="{{ request('fecha') }}"></div>
  <div class="field"><label for="f-arena">Arena</label>
    <select class="select" id="f-arena" name="arena"><option value="">Todas</option>@foreach($arenas as $a)<option value="{{ $a }}" @selected(request('arena') === $a)>{{ $a }}</option>@endforeach</select></div>
  <div class="field"><label for="f-ronda">Ronda</label>
    <select class="select" id="f-ronda" name="ronda"><option value="">Todas</option>@foreach($rondas as $r)<option value="{{ $r }}" @selected(request('ronda') === $r)>{{ $r }}</option>@endforeach</select></div>
  <div class="field"><label for="f-orden">Orden</label>
    <select class="select" id="f-orden" name="orden"><option value="">Más próximos primero</option><option value="recientes" @selected(request('orden') === 'recientes')>Más recientes primero</option></select></div>
  <div class="filter-actions"><button type="submit" class="btn btn--primary" data-no-loading><x-icon name="search"/>Filtrar</button>@if($hayFiltros || request('orden'))<a class="btn btn--ghost" href="{{ route('duelos.index') }}">Limpiar</a>@endif</div>
</form>

@if($duelos->count())
<div class="grid grid--cards">
  @foreach($duelos as $d)
  <article class="card duel-card">
    <div class="duel-foot"><x-badge :valor="$d->estado->value" :etiqueta="$d->estado->label()"/>@if($d->estaAtrasado())<span class="badge badge--gold"><x-icon name="clock" class="icon--xs"/>Fecha vencida</span>@endif<span class="muted mono">#{{ $d->id }}</span></div>
    <x-versus :duelo="$d" :ganador="$d->resultado?->ganador"/>
    <div class="meta"><span><x-icon name="calendar" class="icon--xs"/>{{ $d->fecha->format('d/m/Y') }}</span><span><x-icon name="clock" class="icon--xs"/>{{ $d->horaCorta() }}</span><span><x-icon name="map-pin" class="icon--xs"/>{{ $d->arena }}</span><span><x-icon name="hash" class="icon--xs"/>{{ $d->ronda }}</span></div>
    <div class="duel-foot">
      <a class="btn btn--ghost btn--sm" href="{{ route('duelos.show', $d) }}"><x-icon name="eye"/>Ver detalle</a>
      @if($admin)
        @if($d->estado === \App\Enums\EstadoDuelo::Programado)
          <form method="POST" action="{{ route('duelos.iniciar', $d) }}" class="inline-form">@csrf<input type="hidden" name="next" value="{{ request()->getRequestUri() }}"><button class="btn btn--primary btn--sm" type="submit" data-no-loading><x-icon name="play"/>Iniciar</button></form>
        @elseif($d->estado === \App\Enums\EstadoDuelo::EnCurso)
          <a class="btn btn--primary btn--sm" href="{{ route('resultados.create', ['duelo' => $d->id]) }}"><x-icon name="medal"/>Resultado</a>
        @endif
      @endif
    </div>
  </article>
  @endforeach
</div>
@else
<div class="card empty"><img class="empty-art" src="{{ asset('img/ilustraciones/arena.svg') }}" alt="" width="120" height="120"><h3>{{ ($hayFiltros || request('estado')) ? 'No hay duelos con esos criterios' : 'Todavía no hay duelos programados' }}</h3>
  <p>@if($hayFiltros || request('estado'))<a href="{{ route('duelos.index') }}">Quitar filtros</a>@elseif($admin)Programa el primero con el botón «Programar duelo».@else Un administrador debe programar los enfrentamientos.@endif</p></div>
@endif
{{ $duelos->links() }}
@endsection
