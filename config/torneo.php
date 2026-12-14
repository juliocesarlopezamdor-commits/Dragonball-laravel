<?php

return [
    // Un peleador no puede tener dos combates (no cancelados) cuyo inicio esté separado por menos de estos minutos.
    'ventana_minutos' => (int) env('DUELO_VENTANA_MINUTOS', 60),

    // Carpeta donde se guardan las imágenes subidas de los peleadores (por defecto public/uploads/peleadores).
    'ruta_imagenes' => env('TORNEO_RUTA_IMAGENES'),

    // Búsqueda automática de la imagen del peleador en https://www.dragonball-api.com/api
    'api_personajes' => [
        'activa' => (bool) env('TORNEO_API_IMAGENES', true),
        'url' => 'https://dragonball-api.com/api/characters',
        'host' => 'dragonball-api.com',
    ],
];
