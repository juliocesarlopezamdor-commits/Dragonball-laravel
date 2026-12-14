<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\CreaDatos;

abstract class TestCase extends BaseTestCase
{
    use CreaDatos, RefreshDatabase;

    /** Primer mensaje de error de validación de un campo (la sesión de pruebas puede devolverlo como arreglo). */
    protected function errorDe(string $campo): string
    {
        $e = session('errors');

        return $e instanceof \Illuminate\Support\ViewErrorBag ? (string) $e->first($campo) : implode(' ', $e['default']['messages'][$campo] ?? []);
    }
}
