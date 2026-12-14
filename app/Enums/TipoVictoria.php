<?php

namespace App\Enums;

enum TipoVictoria: string
{
    case Rendicion = 'rendicion';
    case Nocaut = 'nocaut';
    case Decision = 'decision';

    public function label(): string
    {
        return match ($this) {
            self::Rendicion => 'Rendición',
            self::Nocaut => 'Nocaut',
            self::Decision => 'Decisión del juez',
        };
    }

    public static function opciones(): array
    {
        return array_column(array_map(fn ($c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
