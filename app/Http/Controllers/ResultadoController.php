<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDuelo;
use App\Enums\TipoVictoria;
use App\Http\Requests\ResultadoRequest;
use App\Models\Duelo;
use App\Models\Peleador;
use App\Models\Resultado;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ResultadoController extends Controller
{
    public function index(Request $request)
    {
        $query = Resultado::query()->with(['duelo.peleador1', 'duelo.peleador2', 'ganador'])
            ->join('duelos', 'duelos.id', '=', 'resultados.duelo_id')->select('resultados.*');
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->whereHas('duelo.peleador1', fn ($p) => $p->where('nombre', 'like', "%$q%")->orWhere('alias', 'like', "%$q%"))
                ->orWhereHas('duelo.peleador2', fn ($p) => $p->where('nombre', 'like', "%$q%")->orWhere('alias', 'like', "%$q%"))
                ->orWhere('duelos.arena', 'like', "%$q%")->orWhere('resultados.observaciones', 'like', "%$q%"));
        }
        if (TipoVictoria::tryFrom((string) $request->query('tipo'))) {
            $query->where('resultados.tipo_victoria', $request->query('tipo'));
        }
        if ($request->filled('ronda')) {
            $query->where('duelos.ronda', $request->query('ronda'));
        }
        if ($request->filled('arena')) {
            $query->where('duelos.arena', $request->query('arena'));
        }
        if (ctype_digit((string) $request->query('ganador'))) {
            $query->where('resultados.ganador_id', (int) $request->query('ganador'));
        }
        $query->orderByDesc('duelos.fecha')->orderByDesc('duelos.hora')->orderByDesc('resultados.id');

        $conResultado = Duelo::query()->whereHas('resultado');

        return view('resultados.index', [
            'resultados' => $query->paginate(8)->withQueryString(),
            'rondas' => (clone $conResultado)->orderBy('ronda')->distinct()->pluck('ronda'),
            'arenas' => (clone $conResultado)->orderBy('arena')->distinct()->pluck('arena'),
            'ganadores' => Peleador::query()->whereHas('resultadosGanados')->orderBy('nombre')->get(),
            'hayFiltros' => collect(['q', 'tipo', 'ronda', 'arena', 'ganador'])->contains(fn ($k) => $request->filled($k)),
        ]);
    }

    /** Duelos elegibles: en curso y sin resultado (más el seleccionado, para poder explicar por qué no es válido). */
    private function elegibles(?int $seleccionado): \Illuminate\Support\Collection
    {
        $duelos = Duelo::query()->with(['peleador1', 'peleador2'])
            ->where('estado', EstadoDuelo::EnCurso->value)->whereDoesntHave('resultado')
            ->orderBy('fecha')->orderBy('hora')->get();
        if ($seleccionado && ! $duelos->contains('id', $seleccionado)) {
            $extra = Duelo::with(['peleador1', 'peleador2'])->find($seleccionado);
            if ($extra) {
                $duelos->push($extra);
            }
        }

        return $duelos;
    }

    public function create(Request $request)
    {
        $inicial = ctype_digit((string) $request->query('duelo')) ? (int) $request->query('duelo') : null;
        $duelo = $inicial ? Duelo::with(['peleador1', 'peleador2'])->find($inicial) : null;
        if ($duelo && $duelo->estado !== EstadoDuelo::EnCurso) {
            $request->session()->now('warning', "El duelo {$duelo} está «".mb_strtolower($duelo->estado->label()).'» y no admite registrar resultado.');
        }
        $elegibles = $this->elegibles($inicial);
        if (! $inicial && $elegibles->count() === 1) {
            $inicial = $elegibles->first()->id; // un único duelo en curso: se preselecciona
        }

        return $this->vista($elegibles, null, $inicial);
    }

    private function vista($elegibles, ?Resultado $resultado, ?int $inicial = null)
    {
        $duelo = $resultado?->duelo;
        $fuente = $resultado ? collect([$duelo->loadMissing(['peleador1', 'peleador2'])]) : $elegibles;

        return view('resultados.form', [
            'resultado' => $resultado, 'editando' => (bool) $resultado, 'duelo' => $duelo,
            'elegibles' => $elegibles, 'inicial' => $inicial,
            'peleadores' => Peleador::query()->orderBy('nombre')->get(),
            'duelosJson' => $fuente->mapWithKeys(fn ($d) => [(string) $d->id => [
                ['id' => $d->peleador_1_id, 'nombre' => $d->peleador1->nombre],
                ['id' => $d->peleador_2_id, 'nombre' => $d->peleador2->nombre],
            ]]),
            'titulo' => $resultado ? 'Corregir resultado' : 'Registrar resultado',
            'boton' => $resultado ? 'Guardar corrección' : 'Guardar resultado',
        ]);
    }

    public function store(ResultadoRequest $request)
    {
        try {
            $resultado = Resultado::registrar($request->validated(), $request->user());
        } catch (QueryException $e) {
            Log::error('Error de base de datos al registrar un resultado', ['error' => $e->getMessage()]);
            throw ValidationException::withMessages(['duelo_id' => 'No se pudo guardar el resultado por un error de la base de datos. No se realizó ningún cambio.']);
        }
        $resultado->load('ganador', 'duelo');

        return redirect()->route('duelos.show', $resultado->duelo)
            ->with('success', "Resultado registrado: {$resultado->ganador->nombre} ganó. El duelo quedó «Finalizado».");
    }

    public function edit(Resultado $resultado)
    {
        return $this->vista(collect(), $resultado->load(['duelo.peleador1', 'duelo.peleador2', 'ganador']));
    }

    public function update(ResultadoRequest $request, Resultado $resultado)
    {
        try {
            $resultado->corregir($request->validated());
        } catch (QueryException $e) {
            Log::error('Error de base de datos al corregir un resultado', ['id' => $resultado->id, 'error' => $e->getMessage()]);
            throw ValidationException::withMessages(['ganador_id' => 'No se pudo guardar la corrección por un error de la base de datos.']);
        }
        $resultado->load('ganador', 'duelo');

        return redirect()->route('duelos.show', $resultado->duelo)
            ->with('success', "El resultado fue corregido: {$resultado->ganador->nombre} figura como ganador.");
    }
}
