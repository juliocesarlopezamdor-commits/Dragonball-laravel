<div class="toasts" role="region" aria-label="Notificaciones" aria-live="polite">
  @foreach(['success' => 'circle-check', 'error' => 'circle-alert', 'warning' => 'triangle-alert', 'info' => 'info'] as $tipo => $icono)
    @foreach((array) session($tipo) as $mensaje)
      <div class="toast toast--{{ $tipo }}" role="{{ $tipo === 'error' ? 'alert' : 'status' }}">
        <x-icon :name="$icono" class="icon--lg"/>
        <p>{{ $mensaje }}</p>
        <button type="button" aria-label="Cerrar notificación"><x-icon name="x"/></button>
      </div>
    @endforeach
  @endforeach
</div>
