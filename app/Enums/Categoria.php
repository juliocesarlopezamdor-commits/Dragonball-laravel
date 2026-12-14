<?php

namespace App\Enums;

enum Categoria: string
{
    case Ligero = 'ligero';
    case Medio = 'medio';
    case Pesado = 'pesado';
    case Libre = 'libre';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public static function opciones(): array
    {
        return array_column(array_map(fn ($c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
