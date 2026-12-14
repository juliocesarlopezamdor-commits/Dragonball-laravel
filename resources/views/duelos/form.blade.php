@extends('layouts.app')
@section('title', $titulo)
@section('content')
@php($opts = $peleadores->mapWithKeys(fn ($p) => [$p->id => "{$p->nombre} ({$p->alias})"])->all())
<div class="breadcrumb"><a href="{{ route('duelos.index') }}">Duelos</a> / {{ $titulo }}</div>
<div class="page-head"><div><span class="eyebrow"><x-icon name="swords" class="icon--xs"/> Duelos</span><h1>{{ $titulo }}</h1>
  <p>Hora en zona horaria de Ciudad de México. Un peleador no puede tener combates simultáneos ni enfrentarse a sí mismo.</p></div></div>
<form method="POST" action="{{ $editando ? route('duelos.update', $duelo) : route('duelos.store') }}" class="card form-card" data-validate>
  @csrf
  @if($editando) @method('PUT') @endif
  <x-errores-form/>
  <div class="form-grid">
    <div><x-campo name="peleador_1_id" label="Peleador 1" :value="$duelo->peleador_1_id" :options="$opts" vacio="Selecciona un peleador" required/></div>
    <div><x-campo name="peleador_2_id" label="Peleador 2" :value="$duelo->peleador_2_id" :options="$opts" vacio="Selecciona un peleador" required data-distinct-from="peleador_1_id"/></div>
    <div><x-campo name="fecha" label="Fecha" type="date" :value="$duelo->fecha?->format('Y-m-d')" required/></div>
    <div><x-campo name="hora" label="Hora (Ciudad de México)" type="time" :value="$duelo->exists ? $duelo->horaCorta() : null" required/></div>
    <div><x-campo name="arena" label="Arena o lugar" :value="$duelo->arena" required maxlength="120" placeholder="Ej. Arena del Torneo del Poder"/></div>
    <div><x-campo name="ronda" label="Ronda del torneo" :value="$duelo->ronda" required maxlength="60" placeholder="Ej. Cuartos de final"/></div>
    @unless($editando)
    <div><x-campo name="estado" label="Estado inicial" :value="$duelo->estado?->value" :options="['programado' => 'Programado', 'en_curso' => 'En curso']" required/></div>
    @endunless
  </div>
  <div class="form-actions">
    <button type="submit" class="btn btn--primary"><x-icon name="check"/>{{ $boton }}</button>
    <a class="btn btn--ghost" href="{{ $editando ? route('duelos.show', $duelo) : route('duelos.index') }}">Cancelar</a>
  </div>
</form>
@endsection
