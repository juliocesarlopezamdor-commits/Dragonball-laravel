<?php

namespace Tests\Feature;

use App\Enums\EstadoDuelo;
use App\Models\Duelo;
use App\Models\Resultado;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ResultadosTest extends TestCase
{
    private $goku;

    private $vegeta;

    private $duelo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->goku = $this->peleador('Goku');
        $this->vegeta = $this->peleador('Vegeta');
        $this->duelo = $this->duelo($this->goku, $this->vegeta, 'en_curso');
    }

    private function datos(array $extra = []): array
    {
        return $extra + ['duelo_id' => $this->duelo->id, 'ganador_id' => $this->goku->id, 'tipo_victoria' => 'nocaut',
            'duracion_minutos' => 25, 'observaciones' => 'Kamehameha final'];
    }

    // -- Registro --------------------------------------------------------------------
    public function test_registro_valido_finaliza_el_duelo(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/resultados', $this->datos())->assertRedirect("/duelos/{$this->duelo->id}");
        $r = Resultado::firstOrFail();
        $this->assertSame([$this->duelo->id, $this->goku->id, 'nocaut', 25, 'Kamehameha final', $admin->id],
            [$r->duelo_id, $r->ganador_id, $r->tipo_victoria->value, $r->duracion_minutos, $r->observaciones, $r->registrado_por_id]);
        $this->assertNotNull($r->fecha_registro);
        $this->assertSame(EstadoDuelo::Finalizado, $this->duelo->fresh()->estado);
    }

    public function test_ganador_ajeno_rechazado(): void
    {
        $tercero = $this->peleador('Piccolo');
        $this->actingAs($this->admin())->post('/resultados', $this->datos(['ganador_id' => $tercero->id]))
            ->assertSessionHasErrors(['ganador_id' => 'El ganador debe ser uno de los dos peleadores del duelo.']);
        $this->assertSame(0, Resultado::count());
        $this->assertSame(EstadoDuelo::EnCurso, $this->duelo->fresh()->estado);
    }

    public function test_resultado_duplicado_rechazado(): void
    {
        $this->actingAs($this->admin())->post('/resultados', $this->datos());
        $this->post('/resultados', $this->datos(['ganador_id' => $this->vegeta->id, 'tipo_victoria' => 'rendicion']))
            ->assertSessionHasErrors(['duelo_id' => 'Este duelo ya tiene un resultado registrado.']);
        $this->assertSame($this->goku->id, Resultado::sole()->ganador_id);
    }

    public function test_duelo_cancelado_o_programado_rechazado(): void
    {
        $this->actingAs($this->admin());
        $c = $this->duelo(estado: 'cancelado');
        $this->post('/resultados', $this->datos(['duelo_id' => $c->id, 'ganador_id' => $c->peleador_1_id]))
            ->assertSessionHasErrors(['duelo_id' => 'No se puede registrar el resultado de un duelo cancelado.']);
        $p = $this->duelo();
        $this->post('/resultados', $this->datos(['duelo_id' => $p->id, 'ganador_id' => $p->peleador_1_id]))
            ->assertSessionHasErrors('duelo_id');
        $this->assertStringContainsString('todavía no ha iniciado', $this->errorDe('duelo_id'));
        $this->assertSame(0, Resultado::count());
        $this->assertSame(EstadoDuelo::Programado, $p->fresh()->estado);
    }

    public function test_duelo_inexistente_rechazado(): void
    {
        $this->actingAs($this->admin())->post('/resultados', $this->datos(['duelo_id' => 99999]))
            ->assertSessionHasErrors(['duelo_id' => 'El duelo seleccionado no existe.']);
    }

    public function test_duracion_invalida(): void
    {
        $this->actingAs($this->admin());
        foreach ([['0', 'mayor que cero'], ['-3', 'mayor que cero'], ['abc', 'número entero'], ['', 'obligatoria'], ['5000', 'no puede superar']] as [$v, $msg]) {
            $this->post('/resultados', $this->datos(['duracion_minutos' => $v]))->assertSessionHasErrors('duracion_minutos');
            $this->assertStringContainsString($msg, $this->errorDe('duracion_minutos'));
        }
        $this->assertSame(0, Resultado::count());
    }

    public function test_tipo_de_victoria(): void
    {
        $this->actingAs($this->admin());
        $this->post('/resultados', $this->datos(['tipo_victoria' => 'trampa']))->assertSessionHasErrors(['tipo_victoria' => 'El tipo de victoria no es válido.']);
        $this->post('/resultados', $this->datos(['tipo_victoria' => '']))->assertSessionHasErrors(['tipo_victoria' => 'Selecciona el tipo de victoria.']);
        foreach (['rendicion', 'nocaut', 'decision'] as $tipo) {
            $d = $this->duelo(estado: 'en_curso');
            $this->post('/resultados', $this->datos(['duelo_id' => $d->id, 'ganador_id' => $d->peleador_2_id, 'tipo_victoria' => $tipo]));
        }
        $this->assertEqualsCanonicalizing(['rendicion', 'nocaut', 'decision'], Resultado::all()->map(fn ($r) => $r->tipo_victoria->value)->all());
    }

    public function test_formulario_solo_ofrece_duelos_en_curso_y_conserva_datos(): void
    {
        $this->actingAs($this->admin());
        $this->duelo(estado: 'programado');
        $r = $this->get('/resultados/nuevo')->assertOk();
        $this->assertSame([$this->duelo->id], array_map('intval', array_keys($r->viewData('duelosJson')->all())));
        $this->from('/resultados/nuevo')->post('/resultados', $this->datos(['duracion_minutos' => '0']));
        $this->get('/resultados/nuevo')->assertSee('Kamehameha final');
    }

    public function test_preseleccion_con_query(): void
    {
        $this->actingAs($this->admin());
        $this->get("/resultados/nuevo?duelo={$this->duelo->id}")->assertOk()->assertSee('selected', false);
        $c = $this->duelo(estado: 'cancelado');
        $this->get("/resultados/nuevo?duelo={$c->id}")->assertSee('no admite registrar resultado');
    }

    public function test_usuario_normal_no_puede_registrar(): void
    {
        $this->actingAs($this->usuario())->post('/resultados', $this->datos())->assertForbidden();
        $this->assertSame(0, Resultado::count());
    }

    // -- Integridad y atomicidad -------------------------------------------------------------
    public function test_atomicidad_si_falla_la_finalizacion_no_se_guarda_el_resultado(): void
    {
        Duelo::updating(function () {
            throw new \RuntimeException('fallo simulado');
        });
        try {
            Resultado::registrar($this->datos());
            $this->fail('Debió fallar');
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, Resultado::count());
        $this->assertSame(EstadoDuelo::EnCurso, $this->duelo->fresh()->estado);
    }

    public function test_atomicidad_en_la_vista_no_deja_estados_parciales(): void
    {
        Duelo::updating(function () {
            throw new \RuntimeException('fallo simulado');
        });
        $this->withoutExceptionHandling();
        $this->actingAs($this->admin());
        try {
            $this->post('/resultados', $this->datos());
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, Resultado::count());
        $this->assertSame(EstadoDuelo::EnCurso, $this->duelo->fresh()->estado);
    }

    public function test_modelo_valida_ganador_y_estado(): void
    {
        $tercero = $this->peleador();
        try {
            Resultado::registrar($this->datos(['ganador_id' => $tercero->id]));
            $this->fail();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ganador_id', $e->errors());
        }
        foreach (['programado', 'cancelado'] as $estado) {
            $d = $this->duelo(estado: $estado);
            try {
                Resultado::registrar($this->datos(['duelo_id' => $d->id, 'ganador_id' => $d->peleador_1_id]));
                $this->fail('Debió rechazar un duelo '.$estado);
            } catch (ValidationException) {
            }
        }
        $this->assertSame(0, Resultado::count());
    }

    public function test_base_de_datos_garantiza_ganador_duplicado_y_duracion(): void
    {
        $r = $this->resultado($this->duelo);
        $fila = ['duelo_id' => $r->duelo_id, 'ganador_id' => $r->ganador_id, 'tipo_victoria' => 'nocaut', 'duracion_minutos' => 1];
        $intentos = [
            $fila,                                                                                   // 1 a 0..1 (UNIQUE)
            ['duelo_id' => $this->duelo(estado: 'en_curso')->id] + $fila + [],                       // ganador ajeno al duelo (trigger)
            ['duelo_id' => $this->duelo(estado: 'en_curso')->id, 'ganador_id' => $this->goku->id, 'duracion_minutos' => 0] + $fila,
        ];
        foreach ($intentos as $i) {
            try {
                \DB::table('resultados')->insert($i);
                $this->fail('La base de datos debió rechazar '.json_encode($i));
            } catch (QueryException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_no_se_elimina_peleador_ni_duelo_con_resultado(): void
    {
        $r = $this->resultado($this->duelo);
        foreach (['peleadores' => $r->ganador_id, 'duelos' => $r->duelo_id] as $tabla => $id) {
            try {
                \DB::table($tabla)->where('id', $id)->delete();
                $this->fail("Debió proteger $tabla");
            } catch (QueryException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_perdedor(): void
    {
        $r = $this->resultado($this->duelo);
        $this->assertSame($this->vegeta->id, $r->perdedor()->id);
    }

    // -- Consulta ------------------------------------------------------------------
    private function ids(array $q = []): array
    {
        return $this->get('/resultados?'.http_build_query($q))->assertOk()->viewData('resultados')->pluck('id')->all();
    }

    public function test_listado_busqueda_y_filtros(): void
    {
        $piccolo = $this->peleador('Piccolo');
        $r1 = $this->resultado($this->duelo, $this->goku, ['observaciones' => 'Combate legendario']);
        $d2 = $this->duelo($piccolo, $this->vegeta, 'en_curso', 3, null, ['arena' => 'Arena Dos', 'ronda' => 'Semifinal']);
        $r2 = $this->resultado($d2, $piccolo, ['tipo_victoria' => 'rendicion']);
        $this->actingAs($this->usuario());

        $r = $this->get('/resultados');
        foreach (['Goku', 'Vegeta', 'Nocaut', 'Rendición', 'Combate legendario', 'Ganador'] as $t) {
            $r->assertSee($t);
        }
        $this->assertSame([$r1->id], $this->ids(['q' => 'legendario']));
        $this->assertSame([$r2->id], $this->ids(['q' => 'piccolo']));
        $this->assertSame([$r2->id], $this->ids(['tipo' => 'rendicion']));
        $this->assertSame([$r1->id], $this->ids(['ronda' => 'Cuartos de final']));
        $this->assertSame([$r2->id], $this->ids(['arena' => 'Arena Dos']));
        $this->assertSame([$r1->id], $this->ids(['ganador' => $this->goku->id]));
        $this->assertCount(2, $this->ids(['ganador' => 'abc']));
    }

    public function test_usuario_normal_ve_resultados_sin_boton_corregir(): void
    {
        $r = $this->resultado($this->duelo);
        $this->actingAs($this->usuario())->get('/resultados')->assertDontSee('Corregir');
        $this->get("/resultados/{$r->id}/editar")->assertForbidden();
    }

    public function test_paginacion(): void
    {
        for ($i = 0; $i < 9; $i++) {
            $this->resultado();
        }
        $this->actingAs($this->usuario());
        $this->assertCount(8, $this->ids());
        $this->assertCount(1, $this->ids(['page' => 2]));
    }

    // -- Corrección ----------------------------------------------------------------
    private function correccion(array $extra = []): array
    {
        return $extra + ['ganador_id' => $this->vegeta->id, 'tipo_victoria' => 'decision', 'duracion_minutos' => 30,
            'observaciones' => 'Corregido por el juez', 'confirmar' => 'on'];
    }

    public function test_corregir_resultado(): void
    {
        $r = $this->resultado($this->duelo);
        $this->actingAs($this->admin())->put("/resultados/{$r->id}", $this->correccion())->assertRedirect("/duelos/{$this->duelo->id}");
        $r = $r->fresh();
        $this->assertSame([$this->vegeta->id, 'decision', 30], [$r->ganador_id, $r->tipo_victoria->value, $r->duracion_minutos]);
        $this->assertSame(EstadoDuelo::Finalizado, $this->duelo->fresh()->estado);
        $this->assertSame(1, Resultado::count());
    }

    public function test_correccion_exige_confirmacion_y_revalida(): void
    {
        $r = $this->resultado($this->duelo);
        $this->actingAs($this->admin());
        $sin = $this->correccion();
        unset($sin['confirmar']);
        $this->put("/resultados/{$r->id}", $sin)->assertSessionHasErrors(['confirmar' => 'Debes confirmar la corrección del resultado.']);
        $tercero = $this->peleador('Tercero');
        $this->put("/resultados/{$r->id}", $this->correccion(['ganador_id' => $tercero->id]))
            ->assertSessionHasErrors(['ganador_id' => 'El ganador debe ser uno de los dos peleadores del duelo.']);
        $this->put("/resultados/{$r->id}", $this->correccion(['duracion_minutos' => 0]))->assertSessionHasErrors('duracion_minutos');
        $this->assertSame([$this->goku->id, 'nocaut'], [$r->fresh()->ganador_id, $r->fresh()->tipo_victoria->value]);
    }

    public function test_correccion_no_puede_cambiar_de_duelo(): void
    {
        $r = $this->resultado($this->duelo);
        $otro = $this->duelo(estado: 'en_curso');
        $this->actingAs($this->admin())->put("/resultados/{$r->id}", $this->correccion(['duelo_id' => $otro->id]));
        $this->assertSame($this->duelo->id, $r->fresh()->duelo_id);
        $this->assertSame(EstadoDuelo::EnCurso, $otro->fresh()->estado);
    }

    public function test_formulario_de_correccion_muestra_datos_actuales(): void
    {
        $r = $this->resultado($this->duelo);
        $this->actingAs($this->admin())->get("/resultados/{$r->id}/editar")->assertOk()->assertSee('Combate intenso')->assertSee('value="12"', false);
    }
}
