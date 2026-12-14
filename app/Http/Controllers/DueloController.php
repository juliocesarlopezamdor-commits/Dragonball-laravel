<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDuelo;
use App\Exceptions\ReglaDeNegocioException;
use App\Http\Requests\DueloRequest;
use App\Models\Duelo;
use App\Models\Peleador;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DueloController extends Controller
{
    public function index(Request $request)
    {
        $query = Duelo::query()->with(['peleador1', 'peleador2', 'resultado.ganador']);
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(fn ($w) => $w
                ->whereHas('peleador1', fn ($p) => $p->where('nombre', 'like', "%$q%")->orWhere('alias', 'like', "%$q%"))
                ->orWhereHas('peleador2', fn ($p) => $p->where('nombre', 'like', "%$q%")->orWhere('alias', 'like', "%$q%"))
                ->orWhere('arena', 'like', "%$q%")->orWhere('ronda', 'like', "%$q%"));
        }
        if (EstadoDuelo::tryFrom((string) $request->query('estado'))) {
            $query->where('estado', $request->query('estado'));
        }
        if ($request->filled('fecha')) {
            try {
                $query->whereDate('fecha', Carbon::createFromFormat('Y-m-d', (string) $request->query('fecha'))->toDateString());
            } catch (\Throwable) {
                $request->session()->now('warning', 'La fecha del filtro no es válida y fue ignorada.');
            }
        }
        if ($request->filled('arena')) {
            $query->where('arena', $request->query('arena'));
        }
        if ($request->filled('ronda')) {
            $query->where('ronda', $request->query('ronda'));
        }
        $recientes = $request->query('orden') === 'recientes';
        $query->orderBy('fecha', $recientes ? 'desc' : 'asc')->orderBy('hora', $recientes ? 'desc' : 'asc')->orderBy('id', $recientes ? 'desc' : 'asc');

        $conteos = Duelo::query()->selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado');
        $pestanas = collect([['', 'Todos', (int) $conteos->sum()]])
            ->concat(collect(EstadoDuelo::cases())->map(fn ($e) => [$e->value, $e->label(), (int) ($conteos[$e->value] ?? 0)]));

        return view('duelos.index', [
            'duelos' => $query->paginate(10)->withQueryString(),
            'pestanas' => $pestanas,
            'arenas' => Duelo::query()->orderBy('arena')->distinct()->pluck('arena'),
            'rondas' => Duelo::query()->orderBy('ronda')->distinct()->pluck('ronda'),
            'hayFiltros' => collect(['q', 'estado', 'fecha', 'arena', 'ronda'])->contains(fn ($k) => $request->filled($k)),
        ]);
    }

    public function show(Duelo $duelo)
    {
        $duelo->load(['peleador1', 'peleador2', 'resultado.ganador']);

        return view('duelos.show', ['duelo' => $duelo]);
    }

    private function peleadoresParaSelect(?Duelo $duelo = null)
    {
        return Peleador::query()
            ->where(fn ($q) => $q->where('estado', 'activo')
                ->when($duelo, fn ($w) => $w->orWhereIn('id', [$duelo->peleador_1_id, $duelo->peleador_2_id])))
            ->orderBy('nombre')->get();
    }

    public function create()
    {
        return view('duelos.form', [
            'duelo' => new Duelo(['estado' => EstadoDuelo::Programado]),
            'peleadores' => $this->peleadoresParaSelect(),
            'titulo' => 'Programar duelo', 'boton' => 'Programar duelo', 'editando' => false,
        ]);
    }

    public function store(DueloRequest $request)
    {
        $d = $request->validated();
        $duelo = new Duelo($d);
        $duelo->creado_por_id = $request->user()->id;
        $duelo->save();
        $duelo->load(['peleador1', 'peleador2']);

        return redirect()->route('duelos.show', $duelo)
            ->with('success', "El duelo {$duelo} quedó registrado como «{$duelo->estado->label()}».");
    }

    public function edit(Duelo $duelo)
    {
        if ($duelo->estado !== EstadoDuelo::Programado) {
            return redirect()->route('duelos.show', $duelo)->with('error', 'Solo se pueden editar duelos en estado «Programado».');
        }
        $duelo->load(['peleador1', 'peleador2']);

        return view('duelos.form', [
            'duelo' => $duelo, 'peleadores' => $this->peleadoresParaSelect($duelo),
            'titulo' => "Editar duelo: {$duelo}", 'boton' => 'Guardar cambios', 'editando' => true,
        ]);
    }

    public function update(DueloRequest $request, Duelo $duelo)
    {
        if ($duelo->estado !== EstadoDuelo::Programado) {
            return redirect()->route('duelos.show', $duelo)->with('error', 'Solo se pueden editar duelos en estado «Programado».');
        }
        $duelo->update($request->validated()); // el estado nunca se modifica desde este formulario
        $duelo->load(['peleador1', 'peleador2']);

        return redirect()->route('duelos.show', $duelo)->with('success', "El duelo {$duelo} se actualizó correctamente.");
    }

    private function transicion(Request $request, Duelo $duelo, EstadoDuelo $nuevo, string $ok)
    {
        $duelo->load(['peleador1', 'peleador2']);
        try {
            $duelo->cambiarEstado($nuevo);
            $request->session()->flash('success', str_replace('{duelo}', (string) $duelo, $ok));
        } catch (ReglaDeNegocioException $e) {
            $request->session()->flash('error', $e->getMessage());
        } catch (QueryException $e) {
            Log::error('Error de base de datos al cambiar el estado de un duelo', ['id' => $duelo->id, 'error' => $e->getMessage()]);
            $request->session()->flash('error', 'No se pudo cambiar el estado por un error de la base de datos.');
        }
        $destino = (string) $request->input('next', '');
        if (str_starts_with($destino, '/') && ! str_starts_with($destino, '//')) {
            return redirect($destino);
        }

        return redirect()->route('duelos.show', $duelo);
    }

    public function iniciar(Request $request, Duelo $duelo)
    {
        return $this->transicion($request, $duelo, EstadoDuelo::EnCurso, 'El duelo {duelo} está ahora «En curso».');
    }

    public function cancelar(Request $request, Duelo $duelo)
    {
        return $this->transicion($request, $duelo, EstadoDuelo::Cancelado, 'El duelo {duelo} fue cancelado.');
    }

    public function destroy(Duelo $duelo)
    {
        if ($duelo->resultado()->exists() || in_array($duelo->estado, [EstadoDuelo::Finalizado, EstadoDuelo::EnCurso], true)) {
            return redirect()->route('duelos.show', $duelo)->with('error',
                'No se puede eliminar un duelo en curso o con historial. Solo se eliminan duelos programados o cancelados sin resultado.');
        }
        $duelo->load(['peleador1', 'peleador2']);
        $etiqueta = (string) $duelo;
        try {
            $duelo->delete();
        } catch (QueryException $e) {
            Log::error('Error de base de datos al eliminar un duelo', ['id' => $duelo->id, 'error' => $e->getMessage()]);

            return redirect()->route('duelos.show', $duelo)->with('error', 'No se pudo eliminar el duelo por un error de la base de datos.');
        }

        return redirect()->route('duelos.index')->with('success', "El duelo {$etiqueta} fue eliminado.");
    }
}
