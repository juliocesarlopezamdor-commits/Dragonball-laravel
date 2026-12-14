<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDuelo;
use App\Enums\EstadoPeleador;
use App\Models\Duelo;
use App\Models\Peleador;
use App\Models\Resultado;

class InicioController extends Controller
{
    /** Todas las cifras se consultan en SQLite mediante Eloquent (sin caché ni valores fijos). */
    public static function estadisticas(): array
    {
        $porEstado = Duelo::query()->selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado');

        return [
            'total_peleadores' => Peleador::count(),
            'peleadores_activos' => Peleador::where('estado', EstadoPeleador::Activo->value)->count(),
            'duelos_programados' => (int) ($porEstado[EstadoDuelo::Programado->value] ?? 0),
            'duelos_en_curso' => (int) ($porEstado[EstadoDuelo::EnCurso->value] ?? 0),
            'duelos_finalizados' => (int) ($porEstado[EstadoDuelo::Finalizado->value] ?? 0),
            'duelos_cancelados' => (int) ($porEstado[EstadoDuelo::Cancelado->value] ?? 0),
            'total_duelos' => (int) $porEstado->sum(),
            'total_resultados' => Resultado::count(),
        ];
    }

    public function home()
    {
        return view('home', ['stats' => self::estadisticas()]);
    }

    public function dashboard()
    {
        $stats = self::estadisticas();
        $total = $stats['total_duelos'] ?: 1;
        $distribucion = collect([
            ['Programados', 'programado', $stats['duelos_programados']],
            ['En curso', 'en_curso', $stats['duelos_en_curso']],
            ['Finalizados', 'finalizado', $stats['duelos_finalizados']],
            ['Cancelados', 'cancelado', $stats['duelos_cancelados']],
        ])->map(fn ($f) => [...$f, round($f[2] * 100 / $total)]);

        return view('dashboard', [
            'stats' => $stats,
            'distribucion' => $distribucion,
            'proximos' => Duelo::proximos()->with(['peleador1', 'peleador2'])->limit(5)->get(),
            'enCurso' => Duelo::where('estado', EstadoDuelo::EnCurso->value)->with(['peleador1', 'peleador2'])->limit(5)->get(),
            'ultimosResultados' => Resultado::with(['duelo.peleador1', 'duelo.peleador2', 'ganador'])
                ->orderByDesc('fecha_registro')->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
