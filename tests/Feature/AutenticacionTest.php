<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    private function datos(array $extra = []): array
    {
        return $extra + ['nombre' => 'Bulma Brief', 'email' => 'bulma@example.com', 'password' => self::PASS, 'password_confirmation' => self::PASS];
    }

    public function test_registro_correcto_guarda_usuario_normal_con_hash(): void
    {
        $this->post('/cuentas/registro', $this->datos())->assertRedirect('/');
        $u = User::where('email', 'bulma@example.com')->firstOrFail();
        $this->assertSame('Bulma Brief', $u->nombre);
        $this->assertFalse($u->esAdministrador());
        $this->assertNotSame(self::PASS, $u->password);
        $this->assertStringStartsWith('$2y$', $u->password);
        $this->assertTrue(Hash::check(self::PASS, $u->password));
        $this->assertAuthenticatedAs($u); // inicia sesión al registrarse
    }

    public function test_no_se_puede_elevar_privilegios_por_post(): void
    {
        $this->post('/cuentas/registro', $this->datos(['is_admin' => 1, 'is_active' => 1]));
        $this->assertFalse(User::firstWhere('email', 'bulma@example.com')->is_admin);
    }

    public function test_correo_duplicado_sin_importar_mayusculas(): void
    {
        $this->usuario('bulma@example.com');
        $this->from('/cuentas/registro')->post('/cuentas/registro', $this->datos(['email' => 'BULMA@example.com']))
            ->assertSessionHasErrors(['email' => 'Ya existe una cuenta registrada con este correo electrónico.']);
        $this->assertSame(1, User::count());
    }

    public function test_contrasenas_invalidas(): void
    {
        foreach ([['corta1', 'demasiado corta'], ['12345678', 'totalmente numérica'], ['password', 'muy común'], ['bulma@example.com', 'se parece']] as [$pwd, $msg]) {
            $r = $this->post('/cuentas/registro', $this->datos(['password' => $pwd, 'password_confirmation' => $pwd]));
            $r->assertSessionHasErrors('password');
            $this->assertStringContainsString($msg, implode(' ', session('errors')->get('password')));
        }
        $this->assertSame(0, User::count());
    }

    public function test_confirmacion_distinta_y_campos_obligatorios(): void
    {
        $this->post('/cuentas/registro', $this->datos(['password_confirmation' => 'Otra#Clave2026']))
            ->assertSessionHasErrors(['password' => 'Las contraseñas no coinciden.']);
        $this->post('/cuentas/registro', $this->datos(['nombre' => '   ', 'email' => 'no-es-correo']))
            ->assertSessionHasErrors(['nombre' => 'El nombre es obligatorio.', 'email' => 'Ingresa un correo electrónico válido.']);
        $this->assertSame(0, User::count());
    }

    public function test_login_con_correo_y_contrasena(): void
    {
        $u = $this->usuario('goku@example.com', 'Goku');
        $this->post('/cuentas/iniciar-sesion', ['email' => 'GOKU@Example.com', 'password' => self::PASS])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
    }

    public function test_admin_va_al_dashboard(): void
    {
        $this->usuario('adm@example.com', 'Adm', true);
        $this->post('/cuentas/iniciar-sesion', ['email' => 'adm@example.com', 'password' => self::PASS])->assertRedirect('/panel');
    }

    public function test_credenciales_incorrectas(): void
    {
        $this->usuario('goku@example.com');
        $this->from('/cuentas/iniciar-sesion')->post('/cuentas/iniciar-sesion', ['email' => 'goku@example.com', 'password' => 'mala'])
            ->assertSessionHasErrors('email')->assertRedirect('/cuentas/iniciar-sesion');
        $this->assertGuest();
        $this->assertStringContainsString('Correo o contraseña incorrectos', session('errors')->first('email'));
    }

    public function test_cuenta_desactivada_no_entra(): void
    {
        $u = $this->usuario('goku@example.com');
        $u->forceFill(['is_active' => false])->save();
        $this->post('/cuentas/iniciar-sesion', ['email' => 'goku@example.com', 'password' => self::PASS])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_bloqueo_tras_cinco_intentos_fallidos(): void
    {
        $this->usuario('goku@example.com');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/cuentas/iniciar-sesion', ['email' => 'goku@example.com', 'password' => 'mala']);
        }
        $this->post('/cuentas/iniciar-sesion', ['email' => 'goku@example.com', 'password' => self::PASS]);
        $this->assertGuest(); // incluso con la contraseña correcta
        $this->assertStringContainsString('Demasiados intentos', $this->errorDe('email'));
    }

    public function test_logout_solo_post_y_destruye_sesion(): void
    {
        $this->actingAs($this->usuario())->get('/cuentas/cerrar-sesion')->assertStatus(405);
        $this->assertAuthenticated();
        $this->post('/cuentas/cerrar-sesion')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_paginas_privadas_tras_logout(): void
    {
        $this->actingAs($this->usuario())->post('/cuentas/cerrar-sesion');
        $this->get('/peleadores')->assertRedirect('/cuentas/iniciar-sesion');
    }

    public function test_usuario_autenticado_no_ve_login_ni_registro(): void
    {
        $this->actingAs($this->usuario())->get('/cuentas/iniciar-sesion')->assertRedirect('/');
    }
}
