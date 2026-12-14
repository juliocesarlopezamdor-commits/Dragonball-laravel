<?php

namespace Database\Seeders;

use App\Models\Duelo;
use App\Models\Peleador;
use App\Models\Resultado;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/** Datos de DEMOSTRACIÓN completos (usuarios, duelos y resultados) para capturas y presentaciones. */
class DemoCompletoSeeder extends Seeder
{
    public const ADMIN = ['admin@demo.test', 'Torneo#Demo2026'];

    public const USUARIO = ['usuario@demo.test', 'Torneo#Demo2026'];

    public function run(): void
    {
        Artisan::call('torneo:cargar-demo');
        foreach ([[self::ADMIN, 'Administrador Demo', true], [self::USUARIO, 'Usuario Demo', false]] as [[$mail, $pass], $nombre, $admin]) {
            $u = new User(['nombre' => $nombre, 'email' => $mail, 'password' => $pass]);
            $u->forceFill(['is_admin' => $admin])->save();
        }
        $P = Peleador::all()->keyBy(fn ($p) => last(explode(' ', $p->nombre)));
        $duelo = function (string $a, string $b, int $dias, string $hora, string $arena, string $ronda, string $estado) use ($P) {
            return Duelo::create([
                'peleador_1_id' => $P[$a]->id, 'peleador_2_id' => $P[$b]->id,
                'fecha' => now()->addDays($dias)->toDateString(), 'hora' => $hora,
                'arena' => $arena, 'ronda' => $ronda, 'estado' => $estado,
            ]);
        };
        $r1 = $duelo('Goku', 'Vegeta', -6, '18:00', 'Arena del Torneo del Poder', 'Final', 'en_curso');
        Resultado::registrar(['duelo_id' => $r1->id, 'ganador_id' => $P['Goku']->id, 'tipo_victoria' => 'nocaut', 'duracion_minutos' => 25,
            'observaciones' => 'Combate parejo hasta el último minuto; Goku conectó un Kamehameha decisivo.']);
        $r2 = $duelo('Piccolo', 'Gohan', -3, '16:30', 'Coliseo del Kamisama', 'Semifinal', 'en_curso');
        Resultado::registrar(['duelo_id' => $r2->id, 'ganador_id' => $P['Piccolo']->id, 'tipo_victoria' => 'decision', 'duracion_minutos' => 18,
            'observaciones' => 'Los jueces coincidieron por la técnica superior de Piccolo.']);
        $duelo('Krilin', 'Trunks', 2, '12:00', 'Arena del Torneo del Poder', 'Cuartos de final', 'programado');
        $duelo('Goku', 'Piccolo', 4, '19:00', 'Coliseo del Kamisama', 'Final', 'programado');
        $duelo('Vegeta', 'Gohan', 0, '23:00', 'Arena Capital del Oeste', 'Cuartos de final', 'en_curso');
        $duelo('Trunks', 'Krilin', 6, '10:00', 'Arena Capital del Oeste', 'Repechaje', 'cancelado');
    }
}
