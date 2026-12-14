<?php

namespace Tests\Feature;

use App\Exceptions\ReglaDeNegocioException;
use App\Enums\EstadoDuelo;
use App\Models\Duelo;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class DuelosTest extends TestCase
{
    private function datos(array $extra = []): array
    {
        $dt = now()->addDay();

        return $extra + [
            'peleador_1_id' => $this->goku->id, 'peleador_2_id' => $this->vegeta->id, 'fecha' => $dt->toDateString(),
            'hora' => $dt->format('H:i'), 'arena' => 'Arena del Torneo', 'ronda' => 'Final', 'estado' => 'programado',
        ];
    }

    private $goku;

    private $vegeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->goku = $this->peleador('Goku');
        $this->vegeta = $this->peleador('Vegeta');
    }

    // -- Crear ---------------------------------------------------------------------
    public function test_crear_duelo_valido(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/duelos', $this->datos());
        $d = Duelo::firstOrFail();
        $this->assertSame([$this->goku->id, $this->vegeta->id, 'programado', $admin->id], [$d->peleador_1_id, $d->peleador_2_id, $d->estado->value, $d->creado_por_id]);
        $this->get('/duelos')->assertSee('Goku')->assertSee('Vegeta');
    }

    public function test_no_permite_peleador_contra_si_mismo(): void
    {
        $this->actingAs($this->admin())->post('/duelos', $this->datos(['peleador_2_id' => $this->goku->id]))
            ->assertSessionHasErrors(['peleador_2_id' => 'Un peleador no puede enfrentarse a sí mismo.']);
        $this->assertSame(0, Duelo::count());
    }

    public function test_peleadores_inexistentes_o_inactivos(): void
    {
        $this->actingAs($this->admin());
        $this->post('/duelos', $this->datos(['peleador_1_id' => 99999]))->assertSessionHasErrors(['peleador_1_id' => 'El peleador 1 seleccionado no existe.']);
        $inactivo = $this->peleador('Retirado', ['estado' => 'inactivo']);
        $this->post('/duelos', $this->datos(['peleador_2_id' => $inactivo->id]))
            ->assertSessionHasErrors(['peleador_2_id' => 'No se pueden programar duelos con peleadores inactivos.']);
        $this->assertSame(0, Duelo::count());
    }

    public function test_campos_obligatorios_y_formatos(): void
    {
        $this->actingAs($this->admin());
        $this->post('/duelos', ['estado' => 'programado', 'arena' => '  ', 'ronda' => ''])
            ->assertSessionHasErrors(['peleador_1_id', 'peleador_2_id', 'fecha', 'hora', 'arena', 'ronda']);
        $this->post('/duelos', $this->datos(['fecha' => '31-02-2026', 'hora' => '25:99']))
            ->assertSessionHasErrors(['fecha' => 'Ingresa una fecha válida.', 'hora' => 'Ingresa una hora válida.']);
    }

    public function test_fecha_pasada_en_programado(): void
    {
        $this->actingAs($this->admin())->post('/duelos', $this->datos(['fecha' => now()->subDays(2)->toDateString()]))
            ->assertSessionHasErrors(['fecha' => 'La fecha y hora de un duelo programado no pueden estar en el pasado.']);
    }

    public function test_estado_inicial_solo_permitido(): void
    {
        $this->actingAs($this->admin());
        foreach (['finalizado', 'cancelado', 'inventado'] as $estado) {
            $this->post('/duelos', $this->datos(['estado' => $estado]))->assertSessionHasErrors('estado');
        }
        $this->assertSame(0, Duelo::count());
        $this->post('/duelos', $this->datos(['estado' => 'en_curso']))->assertRedirect();
        $this->assertSame(1, Duelo::count());
    }

    public function test_conflicto_de_horario_del_mismo_peleador(): void
    {
        $this->actingAs($this->admin());
        $this->post('/duelos', $this->datos());
        $otro = $this->peleador('Piccolo');
        $r = $this->post('/duelos', $this->datos(['peleador_1_id' => $otro->id, 'arena' => 'Otra']));
        $r->assertSessionHasErrors('hora');
        $this->assertStringContainsString('Conflicto de horario', $this->errorDe('hora'));
        $this->assertStringContainsString('Vegeta', $this->errorDe('hora'));
        // 30 min después (dentro de la ventana de 60) -> rechazado
        $d = Duelo::first();
        $hora = $d->inicio()->addMinutes(30)->format('H:i');
        $this->post('/duelos', $this->datos(['peleador_1_id' => $otro->id, 'hora' => $hora, 'fecha' => $d->fecha->toDateString()]))->assertSessionHasErrors('hora');
        // peleadores distintos a la misma hora -> permitido
        $c = $this->peleador('Gohan');
        $this->post('/duelos', $this->datos(['peleador_1_id' => $otro->id, 'peleador_2_id' => $c->id]))->assertSessionHasNoErrors();
        $this->assertSame(2, Duelo::count());
    }

    public function test_duelo_cancelado_libera_el_horario(): void
    {
        $this->actingAs($this->admin());
        $this->post('/duelos', $this->datos());
        Duelo::query()->update(['estado' => 'cancelado']);
        $this->post('/duelos', $this->datos())->assertSessionHasNoErrors();
    }

    public function test_formulario_conserva_valores(): void
    {
        $this->actingAs($this->admin())->from('/duelos/nuevo')->post('/duelos', $this->datos(['peleador_2_id' => $this->goku->id, 'arena' => 'Arena Conservada']));
        $this->get('/duelos/nuevo')->assertSee('value="Arena Conservada"', false);
    }

    // -- Consulta ------------------------------------------------------------------
    private function ids(array $q = []): array
    {
        return $this->get('/duelos?'.http_build_query($q))->assertOk()->viewData('duelos')->pluck('id')->all();
    }

    public function test_consulta_orden_y_filtros(): void
    {
        $a = $this->duelo(extra: ['arena' => 'Arena A', 'ronda' => 'Cuartos'], dias: 5);
        $b = $this->duelo(extra: ['arena' => 'Arena B', 'ronda' => 'Semifinal'], dias: 2);
        $c = $this->duelo(extra: ['arena' => 'Arena A', 'ronda' => 'Final'], dias: 9, estado: 'en_curso');
        $d = $this->duelo(extra: ['arena' => 'Arena C', 'ronda' => 'Cuartos'], dias: 1, estado: 'cancelado');
        $this->actingAs($this->usuario());

        $this->assertSame([$d->id, $b->id, $a->id, $c->id], $this->ids());
        $this->assertSame([$c->id, $a->id, $b->id, $d->id], $this->ids(['orden' => 'recientes']));
        $this->assertSame([$b->id, $a->id], $this->ids(['estado' => 'programado']));
        $this->assertSame([$c->id], $this->ids(['estado' => 'en_curso']));
        $this->assertSame([$d->id], $this->ids(['estado' => 'cancelado']));
        $this->assertSame([$a->id, $c->id], $this->ids(['arena' => 'Arena A']));
        $this->assertSame([$d->id, $a->id], $this->ids(['ronda' => 'Cuartos']));
        $this->assertSame([$b->id], $this->ids(['fecha' => $b->fecha->toDateString()]));
        $this->assertSame([$a->id], $this->ids(['q' => $a->peleador1->nombre]));
        $this->assertCount(4, $this->ids(['fecha' => 'no-es-fecha']));
    }

    public function test_proximos(): void
    {
        $a = $this->duelo(dias: 5);
        $b = $this->duelo(dias: 2);
        $this->duelo(dias: 3, estado: 'en_curso');
        $this->assertSame([$b->id, $a->id], Duelo::proximos()->pluck('id')->all());
        $b->update(['fecha' => now()->subDays(30)->toDateString()]);
        $this->assertSame([$a->id], Duelo::proximos()->pluck('id')->all());
    }

    public function test_paginacion_y_detalle(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->duelo(dias: 20 + $i);
        }
        $this->actingAs($this->usuario());
        $this->assertCount(10, $this->ids());
        $this->assertCount(2, $this->ids(['page' => 2]));
        $d = $this->duelo(extra: ['arena' => 'Arena Detalle', 'ronda' => 'Ronda Detalle']);
        $this->get("/duelos/{$d->id}")->assertOk()->assertSee("{$d->peleador1->nombre} VS {$d->peleador2->nombre}")->assertSee('Arena Detalle')->assertSee('Ronda Detalle');
        $this->get('/duelos/9999')->assertNotFound();
    }

    public function test_detalle_de_finalizado_muestra_resultado(): void
    {
        $r = $this->resultado(null, null, ['observaciones' => 'Gran final']);
        $this->actingAs($this->usuario())->get("/duelos/{$r->duelo_id}")->assertSee('Gran final')->assertSee('Ganador:')->assertSee('Finalizado');
    }

    // -- Estados -------------------------------------------------------------------
    public function test_programado_a_en_curso_y_cancelado(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        $this->post("/duelos/{$d->id}/iniciar")->assertRedirect("/duelos/{$d->id}");
        $this->assertSame(EstadoDuelo::EnCurso, $d->fresh()->estado);
        $d2 = $this->duelo();
        $this->post("/duelos/{$d2->id}/cancelar");
        $this->assertSame(EstadoDuelo::Cancelado, $d2->fresh()->estado);
        $d3 = $this->duelo(estado: 'en_curso');
        $this->post("/duelos/{$d3->id}/cancelar");
        $this->assertSame(EstadoDuelo::Cancelado, $d3->fresh()->estado);
    }

    public function test_transiciones_invalidas(): void
    {
        $this->actingAs($this->admin());
        $c = $this->duelo(estado: 'cancelado');
        $this->post("/duelos/{$c->id}/iniciar");
        $this->assertSame(EstadoDuelo::Cancelado, $c->fresh()->estado);
        $fin = $this->resultado()->duelo;
        foreach (['iniciar', 'cancelar'] as $accion) {
            $this->post("/duelos/{$fin->id}/$accion");
            $this->assertStringContainsString('No se puede cambiar un duelo de', session('error'));
        }
        $this->assertSame(EstadoDuelo::Finalizado, $fin->fresh()->estado);
        $this->assertNotNull($fin->fresh()->resultado);
    }

    public function test_cambiar_estado_en_modelo(): void
    {
        $d = $this->duelo();
        foreach ([EstadoDuelo::Finalizado] as $e) {
            try {
                $d->cambiarEstado($e);
                $this->fail('Debió rechazar la transición a '.$e->value);
            } catch (ReglaDeNegocioException $ex) {
                $this->assertStringContainsString('registrar su resultado', $ex->getMessage());
            }
        }
        $d->cambiarEstado(EstadoDuelo::EnCurso);
        $this->assertSame('en_curso', Duelo::find($d->id)->estado->value);
    }

    public function test_no_inicia_con_peleador_inactivo(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        $d->peleador1->update(['estado' => 'inactivo']);
        $this->post("/duelos/{$d->id}/iniciar");
        $this->assertStringContainsString('peleadores inactivos', session('error'));
        $this->assertSame(EstadoDuelo::Programado, $d->fresh()->estado);
    }

    public function test_editar_duelo_programado(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo($this->goku, $this->vegeta);
        $nuevo = $this->peleador('Trunks');
        $this->put("/duelos/{$d->id}", [
            'peleador_1_id' => $nuevo->id, 'peleador_2_id' => $this->vegeta->id, 'fecha' => $d->fecha->toDateString(),
            'hora' => $d->horaCorta(), 'arena' => 'Arena Nueva', 'ronda' => 'Semifinal',
        ])->assertRedirect("/duelos/{$d->id}");
        $d = $d->fresh();
        $this->assertSame([$nuevo->id, 'Arena Nueva', 'Semifinal', 'programado'], [$d->peleador_1_id, $d->arena, $d->ronda, $d->estado->value]);
    }

    public function test_edicion_no_cambia_el_estado_por_post(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        $this->put("/duelos/{$d->id}", [
            'peleador_1_id' => $d->peleador_1_id, 'peleador_2_id' => $d->peleador_2_id, 'fecha' => $d->fecha->toDateString(),
            'hora' => $d->horaCorta(), 'arena' => 'X', 'ronda' => 'Y', 'estado' => 'finalizado',
        ]);
        $this->assertSame(EstadoDuelo::Programado, $d->fresh()->estado);
    }

    public function test_solo_se_editan_duelos_programados(): void
    {
        $this->actingAs($this->admin());
        foreach (['en_curso', 'cancelado'] as $estado) {
            $d = $this->duelo(estado: $estado);
            $this->get("/duelos/{$d->id}/editar")->assertRedirect("/duelos/{$d->id}");
            $this->put("/duelos/{$d->id}", ['arena' => 'Hack'])->assertRedirect("/duelos/{$d->id}");
            $this->assertNotSame('Hack', $d->fresh()->arena);
        }
    }

    public function test_editar_sin_conflicto_consigo_mismo(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        $this->put("/duelos/{$d->id}", [
            'peleador_1_id' => $d->peleador_1_id, 'peleador_2_id' => $d->peleador_2_id, 'fecha' => $d->fecha->toDateString(),
            'hora' => $d->horaCorta(), 'arena' => 'Misma', 'ronda' => 'Misma',
        ])->assertSessionHasNoErrors();
    }

    public function test_eliminar_duelo_y_proteccion_del_historial(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        $this->delete("/duelos/{$d->id}")->assertRedirect('/duelos');
        $this->assertNull(Duelo::find($d->id));
        $fin = $this->resultado()->duelo;
        $enCurso = $this->duelo(estado: 'en_curso');
        foreach ([$fin, $enCurso] as $x) {
            $this->delete("/duelos/{$x->id}");
            $this->assertNotNull(Duelo::find($x->id));
        }
    }

    public function test_acciones_exigen_metodo_correcto(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo();
        foreach (['iniciar', 'cancelar'] as $accion) {
            $this->get("/duelos/{$d->id}/$accion")->assertStatus(405);
        }
    }

    // -- Modelo y base de datos ----------------------------------------------------------
    public function test_restricciones_en_base_de_datos(): void
    {
        $p = $this->peleador();
        $base = ['fecha' => '2030-01-01', 'hora' => '10:00', 'arena' => 'a', 'ronda' => 'b'];
        foreach ([['peleador_1_id' => $p->id, 'peleador_2_id' => $p->id, 'estado' => 'programado'], ['peleador_1_id' => $p->id, 'peleador_2_id' => $this->goku->id, 'estado' => 'inventado']] as $fila) {
            try {
                \DB::table('duelos')->insert($fila + $base);
                $this->fail('La base de datos debió rechazar el duelo');
            } catch (QueryException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_zona_horaria_ciudad_de_mexico(): void
    {
        $this->assertSame('America/Mexico_City', config('app.timezone'));
        $d = $this->duelo(extra: ['fecha' => '2030-06-01', 'hora' => '18:30']);
        $this->assertSame(-6 * 3600, $d->inicio()->getOffset());
        $this->assertSame(18, $d->inicio()->hour);
    }
}
