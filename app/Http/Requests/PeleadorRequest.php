<?php

namespace App\Http\Requests;

use App\Enums\Categoria;
use App\Enums\EstadoPeleador;
use App\Enums\Experiencia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeleadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->esAdministrador() ?? false;
    }

    public function rules(): array
    {
        $actual = $this->route('peleador')?->id;

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'alias' => [
                'required', 'string', 'max:100',
                // alias único sin distinguir mayúsculas
                function (string $attr, mixed $valor, \Closure $fail) use ($actual) {
                    $existe = \App\Models\Peleador::query()->whereRaw('lower(alias) = ?', [mb_strtolower((string) $valor)])
                        ->when($actual, fn ($q) => $q->whereKeyNot($actual))->exists();
                    if ($existe) {
                        $fail('Ya existe un peleador con ese alias.');
                    }
                },
            ],
            'procedencia' => ['required', 'string', 'max:100'],
            'raza' => ['required', 'string', 'max:80'],
            'edad' => ['required', 'integer', 'min:1', 'max:100000'],
            'categoria' => ['required', Rule::enum(Categoria::class)],
            'experiencia' => ['required', Rule::enum(Experiencia::class)],
            'estado' => ['required', Rule::enum(EstadoPeleador::class)],
            // Imagen opcional: se valida el contenido real (no SVG, para evitar scripts incrustados)
            'imagen' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100,min_height=100,max_width=6000,max_height=6000'],
            'quitar_imagen' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del peleador es obligatorio.',
            'alias.required' => 'El alias o nombre de combate es obligatorio.',
            'procedencia.required' => 'Indica el universo o planeta de procedencia.',
            'raza.required' => 'Indica la raza o especie.',
            'edad.required' => 'La edad es obligatoria.',
            'edad.integer' => 'La edad debe ser un número entero.',
            'edad.min' => 'La edad debe ser mayor que cero.',
            'edad.max' => 'La edad indicada no es realista.',
            'categoria.required' => 'Selecciona la categoría de combate.',
            'categoria.enum' => 'Categoría no válida.',
            'experiencia.required' => 'Selecciona el nivel de experiencia.',
            'experiencia.enum' => 'Nivel de experiencia no válido.',
            'estado.required' => 'Selecciona el estado de participación.',
            'estado.enum' => 'Estado no válido.',
            'imagen.image' => 'El archivo debe ser una imagen válida.',
            'imagen.mimes' => 'La imagen debe ser JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede pesar más de 2 MB.',
            'imagen.dimensions' => 'La imagen debe medir entre 100×100 y 6000×6000 píxeles.',
            'imagen.uploaded' => 'No se pudo subir la imagen (revisa que pese menos de 2 MB).',
            'imagen.file' => 'No se pudo subir la imagen.',
            '*.max' => 'El texto es demasiado largo (máximo :max caracteres).',
        ];
    }
}
