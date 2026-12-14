@extends('layouts.app')
@section('title', 'Resultados')
@section('content')
@php($admin = auth()->user()->esAdministrador())
<div class="page-head">
  <div><span class="eyebrow"><x-icon name="trophy" class="icon--xs"/> Historial</span><h1>Resultados</h1><p>Ganador, tipo de victoria y duración de cada combate concluido.</p></div>
  @if($admin)<div class="actions"><a class="btn btn--primary" href="{{ route('resultados.create') }}"><x-icon name="medal"/>Registrar resultado</a></div>@endif
</div>

<form method="GET" class="card filters" role="search" aria-label="Buscar y filtrar resultados">
  <div class="field field--search"><label for="f-q">Buscar peleador, arena u observaciones</label>
    <div class="search-wrap"><x-icon name="search"/><input class="input" id="f-q" type="search" name="q" value="{{ request('q') }}" placeholder="Ej. Goku, nocaut…" maxlength="100"></div></div>
  <div class="field"><label for="f-tipo">Tipo de victoria</label>
    <select class="select" id="f-tipo" name="tipo"><option value="">Todos</option>@foreach(\App\Enums\TipoVictoria::opciones() as $v => $l)<option value="{{ $v }}" @selected(request('tipo') === $v)>{{ $l }}</option>@endforeach</select></div>
  <div class="field"><label for="f-gan">Ganador</label>
    <select class="select" id="f-gan" name="ganador"><option value="">Todos</option>@foreach($ganadores as $p)<option value="{{ $p->id }}" @selected((string) request('ganador') === (string) $p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
  <div class="field"><label for="f-ronda">Ronda</label>
    <select class="select" id="f-ronda" name="ronda"><option value="">Todas</option>@foreach($rondas as $r)<option value="{{ $r }}" @selected(request('ronda') === $r)>{{ $r }}</option>@endforeach</select></div>
  <div class="field"><label for="f-arena">Arena</label>
    <select class="select" id="f-arena" name="arena"><option value="">Todas</option>@foreach($arenas as $a)<option value="{{ $a }}" @selected(request('arena') === $a)>{{ $a }}</option>@endforeach</select></div>
  <div class="filter-actions"><button type="submit" class="btn btn--primary" data-no-loading><x-icon name="search"/>Filtrar</button>@if($hayFiltros)<a class="btn btn--ghost" href="{{ route('resultados.index') }}">Limpiar</a>@endif</div>
</form>

@if($resultados->count())
<div class="grid grid--2">
  @foreach($resultados as $r)
  <article class="card result-card stack">
    <div class="duel-foot"><span class="winner-crown"><x-icon name="crown" class="icon--xs"/>Resultado #{{ $r->id }}</span><x-badge valor="finalizado" etiqueta="Finalizado"/></div>
    <x-versus :duelo="$r->duelo" :ganador="$r->ganador"/>
    <dl class="kv">
      <div><dt>Ganador</dt><dd>{{ $r->ganador->nombre }}</dd></div>
      <div><dt>Victoria</dt><dd>{{ $r->tipo_victoria->label() }}</dd></div>
      <div><dt>Duración</dt><dd>{{ $r->duracion_minutos }} min</dd></div>
      <div><dt>Fecha del combate</dt><dd>{{ $r->duelo->fecha->format('d/m/Y') }} {{ $r->duelo->horaCorta() }}</dd></div>
      <div><dt>Arena</dt><dd>{{ $r->duelo->arena }}</dd></div>
      <div><dt>Ronda</dt><dd>{{ $r->duelo->ronda }}</dd></div>
    </dl>
    @if($r->observaciones)<div class="quote">{{ \Illuminate\Support\Str::limit($r->observaciones, 220) }}</div>@endif
    <div class="duel-foot">
      <a class="btn btn--ghost btn--sm" href="{{ route('duelos.show', $r->duelo) }}"><x-icon name="eye"/>Ver duelo</a>
      @if($admin)<a class="btn btn--ghost btn--sm" href="{{ route('resultados.edit', $r) }}"><x-icon name="pencil"/>Corregir</a>@endif
    </div>
  </article>
  @endforeach
</div>
@else
<div class="card empty"><img class="empty-art" src="{{ asset('img/ilustraciones/esfera-7.svg') }}" alt="" width="120" height="120"><h3>{{ $hayFiltros ? 'Ningún resultado coincide con tu búsqueda' : 'Aún no hay resultados registrados' }}</h3>
  <p>@if($hayFiltros)<a href="{{ route('resultados.index') }}">Quitar filtros</a>@elseif($admin)Inicia un duelo y registra su resultado.@else Los resultados aparecerán cuando concluyan los combates.@endif</p></div>
@endif
{{ $resultados->links() }}
@endsection
