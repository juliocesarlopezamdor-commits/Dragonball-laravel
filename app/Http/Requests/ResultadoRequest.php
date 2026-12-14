<?php

namespace App\Http\Requests;

use App\Enums\TipoVictoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResultadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdministrador() ?? false;
    }

    public function rules(): array
    {
        $reglas = [
            'ganador_id' => ['required', 'integer', 'exists:peleadores,id'],
            'tipo_victoria' => ['required', Rule::enum(TipoVictoria::class)],
            'duracion_minutos' => ['required', 'integer', 'min:1', 'max:1440'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ];
        if ($this->route('resultado')) { // corrección: el duelo no cambia y se exige confirmación
            $reglas['confirmar'] = ['accepted'];
        } else {
            $reglas['duelo_id'] = ['required', 'integer', 'exists:duelos,id'];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'duelo_id.required' => 'Selecciona el duelo.',
            'duelo_id.exists' => 'El duelo seleccionado no existe.',
            'duelo_id.integer' => 'El duelo seleccionado no existe.',
            'ganador_id.required' => 'Selecciona al peleador ganador.',
            'ganador_id.exists' => 'El peleador seleccionado no existe.',
            'ganador_id.integer' => 'El peleador seleccionado no existe.',
            'tipo_victoria.required' => 'Selecciona el tipo de victoria.',
            'tipo_victoria.enum' => 'El tipo de victoria no es válido.',
            'duracion_minutos.required' => 'La duración es obligatoria.',
            'duracion_minutos.integer' => 'La duración debe ser un número entero de minutos.',
            'duracion_minutos.min' => 'La duración debe ser mayor que cero.',
            'duracion_minutos.max' => 'La duración no puede superar 1440 minutos (24 h).',
            'observaciones.max' => 'Las observaciones no pueden superar 1000 caracteres.',
            'confirmar.accepted' => 'Debes confirmar la corrección del resultado.',
        ];
    }
}
