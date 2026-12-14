@props(['peleador', 'class' => ''])
@php
  $ruta = $peleador->imagen_url ?? null;
  $nombre = $peleador->nombre;
@endphp
@if($ruta)
  @php
    $arte = (bool) $peleador->imagen_es_arte;
    $fondo = $arte ? \App\Support\Retrato::perfil($peleador)['fondo'] : null;
  @endphp
  <span {{ $attributes->class(['retrato', 'retrato--foto', 'retrato--arte' => $arte, $class]) }} @if($arte) style="--c1: {{ $fondo[0] }}; --c2: {{ $fondo[1] }}" @endif><img src="{{ $ruta }}" alt="Retrato de {{ $nombre }}" loading="lazy"></span>
@else
@php
  $r = \App\Support\Retrato::perfil($peleador);
  [$c1, $c2] = $r['fondo'];
  $piel = $r['piel']; $pelo = $r['pelo'] ?? '#1b1b1b'; [$ropa, $detalle] = $r['ropa']; $x = $r['extra'];
  $ink = '#17120d';
@endphp
<span {{ $attributes->class(['retrato', $class]) }}>
<svg viewBox="0 0 200 220" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustración de {{ $nombre }}" stroke="{{ $ink }}" stroke-width="3.5" stroke-linejoin="round" stroke-linecap="round">
  <rect width="200" height="220" fill="{{ $c1 }}" stroke="none"/>
  @for($i = 0; $i < 14; $i++)
    @php
      $a1 = deg2rad($i * 360 / 14); $a2 = deg2rad(($i + .5) * 360 / 14);
    @endphp
    <polygon stroke="none" fill="{{ $c2 }}" points="100,120 {{ round(100 + cos($a1) * 260, 1) }},{{ round(120 + sin($a1) * 260, 1) }} {{ round(100 + cos($a2) * 260, 1) }},{{ round(120 + sin($a2) * 260, 1) }}"/>
  @endfor

  @if(in_array('espada', $x))<g><line x1="152" y1="150" x2="182" y2="52" stroke-width="9"/><line x1="152" y1="150" x2="182" y2="52" stroke="#8a4b1f" stroke-width="4"/><path d="M168 96 l18 6" stroke="{{ $detalle }}" stroke-width="7"/></g>@endif

  {{-- Ropa --}}
  @if($r['traje'] === 'namek')
    <path d="M14,220 Q16,168 66,152 L134,152 Q184,168 186,220 Z" fill="{{ $ropa }}"/>
    <path d="M4,182 Q8,150 62,146 L138,146 Q192,150 196,182 L196,200 L4,200 Z" fill="{{ $detalle }}"/>
  @elseif($r['traje'] === 'armadura')
    <path d="M14,220 Q16,166 66,152 L134,152 Q184,166 186,220 Z" fill="{{ $ropa }}"/>
    <path d="M62,220 L68,166 L132,166 L138,220 Z" fill="{{ $detalle }}"/>
    <path d="M18,190 Q14,160 54,154 L66,176 L52,198 Z M182,190 Q186,160 146,154 L134,176 L148,198 Z" fill="{{ $detalle }}"/>
    <path d="M70,172 H130" stroke="#ffc61a" stroke-width="5"/>
  @elseif($r['traje'] === 'chaqueta')
    <path d="M14,220 Q16,166 66,152 L134,152 Q184,166 186,220 Z" fill="{{ $ropa }}"/>
    <path d="M84,152 L100,196 L116,152 L128,152 L100,214 L72,152 Z" fill="{{ $detalle }}"/>
    <path d="M100,196 V220" />
  @else
    <path d="M14,220 Q16,166 66,152 L134,152 Q184,166 186,220 Z" fill="{{ $ropa }}"/>
    <polygon points="82,152 118,152 100,192" fill="{{ $detalle }}"/>
    <path d="M100,192 V220"/>
  @endif

  <rect x="85" y="132" width="30" height="26" fill="{{ $piel }}"/>
  <path d="M85,150 Q100,164 115,150" fill="none"/>

  {{-- Cabello trasero, orejas, cabeza --}}
  <g fill="{{ $pelo }}">{!! $r['cabello_atras'] !!}</g>
  @if(in_array('orejas', $x))
    <path d="M60,104 L34,86 L56,120 Z M140,104 L166,86 L144,120 Z" fill="{{ $piel }}"/>
  @else
    <ellipse cx="59" cy="104" rx="8" ry="12" fill="{{ $piel }}"/><ellipse cx="141" cy="104" rx="8" ry="12" fill="{{ $piel }}"/>
  @endif
  <ellipse cx="100" cy="100" rx="41" ry="47" fill="{{ $piel }}"/>

  {{-- Rostro --}}
  <path d="M71,98 Q82,90 95,97 Q84,105 71,98 Z M129,98 Q118,90 105,97 Q116,105 129,98 Z" fill="#fff" stroke-width="3"/>
  <circle cx="83" cy="98" r="4.2" fill="{{ $ink }}"/><circle cx="117" cy="98" r="4.2" fill="{{ $ink }}"/>
  <path d="M68,86 L95,93 M132,86 L105,93" stroke-width="5.5"/>
  <path d="M99,106 L96,115 L102,115" fill="none" stroke-width="2.5"/>
  <path d="M89,126 Q100,132 111,126" fill="none" stroke-width="3"/>
  @if(in_array('lentes', $x))<g fill="none" stroke-width="3"><circle cx="83" cy="98" r="12"/><circle cx="117" cy="98" r="12"/><path d="M95,98 H105"/></g>@endif
  @if(in_array('cicatriz', $x))<path d="M122,80 L112,108" stroke="#b03030" stroke-width="3"/>@endif
  @if(in_array('ceno', $x))<path d="M82,78 Q100,86 118,78" fill="none" stroke-width="3" opacity=".6"/>@endif
  @if(in_array('puntos', $x))<g fill="{{ $ink }}" stroke="none"><circle cx="92" cy="66" r="3"/><circle cx="100" cy="62" r="3"/><circle cx="108" cy="66" r="3"/><circle cx="92" cy="74" r="3"/><circle cx="100" cy="70" r="3"/><circle cx="108" cy="74" r="3"/></g>@endif

  {{-- Cabello frontal y accesorios --}}
  <g fill="{{ $pelo }}">{!! $r['cabello_frente'] !!}</g>
  @if(in_array('antenas', $x))<g fill="none" stroke-width="4.5"><path d="M88,58 Q78,38 90,24"/><path d="M112,58 Q122,38 110,24"/></g>@endif
  @if(in_array('turbante', $x))<path d="M58,72 Q100,24 142,72 L142,82 Q100,44 58,84 Z" fill="#f4f1e6"/>@endif
</svg>
</span>
@endif
