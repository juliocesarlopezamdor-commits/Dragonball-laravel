<?php

namespace Tests\Feature;

use App\Models\Peleador;
use App\Services\PersonajesApi;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonajesApiTest extends TestCase
{
    private string $dir;

    private array $datos = [
        'nombre' => 'Bulma', 'alias' => 'Genio de Capsule Corp', 'procedencia' => 'Universo 7 (Tierra)', 'raza' => 'Humano', 'edad' => 40,
        'categoria' => 'ligero', 'experiencia' => 'intermedio', 'estado' => 'activo',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/torneo-api-'.uniqid();
        config(['torneo.ruta_imagenes' => $this->dir, 'torneo.api_personajes.activa' => true]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function webp(): string
    {
        ob_start();
        imagewebp(imagecreatetruecolor(120, 160));

        return ob_get_clean();
    }

    private function lista(array $extra = []): array
    {
        $base = [
            ['id' => 1, 'name' => 'Goku', 'race' => 'Saiyan', 'image' => 'https://dragonball-api.com/characters/goku_normal.webp', 'description' => 'Nació en el planeta Vegeta y creció en la Tierra', 'affiliation' => 'Z Fighter'],
            ['id' => 4, 'name' => 'Bulma', 'race' => 'Human', 'image' => 'https://dragonball-api.com/characters/bulma.webp', 'description' => 'Científica de la Tierra', 'affiliation' => 'Z Fighter'],
            ['id' => 11, 'name' => 'Krillin', 'race' => 'Human', 'image' => 'https://dragonball-api.com/characters/Krilin_Universo7.webp', 'description' => '', 'affiliation' => 'Z Fighter'],
            ['id' => 21, 'name' => 'Android 17', 'race' => 'Android', 'image' => 'https://dragonball-api.com/characters/a17.webp', 'description' => '', 'affiliation' => 'Z Fighter'],
            ['id' => 22, 'name' => 'Android 18', 'race' => 'Android', 'image' => 'https://dragonball-api.com/characters/a18.webp', 'description' => '', 'affiliation' => 'Z Fighter'],
            ['id' => 30, 'name' => 'Master Roshi', 'race' => 'Human', 'image' => 'https://dragonball-api.com/characters/roshi.webp', 'description' => '', 'affiliation' => 'Z Fighter'],
        ];

        return ['items' => [...$base, ...$extra], 'meta' => ['totalItems' => 6]];
    }

    private function fakeApi(?array $lista = null, ?string $cuerpoImagen = null): void
    {
        Http::fake([
            'dragonball-api.com/api/characters*' => Http::response($lista ?? $this->lista()),
            'dragonball-api.com/characters/*' => Http::response($cuerpoImagen ?? $this->webp(), 200, ['Content-Type' => 'image/webp']),
        ]);
    }

    public function test_al_registrar_busca_en_la_api_y_descarga_la_imagen(): void
    {
        $this->fakeApi();
        $r = $this->actingAs($this->admin())->post('/peleadores', $this->datos);
        $p = Peleador::firstWhere('nombre', 'Bulma');
        $this->assertMatchesRegularExpression('/^api-[a-f0-9-]{36}\.webp$/', $p->imagen);
        $this->assertFileExists($this->dir.'/'.$p->imagen);
        $r->assertRedirect("/peleadores/{$p->id}")->assertSessionHas('info');
        $this->assertStringContainsString('Bulma', session('info'));
        $this->get("/peleadores/{$p->id}")->assertSee('retrato--arte', false)->assertSee('uploads/peleadores/'.$p->imagen, false);
    }

    public function test_una_imagen_subida_por_el_admin_tiene_prioridad_y_no_consulta_la_api(): void
    {
        Http::fake();
        $this->actingAs($this->admin())->post('/peleadores', $this->datos + ['imagen' => \Illuminate\Http\UploadedFile::fake()->image('b.png', 200, 200)]);
        Http::assertNothingSent();
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', Peleador::firstWhere('nombre', 'Bulma')->imagen);
    }

    public function test_si_la_api_no_responde_el_peleador_se_registra_igual(): void
    {
        Http::fake(['*' => Http::response('error', 500)]);
        $this->actingAs($this->admin())->post('/peleadores', $this->datos)->assertSessionHasNoErrors();
        $p = Peleador::firstWhere('nombre', 'Bulma');
        $this->assertNotNull($p);
        $this->assertNull($p->imagen);
        $this->get("/peleadores/{$p->id}")->assertOk()->assertSee('Ilustración de Bulma', false);
    }

    public function test_si_no_hay_coincidencia_se_informa_y_se_usa_el_retrato_ilustrado(): void
    {
        $this->fakeApi();
        $r = $this->actingAs($this->admin())->post('/peleadores', [...$this->datos, 'nombre' => 'Zxcvb Inventado', 'alias' => 'Nadie']);
        $this->assertNull(Peleador::firstWhere('alias', 'Nadie')->imagen);
        $this->assertStringContainsString('No se encontró', session('info'));
    }

    public function test_emparejamiento_por_nombre_alias_raza_y_sinonimos(): void
    {
        $this->fakeApi();
        $api = app(PersonajesApi::class);
        $nombre = fn (array $d) => $api->buscar($d)['name'] ?? null;
        $this->assertSame('Goku', $nombre(['nombre' => 'Son Goku', 'alias' => 'Kakarotto', 'raza' => 'Saiyajin']));
        $this->assertSame('Goku', $nombre(['nombre' => 'Kakarotto', 'alias' => '', 'raza' => '']));
        $this->assertSame('Krillin', $nombre(['nombre' => 'Krilin', 'alias' => 'Monje de Orin', 'raza' => 'Humano']));
        $this->assertSame('Master Roshi', $nombre(['nombre' => 'Roshi', 'alias' => '', 'raza' => 'Humano']));
        $this->assertSame('Android 17', $nombre(['nombre' => 'Androide 17', 'alias' => '', 'raza' => 'Androide']));
        $this->assertNull($nombre(['nombre' => 'Android', 'alias' => '', 'raza' => 'Androide']), 'una coincidencia parcial ambigua no debe asignar imagen');
        $this->assertNull($nombre(['nombre' => 'Desconocido', 'alias' => 'Sombra', 'raza' => 'Humano']));
        $this->assertNull($nombre(['nombre' => '', 'alias' => '', 'raza' => '']));
    }

    public function test_solo_se_descargan_imagenes_https_del_host_permitido(): void
    {
        $lista = $this->lista();
        $lista['items'][1]['image'] = 'https://evil.example.com/bulma.webp';
        $this->fakeApi($lista);
        $this->actingAs($this->admin())->post('/peleadores', $this->datos);
        $this->assertNull(Peleador::firstWhere('nombre', 'Bulma')->imagen);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'evil.example.com'));

        $api = app(PersonajesApi::class);
        foreach (['http://dragonball-api.com/x.webp', 'https://dragonball-api.com:8443/x.webp', 'https://dragonball-api.com.evil.test/x.webp', 'file:///etc/passwd'] as $url) {
            $this->assertNull($api->descargar($url), $url);
        }
    }

    public function test_se_rechaza_una_descarga_que_no_es_imagen(): void
    {
        $this->fakeApi(null, '<html><script>alert(1)</script></html>');
        $this->actingAs($this->admin())->post('/peleadores', $this->datos);
        $this->assertNull(Peleador::firstWhere('nombre', 'Bulma')->imagen);
        $this->assertSame([], glob($this->dir.'/*') ?: []);
    }

    public function test_boton_manual_y_comando_para_peleadores_ya_registrados(): void
    {
        $p = Peleador::create([...$this->datos, 'imagen' => null]);
        $this->fakeApi();
        $this->actingAs($this->usuario())->post("/peleadores/{$p->id}/imagen-api")->assertForbidden();
        $this->actingAs($this->admin())->post("/peleadores/{$p->id}/imagen-api")->assertRedirect("/peleadores/{$p->id}")->assertSessionHas('success');
        $this->assertStringStartsWith('api-', $p->fresh()->imagen);

        $q = Peleador::create([...$this->datos, 'nombre' => 'Krilin', 'alias' => 'Monje', 'imagen' => null]);
        $this->artisan('torneo:imagenes-api')->assertSuccessful();
        $this->assertNotNull($q->fresh()->imagen);
    }

    public function test_editar_un_peleador_sin_imagen_intenta_asignarla_pero_respeta_quitar_imagen(): void
    {
        $p = Peleador::create([...$this->datos, 'imagen' => null]);
        $this->fakeApi();
        $this->actingAs($this->admin())->put("/peleadores/{$p->id}", [...$this->datos, 'quitar_imagen' => '1']);
        $this->assertNull($p->fresh()->imagen);
        $this->put("/peleadores/{$p->id}", $this->datos);
        $this->assertStringStartsWith('api-', $p->fresh()->imagen);
    }
}
