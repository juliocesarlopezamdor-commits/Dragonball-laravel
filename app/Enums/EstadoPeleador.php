<?php

namespace App\Enums;

enum EstadoPeleador: string
{
    case Activo = 'activo';
    case Inactivo = 'inactivo';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public static function opciones(): array
    {
        return array_column(array_map(fn ($c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
