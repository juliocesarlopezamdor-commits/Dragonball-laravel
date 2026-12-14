@extends('layouts.app')
@section('title', $titulo)
@section('content')
<div class="breadcrumb"><a href="{{ route('resultados.index') }}">Resultados</a> / {{ $titulo }}</div>
<div class="page-head"><div><span class="eyebrow"><x-icon name="trophy" class="icon--xs"/> Resultados</span><h1>{{ $titulo }}</h1>
  <p>@if($editando)Corrige el resultado de {{ $duelo }}. El duelo permanece «Finalizado».@else Solo los duelos «En curso» sin resultado admiten registro. Al guardar, el duelo pasa a «Finalizado».@endif</p></div></div>

@if(! $editando && $elegibles->isEmpty() && ! $errors->any())
<div class="alert alert--info"><x-icon name="info"/><span>No hay duelos en curso. Primero <a href="{{ route('duelos.index', ['estado' => 'programado']) }}">inicia un duelo programado</a>.</span></div>
@endif

@php
  $etiquetaDuelo = fn ($d) => "#{$d->id} · {$d->peleador1->nombre} VS {$d->peleador2->nombre} · {$d->fecha->format('d/m/Y')} {$d->horaCorta()} · {$d->arena}";
  $opcionesDuelo = $editando ? [$duelo->id => $etiquetaDuelo($duelo)] : $elegibles->mapWithKeys(fn ($d) => [$d->id => $etiquetaDuelo($d)])->all();
  $opcionesGanador = $peleadores->mapWithKeys(fn ($p) => [$p->id => "{$p->nombre} ({$p->alias})"])->all();
@endphp
<form method="POST" action="{{ $editando ? route('resultados.update', $resultado) : route('resultados.store') }}" class="card form-card" data-validate>
  @csrf
  @if($editando) @method('PUT') @endif
  <x-errores-form/>
  <div class="form-grid">
    <div class="full">
      @if($editando)
        <x-campo name="duelo_id" label="Duelo" :value="$duelo->id" :options="$opcionesDuelo" disabled/>
      @else
        <x-campo name="duelo_id" label="Duelo" :value="$inicial" :options="$opcionesDuelo" vacio="Selecciona un duelo en curso" required/>
      @endif
    </div>
    <div><x-campo name="ganador_id" label="Peleador ganador" :value="$resultado?->ganador_id" :options="$opcionesGanador" vacio="Selecciona al ganador" required data-ganador="1"/></div>
    <div><x-campo name="tipo_victoria" label="Tipo de victoria" :value="$resultado?->tipo_victoria?->value" :options="\App\Enums\TipoVictoria::opciones()" vacio="Selecciona el tipo" required/></div>
    <div><x-campo name="duracion_minutos" label="Duración del combate (minutos)" type="number" :value="$resultado?->duracion_minutos" required min="1" max="1440" step="1" inputmode="numeric"/></div>
    <div class="full"><x-campo name="observaciones" label="Observaciones" type="textarea" :value="$resultado?->observaciones" maxlength="1000" placeholder="Describe cómo se desarrolló el combate (opcional)"/></div>
    @if($editando)<div class="full"><x-campo name="confirmar" label="Confirmo que deseo corregir este resultado histórico" type="checkbox" required/></div>@endif
  </div>
  <script type="application/json" id="duelos-data">@json((object) $duelosJson->all())</script>
  <div class="form-actions">
    <button type="submit" class="btn btn--primary"><x-icon name="check"/>{{ $boton }}</button>
    <a class="btn btn--ghost" href="{{ $editando ? route('duelos.show', $duelo) : route('resultados.index') }}">Cancelar</a>
  </div>
</form>
@endsection
