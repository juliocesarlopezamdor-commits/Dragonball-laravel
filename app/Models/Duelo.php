<?php

namespace App\Models;

use App\Enums\EstadoDuelo;
use App\Exceptions\ReglaDeNegocioException;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Duelo extends Model
{
    protected $table = 'duelos';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = ['peleador_1_id', 'peleador_2_id', 'fecha', 'hora', 'arena', 'ronda', 'estado'];

    protected function casts(): array
    {
        return ['fecha' => 'date:Y-m-d', 'estado' => EstadoDuelo::class];
    }

    // -- Relaciones ----------------------------------------------------------
    public function peleador1(): BelongsTo
    {
        return $this->belongsTo(Peleador::class, 'peleador_1_id');
    }

    public function peleador2(): BelongsTo
    {
        return $this->belongsTo(Peleador::class, 'peleador_2_id');
    }

    public function resultado(): HasOne
    {
        return $this->hasOne(Resultado::class, 'duelo_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }

    // -- Fecha y hora (zona horaria de la aplicación: America/Mexico_City) ----------
    public function horaCorta(): string
    {
        return substr((string) $this->hora, 0, 5);
    }

    public function inicio(): ?Carbon
    {
        if (! $this->fecha || ! $this->hora) {
            return null;
        }

        return Carbon::parse($this->fecha->format('Y-m-d').' '.$this->horaCorta(), config('app.timezone'));
    }

    public function estaAtrasado(): bool
    {
        return $this->estado === EstadoDuelo::Programado && $this->inicio()?->isPast();
    }

    // -- Consultas ---------------------------------------------------------------
    /** Duelos programados que aún no llegan a su fecha y hora, del más próximo al más lejano. */
    public function scopeProximos(Builder $q): Builder
    {
        $ahora = now();

        return $q->where('estado', EstadoDuelo::Programado->value)
            ->where(fn ($w) => $w->where('fecha', '>', $ahora->toDateString())
                ->orWhere(fn ($x) => $x->where('fecha', $ahora->toDateString())->where('hora', '>=', $ahora->format('H:i:s'))))
            ->orderBy('fecha')->orderBy('hora')->orderBy('id');
    }

    // -- Estados -------------------------------------------------------------------
    public function puedePasarA(EstadoDuelo $nuevo): bool
    {
        return in_array($nuevo, $this->estado->transiciones(), true);
    }

    /** Transición ordinaria de estado validando las reglas del torneo. */
    public function cambiarEstado(EstadoDuelo $nuevo): void
    {
        if ($nuevo === EstadoDuelo::Finalizado) {
            throw new ReglaDeNegocioException('Un duelo solo pasa a «Finalizado» al registrar su resultado.');
        }
        if (! $this->puedePasarA($nuevo)) {
            throw new ReglaDeNegocioException(
                "No se puede cambiar un duelo de «{$this->estado->label()}» a «{$nuevo->label()}»."
            );
        }
        if ($nuevo === EstadoDuelo::Cancelado && $this->resultado()->exists()) {
            throw new ReglaDeNegocioException('No se puede cancelar un duelo que ya tiene resultado.');
        }
        if ($nuevo === EstadoDuelo::EnCurso) {
            $inactivos = collect([$this->peleador1, $this->peleador2])->reject->esActivo()->pluck('nombre');
            if ($inactivos->isNotEmpty()) {
                throw new ReglaDeNegocioException(
                    'No se puede iniciar el duelo porque hay peleadores inactivos: '.$inactivos->implode(', ').'.'
                );
            }
        }
        // Actualización condicional: evita carreras si el estado cambió mientras tanto.
        $filas = static::query()->whereKey($this->id)->where('estado', $this->estado->value)
            ->update(['estado' => $nuevo->value, 'actualizado_en' => now()]);
        if ($filas !== 1) {
            throw new ReglaDeNegocioException('El estado del duelo cambió mientras se procesaba la operación. Recarga la página.');
        }
        $this->estado = $nuevo;
    }

    /** Uso interno: lo invoca Resultado::registrar() dentro de su transacción. */
    public function marcarFinalizado(): void
    {
        $actual = static::query()->whereKey($this->id)->toBase()->value('estado');
        if ($actual !== EstadoDuelo::EnCurso->value) {
            throw new ReglaDeNegocioException('El duelo debe estar «En curso» para registrar su resultado.');
        }
        $this->estado = EstadoDuelo::Finalizado;
        $this->save(); // dispara los eventos de Eloquent (updating/updated)
    }

    /** Peleadores que ya tienen otro duelo (no cancelado) traslapado con este horario. */
    public static function conflictosHorario(int $p1, int $p2, string $fecha, string $hora, ?int $ignorarId = null): array
    {
        $ventana = (int) config('torneo.ventana_minutos', 60);
        $inicio = Carbon::parse("$fecha ".substr($hora, 0, 5), config('app.timezone'));
        $otros = static::query()->with(['peleador1', 'peleador2'])
            ->whereBetween('fecha', [$inicio->copy()->subDay()->toDateString(), $inicio->copy()->addDay()->toDateString()])
            ->where('estado', '!=', EstadoDuelo::Cancelado->value)
            ->where(fn ($q) => $q->whereIn('peleador_1_id', [$p1, $p2])->orWhereIn('peleador_2_id', [$p1, $p2]))
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->get();

        $choques = [];
        foreach ($otros as $otro) {
            if (abs($otro->inicio()->diffInMinutes($inicio, false)) < $ventana) {
                foreach ([$otro->peleador1, $otro->peleador2] as $p) {
                    if (in_array($p->id, [$p1, $p2], true)) {
                        $choques[$p->id] = [$p, $otro];
                    }
                }
            }
        }

        return array_values($choques);
    }

    public function __toString(): string
    {
        return "{$this->peleador1->nombre} VS {$this->peleador2->nombre}";
    }
}
