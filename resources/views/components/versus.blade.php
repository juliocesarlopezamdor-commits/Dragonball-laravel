@props(['duelo', 'ganador' => null])
{{-- Muestra «Peleador 1 VS Peleador 2». --}}
<div class="versus">
  <div @class(['fighter', 'is-winner' => $ganador && $ganador->id === $duelo->peleador_1_id])>
    <x-retrato :peleador="$duelo->peleador1" class="retrato--md"/>
    <b><a href="{{ route('peleadores.show', $duelo->peleador1) }}">{{ $duelo->peleador1->nombre }}</a></b>
    <small>{{ $duelo->peleador1->alias }}</small>
    @if($ganador && $ganador->id === $duelo->peleador_1_id)<span class="winner-crown"><x-icon name="crown" class="icon--xs"/> Ganador</span>@endif
  </div>
  <span class="vs">VS</span>
  <div @class(['fighter', 'is-winner' => $ganador && $ganador->id === $duelo->peleador_2_id])>
    <x-retrato :peleador="$duelo->peleador2" class="retrato--md"/>
    <b><a href="{{ route('peleadores.show', $duelo->peleador2) }}">{{ $duelo->peleador2->nombre }}</a></b>
    <small>{{ $duelo->peleador2->alias }}</small>
    @if($ganador && $ganador->id === $duelo->peleador_2_id)<span class="winner-crown"><x-icon name="crown" class="icon--xs"/> Ganador</span>@endif
  </div>
</div>
