@extends('layouts.app')
@section('title', 'Peleadores')
@section('content')
@php($admin = auth()->user()->esAdministrador())
<div class="page-head">
  <div><span class="eyebrow"><x-icon name="users" class="icon--xs"/> Participantes</span><h1>Peleadores</h1><p>{{ $total }} peleador{{ $total === 1 ? '' : 'es' }}@if($hayFiltros) con los filtros aplicados @endif.</p></div>
  @if($admin)<div class="actions"><a class="btn btn--primary" href="{{ route('peleadores.create') }}"><x-icon name="user-plus"/>Nuevo peleador</a></div>@endif
</div>

<form method="GET" class="card filters" role="search" aria-label="Buscar y filtrar peleadores">
  <div class="field field--search"><label for="f-q">Buscar por nombre o alias</label>
    <div class="search-wrap"><x-icon name="search"/><input class="input" id="f-q" type="search" name="q" value="{{ request('q') }}" placeholder="Ej. Goku, Kakarotto…" maxlength="100"></div></div>
  <div class="field"><label for="f-raza">Raza</label>
    <select class="select" id="f-raza" name="raza"><option value="">Todas</option>@foreach($razas as $r)<option value="{{ $r }}" @selected(request('raza') === $r)>{{ $r }}</option>@endforeach</select></div>
  <div class="field"><label for="f-cat">Categoría</label>
    <select class="select" id="f-cat" name="categoria"><option value="">Todas</option>@foreach(\App\Enums\Categoria::opciones() as $v => $l)<option value="{{ $v }}" @selected(request('categoria') === $v)>{{ $l }}</option>@endforeach</select></div>
  <div class="field"><label for="f-exp">Experiencia</label>
    <select class="select" id="f-exp" name="experiencia"><option value="">Todas</option>@foreach(\App\Enums\Experiencia::opciones() as $v => $l)<option value="{{ $v }}" @selected(request('experiencia') === $v)>{{ $l }}</option>@endforeach</select></div>
  <div class="field"><label for="f-est">Estado</label>
    <select class="select" id="f-est" name="estado"><option value="">Todos</option>@foreach(\App\Enums\EstadoPeleador::opciones() as $v => $l)<option value="{{ $v }}" @selected(request('estado') === $v)>{{ $l }}</option>@endforeach</select></div>
  <div class="field"><label for="f-ord">Ordenar por</label>
    <select class="select" id="f-ord" name="orden">@foreach($ordenes as $v => $l)<option value="{{ $v }}" @selected(request('orden', 'nombre') === $v)>{{ $l }}</option>@endforeach</select></div>
  <div class="filter-actions"><button type="submit" class="btn btn--primary" data-no-loading><x-icon name="search"/>Filtrar</button>@if($hayFiltros || request('orden'))<a class="btn btn--ghost" href="{{ route('peleadores.index') }}">Limpiar</a>@endif</div>
</form>

<div class="card card--flush">
  @if($peleadores->count())
  <div class="table-wrap">
    <table class="table table--stack">
      <thead><tr><th>Peleador</th><th>Procedencia</th><th>Raza</th><th>Edad</th><th>Categoría</th><th>Experiencia</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
      <tbody>
      @foreach($peleadores as $p)
        <tr>
          <td class="cell-name name"><div class="who-cell"><x-retrato :peleador="$p" class="retrato--xs"/><div><a href="{{ route('peleadores.show', $p) }}">{{ $p->nombre }}</a><small>«{{ $p->alias }}»</small></div></div></td>
          <td data-label="Procedencia">{{ $p->procedencia }}</td>
          <td data-label="Raza">{{ $p->raza }}</td>
          <td data-label="Edad" class="mono">{{ $p->edad }}</td>
          <td data-label="Categoría">{{ $p->categoria->label() }}</td>
          <td data-label="Experiencia">{{ $p->experiencia->label() }}</td>
          <td data-label="Estado"><x-badge :valor="$p->estado->value" :etiqueta="$p->estado->label()"/></td>
          <td class="actions-cell">
            <a class="btn btn--ghost btn--sm" href="{{ route('peleadores.show', $p) }}"><x-icon name="eye"/>Ver</a>
            @if($admin)
              <a class="btn btn--ghost btn--sm" href="{{ route('peleadores.edit', $p) }}"><x-icon name="pencil"/>Editar</a>
              @if($p->esActivo())
              <form method="POST" action="{{ route('peleadores.baja', $p) }}" class="inline-form" data-confirm="«{{ $p->nombre }}» pasará a estado inactivo, pero su registro y su historial se conservarán." data-confirm-title="¿Dar de baja a este peleador?" data-confirm-ok="Dar de baja">
                @csrf<input type="hidden" name="next" value="{{ request()->getRequestUri() }}">
                <button class="btn btn--danger btn--sm" type="submit" data-no-loading><x-icon name="ban"/>Baja</button></form>
              @else
              <form method="POST" action="{{ route('peleadores.reactivar', $p) }}" class="inline-form">
                @csrf<input type="hidden" name="next" value="{{ request()->getRequestUri() }}">
                <button class="btn btn--success btn--sm" type="submit" data-no-loading><x-icon name="rotate-ccw"/>Reactivar</button></form>
              @endif
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @else
    <div class="empty"><img class="empty-art" src="{{ asset('img/ilustraciones/radar.svg') }}" alt="" width="120" height="120"><h3>{{ $hayFiltros ? 'Ningún peleador coincide con tu búsqueda' : 'Todavía no hay peleadores registrados' }}</h3>
      <p>@if($hayFiltros)Prueba con otros filtros o <a href="{{ route('peleadores.index') }}">limpia la búsqueda</a>.@elseif($admin)Registra al primero con el botón «Nuevo peleador».@else Un administrador debe registrar a los participantes.@endif</p></div>
  @endif
</div>
{{ $peleadores->links() }}
@endsection
