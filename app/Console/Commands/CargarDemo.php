<?php

namespace App\Console\Commands;

use App\Models\Peleador;
use App\Services\PersonajesApi;
use Illuminate\Console\Command;

class CargarDemo extends Command
{
    protected $signature = 'torneo:cargar-demo';

    protected $description = 'Carga peleadores de DEMOSTRACIÓN (Goku, Vegeta, Piccolo, Gohan, Krilin, Trunks). Se puede repetir sin duplicados.';

    public const DEMO = [
        ['nombre' => 'Son Goku', 'alias' => 'Kakarotto', 'procedencia' => 'Universo 7 (Tierra)', 'raza' => 'Saiyajin', 'edad' => 37, 'categoria' => 'libre', 'experiencia' => 'maestro'],
        ['nombre' => 'Vegeta', 'alias' => 'Príncipe de los Saiyajin', 'procedencia' => 'Planeta Vegeta (Universo 7)', 'raza' => 'Saiyajin', 'edad' => 39, 'categoria' => 'libre', 'experiencia' => 'maestro'],
        ['nombre' => 'Piccolo', 'alias' => 'Rey Piccolo Jr.', 'procedencia' => 'Planeta Namekusei (Universo 7)', 'raza' => 'Namekiano', 'edad' => 45, 'categoria' => 'pesado', 'experiencia' => 'avanzado'],
        ['nombre' => 'Son Gohan', 'alias' => 'Gran Saiyaman', 'procedencia' => 'Universo 7 (Tierra)', 'raza' => 'Saiyajin híbrido', 'edad' => 24, 'categoria' => 'medio', 'experiencia' => 'avanzado'],
        ['nombre' => 'Krilin', 'alias' => 'Monje de Orin', 'procedencia' => 'Universo 7 (Tierra)', 'raza' => 'Humano', 'edad' => 38, 'categoria' => 'ligero', 'experiencia' => 'intermedio'],
        ['nombre' => 'Trunks', 'alias' => 'Espadachín del Futuro', 'procedencia' => 'Universo 7 (Tierra, línea alterna)', 'raza' => 'Saiyajin híbrido', 'edad' => 20, 'categoria' => 'medio', 'experiencia' => 'avanzado'],
    ];

    public function handle(PersonajesApi $api): int
    {
        $creados = $existian = 0;
        foreach (self::DEMO as $datos) {
            $ya = Peleador::query()->whereRaw('lower(alias) = ?', [mb_strtolower($datos['alias'])])->exists();
            if ($ya) {
                $existian++;

                continue;
            }
            Peleador::create($datos + ['estado' => 'activo']);
            $creados++;
        }
        // Imagen de cada personaje de demostración (incluida en el proyecto; no requiere red)
        foreach (Peleador::query()->whereNull('imagen')->get() as $p) {
            $api->asignar($p);
        }
        $this->info("Datos de demostración: $creados peleadores creados, $existian ya existían.");

        return self::SUCCESS;
    }
}
