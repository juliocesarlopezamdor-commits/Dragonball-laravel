<?php

namespace App\Http\Controllers;

use App\Enums\Categoria;
use App\Enums\EstadoPeleador;
use App\Enums\Experiencia;
use App\Http\Requests\PeleadorRequest;
use App\Models\Peleador;
use App\Services\PersonajesApi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PeleadorController extends Controller
{
    private const ORDENES = [
        'nombre' => ['nombre', 'asc', 'Nombre (A-Z)'],
        '-nombre' => ['nombre', 'desc', 'Nombre (Z-A)'],
        'alias' => ['alias', 'asc', 'Alias (A-Z)'],
        'edad' => ['edad', 'asc', 'Edad (menor a mayor)'],
        '-edad' => ['edad', 'desc', 'Edad (mayor a menor)'],
        '-recientes' => ['creado_en', 'desc', 'Más recientes'],
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Peleador::query();
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('nombre', 'like', "%$q%")->orWhere('alias', 'like', "%$q%"));
        }
        if ($request->filled('raza')) {
            $query->where('raza', $request->query('raza'));
        }
        if (Categoria::tryFrom((string) $request->query('categoria'))) {
            $query->where('categoria', $request->query('categoria'));
        }
        if (Experiencia::tryFrom((string) $request->query('experiencia'))) {
            $query->where('experiencia', $request->query('experiencia'));
        }
        if (EstadoPeleador::tryFrom((string) $request->query('estado'))) {
            $query->where('estado', $request->query('estado'));
        }
        [$col, $dir] = self::ORDENES[$request->query('orden')] ?? self::ORDENES['nombre'];
        $total = (clone $query)->count();
        $peleadores = $query->orderBy($col, $dir)->orderBy('id')->paginate(10)->withQueryString();

        return view('peleadores.index', [
            'peleadores' => $peleadores,
            'total' => $total,
            'razas' => Peleador::query()->orderBy('raza')->distinct()->pluck('raza'),
            'ordenes' => collect(self::ORDENES)->map(fn ($o) => $o[2]),
            'hayFiltros' => collect(['q', 'raza', 'categoria', 'experiencia', 'estado'])->contains(fn ($k) => $request->filled($k)),
        ]);
    }

    public function show(Peleador $peleador)
    {
        return view('peleadores.show', [
            'peleador' => $peleador,
            'stats' => $peleador->estadisticas(),
            'duelos' => $peleador->duelos()->with(['peleador1', 'peleador2', 'resultado.ganador'])
                ->orderByDesc('fecha')->orderByDesc('hora')->limit(8)->get(),
            'tieneDuelos' => $peleador->tieneDuelos(),
        ]);
    }

    public function create()
    {
        return view('peleadores.form', [
            'peleador' => new Peleador(['estado' => EstadoPeleador::Activo]),
            'titulo' => 'Registrar peleador', 'boton' => 'Registrar peleador',
            'razas' => Peleador::query()->orderBy('raza')->distinct()->pluck('raza'),
        ]);
    }

    public function store(PeleadorRequest $request, PersonajesApi $api)
    {
        $datos = $request->safe()->except(['imagen', 'quitar_imagen']);
        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $this->guardarImagen($request->file('imagen'));
        }
        $auto = null;
        if (! $request->hasFile('imagen') && $api->activa()) {
            // Sin imagen propia: se busca al personaje en la API de Dragon Ball según nombre, alias, raza y procedencia
            $auto = $api->imagenPara($request->safe()->only(['nombre', 'alias', 'raza', 'procedencia']));
            $datos['imagen'] = $auto['imagen'] ?? null;
        }
        $peleador = Peleador::create($datos);

        $redir = redirect()->route('peleadores.show', $peleador)
            ->with('success', "El peleador «{$peleador->nombre}» se registró correctamente.");
        if ($auto) {
            $redir->with('info', "Se asignó automáticamente la imagen de {$auto['personaje']} (API de Dragon Ball).");
        } elseif (! $request->hasFile('imagen') && $api->activa()) {
            $redir->with('info', 'No se encontró una imagen para este peleador en la API; se muestra un retrato ilustrado. Puedes subir una desde «Editar».');
        }

        return $redir;
    }

    public function edit(Peleador $peleador)
    {
        return view('peleadores.form', [
            'peleador' => $peleador,
            'titulo' => "Editar a {$peleador->nombre}", 'boton' => 'Guardar cambios',
            'razas' => Peleador::query()->orderBy('raza')->distinct()->pluck('raza'),
        ]);
    }

    public function update(PeleadorRequest $request, Peleador $peleador, PersonajesApi $api)
    {
        $datos = $request->safe()->except(['imagen', 'quitar_imagen']);
        $anterior = $peleador->imagen;
        if ($request->hasFile('imagen')) {
            $datos['imagen'] = $this->guardarImagen($request->file('imagen'));
        } elseif ($request->boolean('quitar_imagen')) {
            $datos['imagen'] = null;
        }
        $peleador->update($datos);
        if ($anterior && $anterior !== $peleador->imagen) {
            $peleador->borrarImagenFisica($anterior);
        }
        $auto = null;
        if (! $peleador->imagen && ! $request->boolean('quitar_imagen') && $api->activa()) {
            $auto = $api->asignar($peleador);   // sigue sin imagen: se intenta con los datos actualizados
        }

        $redir = redirect()->route('peleadores.show', $peleador)
            ->with('success', "Los datos de «{$peleador->nombre}» se actualizaron.");

        return $auto ? $redir->with('info', "Se asignó automáticamente la imagen de {$auto} (API de Dragon Ball).") : $redir;
    }

    /** Busca (o vuelve a buscar) la imagen del peleador en la API de Dragon Ball. */
    public function imagenApi(Peleador $peleador, PersonajesApi $api)
    {
        if (! $api->activa()) {
            return redirect()->route('peleadores.show', $peleador)->with('warning', 'La búsqueda de imágenes en la API está desactivada (TORNEO_API_IMAGENES).');
        }
        $personaje = $api->asignar($peleador);

        return redirect()->route('peleadores.show', $peleador)->with(
            $personaje ? 'success' : 'warning',
            $personaje ? "Se asignó la imagen de {$personaje} desde la API de Dragon Ball." : 'No se encontró un personaje que coincida con este peleador en la API (o no está disponible ahora).'
        );
    }

    private function guardarImagen(UploadedFile $archivo): string
    {
        $nombre = Str::uuid().'.'.($archivo->extension() === 'jpeg' ? 'jpg' : $archivo->extension());
        $archivo->move(Peleador::rutaImagenes(), $nombre);

        return $nombre;
    }

    private function volver(Request $request, Peleador $peleador)
    {
        $destino = (string) $request->input('next', '');
        if (str_starts_with($destino, '/') && ! str_starts_with($destino, '//')) {
            return redirect($destino);
        }

        return redirect()->route('peleadores.show', $peleador);
    }

    public function baja(Request $request, Peleador $peleador)
    {
        if (! $peleador->esActivo()) {
            $request->session()->flash('info', "«{$peleador->nombre}» ya estaba inactivo.");
        } else {
            $peleador->update(['estado' => EstadoPeleador::Inactivo]);
            $request->session()->flash('success', "«{$peleador->nombre}» fue dado de baja. Su historial se conserva.");
        }

        return $this->volver($request, $peleador);
    }

    public function reactivar(Request $request, Peleador $peleador)
    {
        if ($peleador->esActivo()) {
            $request->session()->flash('info', "«{$peleador->nombre}» ya estaba activo.");
        } else {
            $peleador->update(['estado' => EstadoPeleador::Activo]);
            $request->session()->flash('success', "«{$peleador->nombre}» fue reactivado.");
        }

        return $this->volver($request, $peleador);
    }

    public function destroy(Peleador $peleador)
    {
        if ($peleador->tieneDuelos()) {
            return redirect()->route('peleadores.show', $peleador)->with('error',
                "No se puede eliminar a «{$peleador->nombre}» porque participa en duelos del historial. Utiliza «Dar de baja» para conservar el registro.");
        }
        try {
            $nombre = $peleador->nombre;
            $imagen = $peleador->imagen;
            $peleador->delete();
            $peleador->borrarImagenFisica($imagen);
        } catch (QueryException $e) {
            Log::error('Error de base de datos al eliminar un peleador', ['id' => $peleador->id, 'error' => $e->getMessage()]);

            return redirect()->route('peleadores.show', $peleador)->with('error',
                'No se pudo eliminar al peleador (está protegido por relaciones existentes); usa «Dar de baja».');
        }

        return redirect()->route('peleadores.index')->with('success', "El peleador «{$nombre}» fue eliminado definitivamente.");
    }
}
