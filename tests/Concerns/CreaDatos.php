<?php

namespace Tests\Concerns;

use App\Models\Duelo;
use App\Models\Peleador;
use App\Models\Resultado;
use App\Models\User;

trait CreaDatos
{
    protected const PASS = 'Torneo#Segura2026';

    private static int $contador = 0;

    protected function usuario(string $email = 'usuario@example.com', string $nombre = 'Usuario Normal', bool $admin = false): User
    {
        $u = new User(['nombre' => $nombre, 'email' => $email, 'password' => self::PASS]);
        $u->forceFill(['is_admin' => $admin])->save();

        return $u;
    }

    protected function admin(): User
    {
        return $this->usuario('admin@example.com', 'Admin', true);
    }

    protected function peleador(?string $nombre = null, array $extra = []): Peleador
    {
        $n = ++self::$contador;

        return Peleador::create($extra + [
            'nombre' => $nombre ?? "Peleador $n", 'alias' => 'Alias '.($nombre ?? $n).' '.$n, 'procedencia' => 'Universo 7',
            'raza' => 'Saiyajin', 'edad' => 30, 'categoria' => 'libre', 'experiencia' => 'avanzado', 'estado' => 'activo',
        ]);
    }

    protected function duelo(?Peleador $p1 = null, ?Peleador $p2 = null, string $estado = 'programado', int $dias = 1, ?string $hora = null, array $extra = []): Duelo
    {
        $p1 ??= $this->peleador();
        $p2 ??= $this->peleador();
        $dt = now()->addDays($dias);

        return Duelo::create($extra + [
            'peleador_1_id' => $p1->id, 'peleador_2_id' => $p2->id, 'fecha' => $dt->toDateString(), 'hora' => $hora ?? $dt->format('H:i'),
            'arena' => 'Arena Principal', 'ronda' => 'Cuartos de final', 'estado' => $estado,
        ]);
    }

    protected function resultado(?Duelo $duelo = null, ?Peleador $ganador = null, array $extra = []): Resultado
    {
        $duelo ??= $this->duelo(estado: 'en_curso');

        return Resultado::registrar($extra + [
            'duelo_id' => $duelo->id, 'ganador_id' => ($ganador ?? $duelo->peleador1)->id,
            'tipo_victoria' => 'nocaut', 'duracion_minutos' => 12, 'observaciones' => 'Combate intenso',
        ]);
    }
}
