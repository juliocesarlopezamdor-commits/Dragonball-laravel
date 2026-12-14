<?php

namespace App\Enums;

enum EstadoDuelo: string
{
    case Programado = 'programado';
    case EnCurso = 'en_curso';
    case Finalizado = 'finalizado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::EnCurso => 'En curso',
            self::Finalizado => 'Finalizado',
            self::Cancelado => 'Cancelado',
        };
    }

    /** Transiciones permitidas por operaciones ordinarias (Finalizado solo mediante un resultado). */
    public function transiciones(): array
    {
        return match ($this) {
            self::Programado => [self::EnCurso, self::Cancelado],
            self::EnCurso => [self::Finalizado, self::Cancelado],
            self::Finalizado, self::Cancelado => [],
        };
    }

    public static function opciones(): array
    {
        return array_column(array_map(fn ($c) => ['v' => $c->value, 'l' => $c->label()], self::cases()), 'l', 'v');
    }
}
