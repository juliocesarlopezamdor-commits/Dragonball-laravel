<?php

namespace App\Http\Requests;

use App\Enums\EstadoDuelo;
use App\Models\Duelo;
use App\Models\Peleador;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DueloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdministrador() ?? false;
    }

    private function duelo(): ?Duelo
    {
        return $this->route('duelo');
    }

    protected function prepareForValidation(): void
    {
        // Un duelo que ya no está «Programado» no se edita: se avisa antes de validar los campos.
        if ($this->duelo() && $this->duelo()->estado !== EstadoDuelo::Programado) {
            throw new HttpResponseException(redirect()->route('duelos.show', $this->duelo())
                ->with('error', 'Solo se pueden editar duelos en estado «Programado».'));
        }
    }

    public function rules(): array
    {
        $reglas = [
            'peleador_1_id' => ['required', 'integer', 'exists:peleadores,id'],
            'peleador_2_id' => ['required', 'integer', 'exists:peleadores,id'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'arena' => ['required', 'string', 'max:120'],
            'ronda' => ['required', 'string', 'max:60'],
        ];
        if (! $this->duelo()) { // el estado solo se elige al crear; luego se cambia con botones dedicados
            $reglas['estado'] = ['required', Rule::in([EstadoDuelo::Programado->value, EstadoDuelo::EnCurso->value])];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'peleador_1_id.required' => 'Selecciona al peleador 1.',
            'peleador_1_id.exists' => 'El peleador 1 seleccionado no existe.',
            'peleador_1_id.integer' => 'El peleador 1 seleccionado no existe.',
            'peleador_2_id.required' => 'Selecciona al peleador 2.',
            'peleador_2_id.exists' => 'El peleador 2 seleccionado no existe.',
            'peleador_2_id.integer' => 'El peleador 2 seleccionado no existe.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.date_format' => 'Ingresa una fecha válida.',
            'hora.required' => 'La hora es obligatoria.',
            'hora.date_format' => 'Ingresa una hora válida.',
            'arena.required' => 'La arena o lugar es obligatoria.',
            'ronda.required' => 'La ronda del torneo es obligatoria.',
            'estado.required' => 'Selecciona el estado inicial.',
            'estado.in' => 'El estado seleccionado no es válido.',
            '*.max' => 'El texto es demasiado largo (máximo :max caracteres).',
        ];
    }

    /** Reglas de negocio que dependen de varios campos. */
    public function after(): array
    {
        return [function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $d = $v->validated();
            $actual = $this->duelo();
            $p1 = (int) $d['peleador_1_id'];
            $p2 = (int) $d['peleador_2_id'];

            if ($p1 === $p2) {
                $v->errors()->add('peleador_2_id', 'Un peleador no puede enfrentarse a sí mismo.');

                return;
            }
            // Peleadores inactivos: solo se rechazan en duelos nuevos o al cambiar de peleador.
            foreach (['peleador_1_id' => $p1, 'peleador_2_id' => $p2] as $campo => $id) {
                $cambio = ! $actual || $actual->{$campo} !== $id;
                if ($cambio && ! Peleador::query()->activos()->whereKey($id)->exists()) {
                    $v->errors()->add($campo, 'No se pueden programar duelos con peleadores inactivos.');
                }
            }
            $estado = $d['estado'] ?? $actual?->estado->value;
            if ($estado === EstadoDuelo::Programado->value) {
                $cambioFecha = ! $actual || $actual->fecha->format('Y-m-d') !== $d['fecha'] || $actual->horaCorta() !== $d['hora'];
                if ($cambioFecha && Carbon::parse($d['fecha'].' '.$d['hora'], config('app.timezone'))->isPast()) {
                    $v->errors()->add('fecha', 'La fecha y hora de un duelo programado no pueden estar en el pasado.');
                }
            }
            if ($v->errors()->isEmpty()) {
                $choques = Duelo::conflictosHorario($p1, $p2, $d['fecha'], $d['hora'], $actual?->id);
                if ($choques) {
                    $detalle = collect($choques)->map(fn ($c) => sprintf(
                        '%s ya tiene el duelo #%d (%s %s)', $c[0]->nombre, $c[1]->id, $c[1]->fecha->format('d/m/Y'), $c[1]->horaCorta()
                    ))->implode('; ');
                    $v->errors()->add('hora', "Conflicto de horario: $detalle. Un peleador no puede participar en combates simultáneos (margen de "
                        .config('torneo.ventana_minutos').' min).');
                }
            }
        }];
    }
}
