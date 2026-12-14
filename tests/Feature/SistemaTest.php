<?php

namespace Tests\Feature;

use App\Http\Controllers\InicioController;
use App\Models\Duelo;
use App\Models\Peleador;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SistemaTest extends TestCase
{
    public function test_inicio_publico(): void
    {
        $this->get('/')->assertOk()->assertSee('Ver peleadores')->assertSee('Iniciar sesión');
    }

    public function test_dashboard_estadisticas_reales_y_se_actualizan(): void
    {
        $this->actingAs($this->admin());
        $s = $this->get('/panel')->assertOk()->viewData('stats');
        $this->assertSame([0, 0, 0], [$s['total_peleadores'], $s['duelos_programados'], $s['total_resultados']]);

        $this->peleador('A');
        $this->peleador('C', ['estado' => 'inactivo']);
        $this->duelo(dias: 3);
        $this->duelo(estado: 'en_curso');
        $this->duelo(estado: 'cancelado');
        $this->resultado();
        $r = $this->get('/panel');
        $s = $r->viewData('stats');
        $this->assertSame(Peleador::count(), $s['total_peleadores']);
        $this->assertSame(Peleador::count() - 1, $s['peleadores_activos']);
        $this->assertSame([1, 1, 1, 1, 1], [$s['duelos_programados'], $s['duelos_en_curso'], $s['duelos_finalizados'], $s['duelos_cancelados'], $s['total_resultados']]);
        $this->assertCount(1, $r->viewData('proximos'));
        $this->assertCount(1, $r->viewData('ultimosResultados'));

        Duelo::where('estado', 'programado')->update(['estado' => 'cancelado']); // la siguiente consulta refleja el cambio
        $s = InicioController::estadisticas();
        $this->assertSame([0, 2], [$s['duelos_programados'], $s['duelos_cancelados']]);
    }

    public function test_404_personalizado_conserva_sesion(): void
    {
        $this->actingAs($this->usuario())->get('/no-existe/')->assertNotFound()->assertSee('Esta página no existe')->assertSee('Salir');
    }

    public function test_403_personalizado(): void
    {
        $this->actingAs($this->usuario())->get('/panel')->assertForbidden()->assertSee('Acceso denegado')->assertSee('permisos de administrador');
    }

    public function test_500_sin_fuga_de_informacion(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_boom', fn () => throw new \Exception('secreto interno'));
        $this->get('/_boom')->assertStatus(500)->assertSee('Error interno')->assertDontSee('secreto interno');
    }

    public function test_cabeceras_y_cookies(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertTrue(config('hashing.bcrypt.rounds') >= 4);
        $r = $this->get('/');
        $this->assertSame('DENY', $r->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->assertSame('same-origin', $r->headers->get('Referrer-Policy'));
    }

    public function test_xss_en_datos_se_escapa(): void
    {
        $this->actingAs($this->usuario());
        $p = $this->peleador('"><img src=x onerror=alert(1)>', ['alias' => 'xss']);
        $d = $this->duelo($p, $this->peleador('Otro'), 'programado', 1, null, ['arena' => '<b>arena</b>']);
        foreach (['/peleadores', "/peleadores/{$p->id}", '/duelos', "/duelos/{$d->id}"] as $url) {
            $this->get($url)->assertDontSee('<img src=x', false)->assertDontSee('<b>arena</b>', false);
        }
    }

    public function test_contrasena_nunca_en_texto_plano(): void
    {
        $this->assertStringNotContainsString(self::PASS, $this->usuario()->password);
    }

    public function test_open_redirect_en_acciones(): void
    {
        $p = $this->peleador();
        $r = $this->actingAs($this->admin())->post("/peleadores/{$p->id}/baja", ['next' => 'https://evil.example']);
        $r->assertRedirect("/peleadores/{$p->id}");
        $r = $this->post("/peleadores/{$p->id}/reactivar", ['next' => '//evil.example']);
        $r->assertRedirect("/peleadores/{$p->id}");
    }

    public function test_csrf_activo_en_formularios(): void
    {
        $this->get('/cuentas/iniciar-sesion')->assertSee('name="_token"', false);
        $this->actingAs($this->usuario())->get('/peleadores')->assertDontSee('_token_ausente');
    }
}
