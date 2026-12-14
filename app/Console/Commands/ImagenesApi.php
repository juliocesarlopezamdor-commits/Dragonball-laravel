<?php

namespace App\Console\Commands;

use App\Models\Peleador;
use App\Services\PersonajesApi;
use Illuminate\Console\Command;

class ImagenesApi extends Command
{
    protected $signature = 'torneo:imagenes-api {--forzar : Reemplaza también las imágenes ya asignadas}';

    protected $description = 'Busca en la API de Dragon Ball la imagen de cada peleador registrado que no tenga una (por nombre, alias, raza y procedencia).';

    public function handle(PersonajesApi $api): int
    {
        if (! $api->activa()) {
            $this->warn('La búsqueda de imágenes está desactivada (TORNEO_API_IMAGENES=false).');
        }
        $consulta = Peleador::query()->orderBy('nombre');
        if (! $this->option('forzar')) {
            $consulta->whereNull('imagen');
        }
        $ok = $sin = 0;
        foreach ($consulta->get() as $p) {
            $personaje = $api->asignar($p);
            if ($personaje) {
                $ok++;
                $this->line("  ✔ {$p->nombre} → {$personaje}");
            } else {
                $sin++;
                $this->line("  · {$p->nombre}: sin coincidencia (conserva su retrato ilustrado)");
            }
        }
        $this->info("Imágenes asignadas: $ok · sin coincidencia: $sin");

        return self::SUCCESS;
    }
}
