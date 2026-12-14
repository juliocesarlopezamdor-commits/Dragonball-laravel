<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    private const ADMIN_GET = ['/panel', '/peleadores/nuevo', '/duelos/nuevo', '/resultados/nuevo'];

    public function test_anonimo_es_redirigido_a_login(): void
    {
        foreach ([...self::ADMIN_GET, '/peleadores', '/duelos', '/resultados', '/cuentas/perfil'] as $ruta) {
            $this->get($ruta)->assertRedirect('/cuentas/iniciar-sesion');
        }
    }

    public function test_usuario_normal_recibe_403_en_urls_administrativas(): void
    {
        $this->actingAs($this->usuario());
        foreach (self::ADMIN_GET as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
    }

    public function test_usuario_normal_no_puede_ejecutar_acciones(): void
    {
        $this->actingAs($this->usuario());
        $p = $this->peleador('Goku');
        $d = $this->duelo();
        $this->post("/peleadores/{$p->id}/baja")->assertForbidden();
        $this->delete("/peleadores/{$p->id}")->assertForbidden();
        $this->post("/duelos/{$d->id}/iniciar")->assertForbidden();
        $this->post("/duelos/{$d->id}/cancelar")->assertForbidden();
        $this->delete("/duelos/{$d->id}")->assertForbidden();
        $this->post('/peleadores', ['nombre' => 'X'])->assertForbidden();
        $this->post('/resultados', [])->assertForbidden();
        $this->assertSame('activo', $p->fresh()->estado->value);
        $this->assertSame('programado', $d->fresh()->estado->value);
    }

    public function test_usuario_normal_consulta_sin_botones_admin(): void
    {
        $this->peleador('Goku');
        $r = $this->actingAs($this->usuario())->get('/peleadores');
        $r->assertOk()->assertDontSee('/peleadores/nuevo')->assertDontSee('Dar de baja');
    }

    public function test_administrador_accede(): void
    {
        $this->actingAs($this->admin());
        foreach (self::ADMIN_GET as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_cuenta_desactivada_con_sesion_abierta_es_expulsada(): void
    {
        $a = $this->admin();
        $this->actingAs($a);
        $a->forceFill(['is_active' => false])->save();
        $this->get('/panel')->assertRedirect('/cuentas/iniciar-sesion');
        $this->assertGuest();
    }

    public function test_perfil(): void
    {
        $u = $this->usuario();
        $this->actingAs($u)->get('/cuentas/perfil')->assertOk()->assertSee($u->email);
        $this->post('/cuentas/perfil', ['nombre' => 'Nuevo Nombre'])->assertRedirect('/cuentas/perfil');
        $this->assertSame('Nuevo Nombre', $u->fresh()->nombre);
    }

    public function test_comando_crear_admin(): void
    {
        $this->artisan('torneo:crear-admin', ['email' => 'Root@Example.com', 'nombre' => 'Root', '--password' => self::PASS])->assertSuccessful();
        $u = User::firstWhere('email', 'root@example.com');
        $this->assertTrue($u->esAdministrador());
        $this->artisan('torneo:crear-admin', ['email' => 'otro@example.com', 'nombre' => 'Otro', '--password' => '12345678'])->assertFailed();
        $this->assertNull(User::firstWhere('email', 'otro@example.com'));
    }
}
