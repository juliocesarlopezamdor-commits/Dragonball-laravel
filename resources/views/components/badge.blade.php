@props(['valor', 'etiqueta'])
@php
  $clases = ['programado' => 'badge--blue', 'en_curso' => 'badge--orange', 'finalizado' => 'badge--green', 'cancelado' => 'badge--red', 'activo' => 'badge--green', 'inactivo' => 'badge--gray'];
  $iconos = ['programado' => 'calendar-clock', 'en_curso' => 'flame', 'finalizado' => 'circle-check', 'cancelado' => 'circle-x', 'activo' => 'zap', 'inactivo' => 'moon'];
@endphp
<span class="badge {{ $clases[$valor] ?? 'badge--gray' }}"><x-icon :name="$iconos[$valor] ?? 'circle'" class="icon--xs"/><span>{{ $etiqueta }}</span></span>
