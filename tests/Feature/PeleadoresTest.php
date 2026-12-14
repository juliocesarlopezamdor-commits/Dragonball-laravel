<?php

namespace Tests\Feature;

use App\Models\Peleador;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class PeleadoresTest extends TestCase
{
    private array $datos = [
        'nombre' => 'Son Goku', 'alias' => 'Kakarotto', 'procedencia' => 'Universo 7', 'raza' => 'Saiyajin', 'edad' => 37,
        'categoria' => 'libre', 'experiencia' => 'maestro', 'estado' => 'activo',
    ];

    public function test_crear_peleador_valido_persiste(): void
    {
        $this->actingAs($this->admin())->post('/peleadores', $this->datos);
        $p = Peleador::firstWhere('alias', 'Kakarotto');
        $this->assertNotNull($p);
        $this->assertSame([37, 'libre'], [$p->edad, $p->categoria->value]);
        $this->get("/peleadores/{$p->id}")->assertOk()->assertSee('Son Goku');
    }

    public function test_datos_incompletos(): void
    {
        $r = $this->actingAs($this->admin())->post('/peleadores', ['nombre' => '   ', 'alias' => '']);
        $r->assertSessionHasErrors(['nombre', 'alias', 'procedencia', 'raza', 'edad', 'categoria', 'experiencia', 'estado']);
        $this->assertSame('El nombre del peleador es obligatorio.', session('errors')->first('nombre'));
        $this->assertSame(0, Peleador::count());
    }

    public function test_edad_invalida(): void
    {
        $this->actingAs($this->admin());
        foreach ([['0', 'mayor que cero'], ['-5', 'mayor que cero'], ['abc', 'número entero'], ['3.5', 'número entero']] as [$edad, $msg]) {
            $this->post('/peleadores', [...$this->datos, 'edad' => $edad])->assertSessionHasErrors('edad');
            $this->assertStringContainsString($msg, session('errors')->first('edad'));
        }
        $this->assertSame(0, Peleador::count());
    }

    public function test_catalogos_fuera_de_rango(): void
    {
        $this->actingAs($this->admin());
        foreach (['categoria', 'experiencia', 'estado'] as $campo) {
            $this->post('/peleadores', [...$this->datos, $campo => 'inventado'])->assertSessionHasErrors($campo);
        }
        $this->assertSame(0, Peleador::count());
    }

    public function test_alias_duplicado_sin_distinguir_mayusculas(): void
    {
        $this->peleador(extra: []);
        Peleador::query()->update(['alias' => 'Kakarotto']);
        $this->actingAs($this->admin())->post('/peleadores', [...$this->datos, 'alias' => 'KAKAROTTO'])
            ->assertSessionHasErrors(['alias' => 'Ya existe un peleador con ese alias.']);
    }

    public function test_formulario_conserva_valores_al_fallar(): void
    {
        $this->actingAs($this->admin())->from('/peleadores/nuevo')->post('/peleadores', [...$this->datos, 'edad' => '0'])
            ->assertRedirect('/peleadores/nuevo');
        $this->get('/peleadores/nuevo')->assertSee('value="Son Goku"', false)->assertSee('value="Kakarotto"', false);
    }

    public function test_editar_peleador_y_reflejo_en_duelos(): void
    {
        $this->actingAs($this->admin());
        $d = $this->duelo($this->peleador('Vegeta'), $this->peleador('Goku'));
        $p = $d->peleador1;
        $this->put("/peleadores/{$p->id}", [...$this->datos, 'nombre' => 'Vegeta IV', 'alias' => $p->alias, 'edad' => 40])
            ->assertRedirect("/peleadores/{$p->id}");
        $this->assertSame([40, 'Vegeta IV'], [$p->fresh()->edad, $p->fresh()->nombre]);
        $this->get("/duelos/{$d->id}")->assertSee('Vegeta IV');
    }

    public function test_dar_de_baja_conserva_registro_y_reactivar(): void
    {
        $this->actingAs($this->admin());
        $p = $this->peleador('Krilin');
        $this->post("/peleadores/{$p->id}/baja")->assertRedirect();
        $this->assertSame('inactivo', $p->fresh()->estado->value);
        $this->post("/peleadores/{$p->id}/reactivar");
        $this->assertSame('activo', $p->fresh()->estado->value);
    }

    public function test_eliminar_sin_duelos(): void
    {
        $p = $this->peleador('Yamcha');
        $this->actingAs($this->admin())->delete("/peleadores/{$p->id}")->assertRedirect('/peleadores');
        $this->assertNull(Peleador::find($p->id));
    }

    public function test_no_elimina_peleador_con_duelos(): void
    {
        $d = $this->duelo();
        $this->actingAs($this->admin())->delete("/peleadores/{$d->peleador_1_id}")->assertRedirect("/peleadores/{$d->peleador_1_id}");
        $this->assertStringContainsString('Dar de baja', session('error'));
        $this->assertNotNull(Peleador::find($d->peleador_1_id));
    }

    public function test_proteccion_en_base_de_datos(): void
    {
        $d = $this->duelo();
        $this->expectException(QueryException::class);
        \DB::table('peleadores')->where('id', $d->peleador_1_id)->delete(); // FK RESTRICT
    }

    public function test_metodos_http_incorrectos_y_404(): void
    {
        $this->actingAs($this->admin());
        $p = $this->peleador();
        $this->get("/peleadores/{$p->id}/baja")->assertStatus(405);
        $this->get('/peleadores/9999')->assertNotFound();
        $this->delete('/peleadores/9999')->assertNotFound();
    }

    // -- Consulta ------------------------------------------------------------------
    private function nombres(array $q = []): array
    {
        $r = $this->get('/peleadores?'.http_build_query($q))->assertOk();

        return $r->viewData('peleadores')->pluck('nombre')->all();
    }

    private function sembrar(): void
    {
        $this->peleador('Son Goku', ['alias' => 'Kakarotto', 'raza' => 'Saiyajin', 'categoria' => 'libre', 'experiencia' => 'maestro', 'edad' => 37]);
        $this->peleador('Piccolo', ['alias' => 'Rey Piccolo', 'raza' => 'Namekiano', 'categoria' => 'pesado', 'experiencia' => 'avanzado', 'edad' => 45]);
        $this->peleador('Krilin', ['alias' => 'Monje', 'raza' => 'Humano', 'categoria' => 'ligero', 'experiencia' => 'intermedio', 'estado' => 'inactivo', 'edad' => 38]);
        $this->actingAs($this->usuario());
    }

    public function test_listado_busqueda_y_filtros(): void
    {
        $this->sembrar();
        $this->assertCount(3, $this->nombres());
        $this->assertSame(['Son Goku'], $this->nombres(['q' => 'kakar']));
        $this->assertSame(['Piccolo'], $this->nombres(['q' => 'piccolo']));
        $this->assertSame([], $this->nombres(['q' => 'zzz']));
        $this->assertSame(['Piccolo'], $this->nombres(['raza' => 'Namekiano']));
        $this->assertSame(['Krilin'], $this->nombres(['categoria' => 'ligero']));
        $this->assertSame(['Son Goku'], $this->nombres(['experiencia' => 'maestro']));
        $this->assertSame(['Krilin'], $this->nombres(['estado' => 'inactivo']));
        $this->assertSame(['Piccolo'], $this->nombres(['estado' => 'activo', 'categoria' => 'pesado']));
    }

    public function test_ordenamiento_y_filtros_invalidos(): void
    {
        $this->sembrar();
        $this->assertSame(['Son Goku', 'Piccolo', 'Krilin'], $this->nombres(['orden' => '-nombre']));
        $this->assertSame(['Piccolo', 'Krilin', 'Son Goku'], $this->nombres(['orden' => '-edad']));
        $this->assertCount(3, $this->nombres(['categoria' => 'inventada', 'orden' => '; DROP TABLE']));
    }

    public function test_paginacion(): void
    {
        $this->actingAs($this->usuario());
        for ($i = 0; $i < 15; $i++) {
            $this->peleador(sprintf('Extra %02d', $i));
        }
        $this->assertCount(10, $this->nombres());
        $this->assertCount(5, $this->nombres(['page' => 2]));
    }

    public function test_busqueda_resiste_inyeccion_sql_y_xss(): void
    {
        $this->actingAs($this->usuario());
        $this->peleador('<script>alert(1)</script>', ['alias' => 'xss']);
        $this->assertSame([], $this->nombres(['q' => "' OR 1=1 --"]));
        $this->get('/peleadores?q=script')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_detalle_con_estadisticas_reales(): void
    {
        $goku = $this->peleador('Goku');
        $vegeta = $this->peleador('Vegeta');
        $this->resultado($this->duelo($goku, $vegeta, 'en_curso'), $goku);
        $this->resultado($this->duelo($goku, $vegeta, 'en_curso', 3), $vegeta);
        $this->duelo($goku, $vegeta, 'programado', 5); // no cuenta
        $this->assertSame(['disputados' => 2, 'victorias' => 1, 'derrotas' => 1], $goku->estadisticas());
        $this->actingAs($this->usuario())->get("/peleadores/{$goku->id}")->assertOk()->assertViewHas('stats', $goku->estadisticas());
        $this->assertSame(['disputados' => 0, 'victorias' => 0, 'derrotas' => 0], $this->peleador()->estadisticas());
    }

    public function test_demo_idempotente(): void
    {
        $this->artisan('torneo:cargar-demo')->assertSuccessful();
        $this->artisan('torneo:cargar-demo')->assertSuccessful();
        $this->assertSame(6, Peleador::count());
        $this->assertTrue(Peleador::where('nombre', 'like', '%Vegeta%')->exists());
    }

    public function test_restricciones_en_base_de_datos(): void
    {
        $this->peleador(extra: ['alias' => 'Uno']);
        foreach ([['alias' => 'UNO'], ['alias' => 'Dos', 'edad' => 0], ['alias' => 'Tres', 'categoria' => 'x']] as $extra) {
            try {
                \DB::table('peleadores')->insert($extra + ['nombre' => 'X', 'procedencia' => 'a', 'raza' => 'b', 'edad' => 1,
                    'categoria' => 'libre', 'experiencia' => 'maestro', 'estado' => 'activo']);
                $this->fail('La base de datos debió rechazar '.json_encode($extra));
            } catch (QueryException) {
                $this->assertTrue(true);
            }
        }
    }
}
