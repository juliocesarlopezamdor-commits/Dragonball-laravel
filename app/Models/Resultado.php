<?php

namespace App\Models;

use App\Enums\EstadoDuelo;
use App\Enums\TipoVictoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Resultado extends Model
{
    protected $table = 'resultados';

    public const CREATED_AT = 'fecha_registro';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = ['duelo_id', 'ganador_id', 'tipo_victoria', 'duracion_minutos', 'observaciones'];

    protected function casts(): array
    {
        return ['tipo_victoria' => TipoVictoria::class, 'duracion_minutos' => 'integer'];
    }

    public function duelo(): BelongsTo
    {
        return $this->belongsTo(Duelo::class, 'duelo_id');
    }

    public function ganador(): BelongsTo
    {
        return $this->belongsTo(Peleador::class, 'ganador_id');
    }

    /**
     * Registra el resultado Y finaliza el duelo en una única transacción atómica:
     * si cualquiera de las dos operaciones falla, no se guarda ninguna.
     *
     * @throws ValidationException con mensajes por campo (duelo / ganador)
     */
    public static function registrar(array $datos, ?User $usuario = null): self
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $duelo = Duelo::query()->with(['peleador1', 'peleador2'])->find($datos['duelo_id']);
            if (! $duelo) {
                throw ValidationException::withMessages(['duelo_id' => 'El duelo seleccionado no existe.']);
            }
            self::validarDuelo($duelo);
            self::validarGanador($duelo, (int) $datos['ganador_id']);

            try {
                $resultado = new self($datos);
                $resultado->registrado_por_id = $usuario?->id;
                $resultado->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['duelo_id' => 'Este duelo ya tiene un resultado registrado.']);
            }
            $duelo->marcarFinalizado();

            return $resultado;
        });
    }

    /** Corrección administrativa: revalida el ganador y mantiene consistente el estado del duelo. */
    public function corregir(array $datos): self
    {
        return DB::transaction(function () use ($datos) {
            $duelo = $this->duelo()->with(['peleador1', 'peleador2'])->firstOrFail();
            if ($duelo->estado !== EstadoDuelo::Finalizado) {
                throw ValidationException::withMessages(['duelo_id' => 'El duelo de este resultado no está finalizado; estado inconsistente.']);
            }
            self::validarGanador($duelo, (int) $datos['ganador_id']);
            $this->fill(collect($datos)->only(['ganador_id', 'tipo_victoria', 'duracion_minutos', 'observaciones'])->all())->save();

            return $this;
        });
    }

    public static function validarDuelo(Duelo $duelo): void
    {
        if (self::query()->where('duelo_id', $duelo->id)->exists()) {
            $msg = 'Este duelo ya tiene un resultado registrado.';
        } elseif ($duelo->estado === EstadoDuelo::Cancelado) {
            $msg = 'No se puede registrar el resultado de un duelo cancelado.';
        } elseif ($duelo->estado === EstadoDuelo::Programado) {
            $msg = 'El duelo todavía no ha iniciado: ponlo «En curso» antes de registrar su resultado.';
        } elseif ($duelo->estado !== EstadoDuelo::EnCurso) {
            $msg = 'Solo se puede registrar el resultado de un duelo en curso.';
        }
        if (isset($msg)) {
            throw ValidationException::withMessages(['duelo_id' => $msg]);
        }
    }

    public static function validarGanador(Duelo $duelo, int $ganadorId): void
    {
        if (! in_array($ganadorId, [$duelo->peleador_1_id, $duelo->peleador_2_id], true)) {
            throw ValidationException::withMessages(['ganador_id' => 'El ganador debe ser uno de los dos peleadores del duelo.']);
        }
    }

    public function perdedor(): Peleador
    {
        $d = $this->duelo;

        return $this->ganador_id === $d->peleador_1_id ? $d->peleador2 : $d->peleador1;
    }
}
