<?php

namespace App\Enums;

enum Experiencia: string
{
    case Principiante = 'principiante';
    case Intermedio = 'intermedio';
    case Avanzado = 'avanzado';
    case Maestro = 'maestro';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public static function opciones(): array
    {
        return array_column(array_map(fn ($c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
