@extends('layouts.app')
@section('title', $titulo)
@section('content')
<div class="breadcrumb"><a href="{{ route('peleadores.index') }}">Peleadores</a> / {{ $titulo }}</div>
<div class="page-head"><div><span class="eyebrow"><x-icon name="users" class="icon--xs"/> Peleadores</span><h1>{{ $titulo }}</h1><p>Los campos marcados con <span class="req" style="color:var(--orange)">*</span> son obligatorios.</p></div></div>
<form method="POST" action="{{ $peleador->exists ? route('peleadores.update', $peleador) : route('peleadores.store') }}" class="card form-card" data-validate enctype="multipart/form-data">
  @csrf
  @if($peleador->exists) @method('PUT') @endif
  <x-errores-form/>
  <div class="form-grid">
    <div><x-campo name="nombre" label="Nombre del peleador" :value="$peleador->nombre" required maxlength="100" placeholder="Ej. Son Goku"/></div>
    <div><x-campo name="alias" label="Alias o nombre de combate" :value="$peleador->alias" required maxlength="100" placeholder="Ej. Kakarotto"/></div>
    <div><x-campo name="procedencia" label="Universo o planeta de procedencia" :value="$peleador->procedencia" required maxlength="100" placeholder="Ej. Planeta Vegeta / Universo 7"/></div>
    <div><x-campo name="raza" label="Raza o especie" :value="$peleador->raza" required maxlength="80" list="razas-sugeridas" placeholder="Ej. Saiyajin"/></div>
    <div><x-campo name="edad" label="Edad" type="number" :value="$peleador->edad" required min="1" max="100000" step="1" inputmode="numeric"/></div>
    <div><x-campo name="categoria" label="Categoría de combate" :value="$peleador->categoria?->value" :options="\App\Enums\Categoria::opciones()" vacio="Selecciona una opción" required/></div>
    <div><x-campo name="experiencia" label="Nivel de experiencia" :value="$peleador->experiencia?->value" :options="\App\Enums\Experiencia::opciones()" vacio="Selecciona una opción" required/></div>
    <div><x-campo name="estado" label="Estado de participación" :value="$peleador->estado?->value" :options="\App\Enums\EstadoPeleador::opciones()" required/></div>
  </div>
  <div class="imagen-campo">
    <div class="imagen-campo__vista" id="imagen-vista"><x-retrato :peleador="$peleador" class="retrato--lg"/></div>
    <div @class(['field', 'has-error' => $errors->has('imagen')])>
      <label for="id_imagen">Ilustración o fotografía del peleador <span class="muted">(opcional)</span></label>
      <input class="input input--file" type="file" name="imagen" id="id_imagen" accept="image/png,image/jpeg,image/webp" data-imagen @if($errors->has('imagen')) aria-invalid="true" @endif>
      <span class="help">JPG, PNG o WebP · máximo 2 MB · mínimo 100×100 px. Si no subes nada, el sistema buscará al personaje en la API de Dragon Ball según su nombre, alias, raza y procedencia; si no lo encuentra, mostrará un retrato ilustrado.</span>
      <span class="help" data-imagen-aviso role="status"></span>
      @if($peleador->imagen)
        <label class="check-inline" for="id_quitar_imagen"><input type="checkbox" class="checkbox" name="quitar_imagen" id="id_quitar_imagen" value="1" @checked(old('quitar_imagen'))> Quitar la imagen actual y volver al retrato ilustrado</label>
      @endif
      @if($errors->has('imagen'))<ul class="error-text" role="alert">@foreach($errors->get('imagen') as $e)<li><x-icon name="circle-alert" class="icon--xs"/> {{ $e }}</li>@endforeach</ul>@endif
    </div>
  </div>
  <datalist id="razas-sugeridas">@foreach($razas as $r)<option value="{{ $r }}">@endforeach</datalist>
  <div class="form-actions">
    <button type="submit" class="btn btn--primary"><x-icon name="check"/>{{ $boton }}</button>
    <a class="btn btn--ghost" href="{{ $peleador->exists ? route('peleadores.show', $peleador) : route('peleadores.index') }}">Cancelar</a>
  </div>
</form>
@endsection
