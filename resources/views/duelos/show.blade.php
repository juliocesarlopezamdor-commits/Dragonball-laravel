@extends('layouts.app')
@section('title', (string) $duelo)
@section('content')
@php($admin = auth()->user()->esAdministrador())
@php($E = \App\Enums\EstadoDuelo::class)
<div class="breadcrumb"><a href="{{ route('duelos.index') }}">Duelos</a> / Duelo #{{ $duelo->id }}</div>
<div class="page-head">
  <div><span class="eyebrow"><x-icon name="swords" class="icon--xs"/> Duelo #{{ $duelo->id }}</span><h1>{{ $duelo->peleador1->nombre }} VS {{ $duelo->peleador2->nombre }}</h1><p><x-badge :valor="$duelo->estado->value" :etiqueta="$duelo->estado->label()"/></p></div>
  @if($admin)
  <div class="actions">
    @if($duelo->estado === $E::Programado)
      <form method="POST" action="{{ route('duelos.iniciar', $duelo) }}" class="inline-form" data-confirm="El duelo pasará a «En curso» y podrá registrarse su resultado." data-confirm-title="¿Iniciar el combate?" data-confirm-ok="Iniciar combate">
        @csrf<button class="btn btn--primary" type="submit" data-no-loading><x-icon name="play"/>Iniciar combate</button></form>
      <a class="btn" href="{{ route('duelos.edit', $duelo) }}"><x-icon name="pencil"/>Editar</a>
    @elseif($duelo->estado === $E::EnCurso)
      <a class="btn btn--primary" href="{{ route('resultados.create', ['duelo' => $duelo->id]) }}"><x-icon name="medal"/>Registrar resultado</a>
    @endif
    @if(in_array($duelo->estado, [$E::Programado, $E::EnCurso], true))
      <form method="POST" action="{{ route('duelos.cancelar', $duelo) }}" class="inline-form" data-confirm="El duelo quedará cancelado y ya no admitirá resultados." data-confirm-title="¿Cancelar el duelo?" data-confirm-ok="Cancelar duelo" data-confirm-kind="danger">
        @csrf<button class="btn btn--danger" type="submit" data-no-loading><x-icon name="ban"/>Cancelar duelo</button></form>
    @endif
    @if(in_array($duelo->estado, [$E::Programado, $E::Cancelado], true))
      <form method="POST" action="{{ route('duelos.destroy', $duelo) }}" class="inline-form" data-confirm="Se eliminará definitivamente el duelo {{ $duelo }}. Esta acción no se puede deshacer." data-confirm-title="¿Eliminar duelo?" data-confirm-ok="Eliminar" data-confirm-kind="danger">
        @csrf @method('DELETE')<button class="btn btn--ghost" type="submit" data-no-loading><x-icon name="trash-2"/>Eliminar</button></form>
    @endif
  </div>
  @endif
</div>

<section class="card">
  <x-versus :duelo="$duelo" :ganador="$duelo->resultado?->ganador"/>
  <dl class="kv" style="margin-top:1.4rem">
    <div><dt>Fecha</dt><dd>{{ $duelo->fecha->locale('es')->translatedFormat('l d \d\e F \d\e Y') }}</dd></div>
    <div><dt>Hora (Ciudad de México)</dt><dd>{{ $duelo->horaCorta() }} h</dd></div>
    <div><dt>Arena</dt><dd>{{ $duelo->arena }}</dd></div>
    <div><dt>Ronda</dt><dd>{{ $duelo->ronda }}</dd></div>
    <div><dt>Estado</dt><dd>{{ $duelo->estado->label() }}</dd></div>
  </dl>
  @if($duelo->estaAtrasado())<div class="alert alert--warning" style="margin:1rem 0 0"><x-icon name="clock"/><span>La fecha y hora programadas ya pasaron y el duelo no ha iniciado.</span></div>@endif
</section>

<section class="card result-card" style="margin-top:1.1rem">
  <div class="card-head"><h2><x-icon name="trophy"/>Resultado</h2>
    @if($duelo->resultado && $admin)<a class="btn btn--ghost btn--sm" href="{{ route('resultados.edit', $duelo->resultado) }}"><x-icon name="pencil"/>Corregir resultado</a>@endif</div>
  @if($duelo->resultado)
    @php($r = $duelo->resultado)
    <p class="winner-line"><x-icon name="crown" class="icon--lg"/>Ganador: <a href="{{ route('peleadores.show', $r->ganador) }}">{{ $r->ganador->nombre }}</a></p>
    <dl class="kv">
      <div><dt>Tipo de victoria</dt><dd>{{ $r->tipo_victoria->label() }}</dd></div>
      <div><dt>Duración</dt><dd>{{ $r->duracion_minutos }} minuto{{ $r->duracion_minutos === 1 ? '' : 's' }}</dd></div>
      <div><dt>Registrado</dt><dd>{{ $r->fecha_registro?->format('d/m/Y H:i') }}</dd></div>
      <div><dt>Estado final</dt><dd>{{ $duelo->estado->label() }}</dd></div>
    </dl>
    @if($r->observaciones)<h3 style="margin-top:1rem">Observaciones</h3><div class="quote">{{ $r->observaciones }}</div>@endif
  @elseif($duelo->estado === $E::Cancelado)
    <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/nube.webp') }}" alt="" width="120" height="120"><h3>Duelo cancelado</h3><p>Los duelos cancelados no tienen resultado.</p></div>
  @elseif($duelo->estado === $E::EnCurso)
    <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/energia.svg') }}" alt="" width="120" height="120"><h3>Combate en curso</h3><p>El resultado se registrará cuando termine el enfrentamiento.</p></div>
  @else
    <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/pergamino.svg') }}" alt="" width="120" height="120"><h3>Aún sin resultado</h3><p>El duelo está programado y todavía no inicia.</p></div>
  @endif
</section>
@endsection
