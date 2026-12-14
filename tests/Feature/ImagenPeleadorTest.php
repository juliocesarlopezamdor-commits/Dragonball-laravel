<?php

namespace Tests\Feature;

use App\Models\Peleador;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImagenPeleadorTest extends TestCase
{
    private string $dir;

    private array $datos = [
        'nombre' => 'Son Goku', 'alias' => 'Kakarotto', 'procedencia' => 'Universo 7', 'raza' => 'Saiyajin', 'edad' => 37,
        'categoria' => 'libre', 'experiencia' => 'maestro', 'estado' => 'activo',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        // Las imágenes de prueba se guardan en una carpeta temporal, nunca en public/
        $this->dir = sys_get_temp_dir().'/torneo-img-'.uniqid();
        config(['torneo.ruta_imagenes' => $this->dir]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    public function test_sin_imagen_se_muestra_retrato_ilustrado(): void
    {
        $this->actingAs($this->admin())->post('/peleadores', $this->datos);
        $p = Peleador::firstWhere('alias', 'Kakarotto');
        $this->assertNull($p->imagen);
        $this->get("/peleadores/{$p->id}")->assertOk()->assertSee('Ilustración de Son Goku', false);
    }

    public function test_subir_imagen_valida_la_guarda_y_la_muestra(): void
    {
        $this->actingAs($this->admin())->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('goku.png', 300, 300)])->assertSessionHasNoErrors();
        $p = Peleador::firstWhere('alias', 'Kakarotto');
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $p->imagen);
        $this->assertFileExists($this->dir.'/'.$p->imagen);
        $this->get("/peleadores/{$p->id}")->assertSee('Retrato de Son Goku', false)->assertSee('uploads/peleadores/'.$p->imagen, false);
    }

    public function test_rechaza_archivos_que_no_son_imagen_permitida(): void
    {
        $this->actingAs($this->admin());
        $casos = [
            'pdf' => UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'),
            'svg' => UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'php disfrazado' => UploadedFile::fake()->createWithContent('shell.png', '<?php echo 1;'),
            'gif' => UploadedFile::fake()->image('a.gif', 200, 200),
        ];
        foreach ($casos as $nombre => $archivo) {
            $this->post('/peleadores', $this->datos + ['imagen' => $archivo])->assertSessionHasErrors('imagen');
        }
        $this->assertSame(0, Peleador::count());
        $this->assertSame([], glob($this->dir.'/*') ?: []);
    }

    public function test_rechaza_imagen_pesada_o_diminuta(): void
    {
        $this->actingAs($this->admin());
        $this->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('g.jpg', 400, 400)->size(3000)])->assertSessionHasErrors('imagen');
        $this->assertStringContainsString('2 MB', $this->errorDe('imagen'));
        $this->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('p.jpg', 40, 40)])->assertSessionHasErrors('imagen');
        $this->assertStringContainsString('100×100', $this->errorDe('imagen'));
    }

    public function test_reemplazar_y_quitar_imagen_borra_el_archivo_anterior(): void
    {
        $this->actingAs($this->admin())->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('a.jpg', 200, 200)]);
        $p = Peleador::firstWhere('alias', 'Kakarotto');
        $vieja = $p->imagen;

        $this->put("/peleadores/{$p->id}", $this->datos + ['imagen' => UploadedFile::fake()->image('b.webp', 200, 200)])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertNotSame($vieja, $p->imagen);
        $this->assertFileDoesNotExist($this->dir.'/'.$vieja);
        $this->assertFileExists($this->dir.'/'.$p->imagen);

        // Editar sin subir nada conserva la imagen
        $this->put("/peleadores/{$p->id}", $this->datos);
        $this->assertSame($p->imagen, $p->fresh()->imagen);

        $actual = $p->imagen;
        $this->put("/peleadores/{$p->id}", $this->datos + ['quitar_imagen' => '1']);
        $this->assertNull($p->fresh()->imagen);
        $this->assertFileDoesNotExist($this->dir.'/'.$actual);
    }

    public function test_eliminar_peleador_borra_su_imagen(): void
    {
        $this->actingAs($this->admin())->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('a.png', 200, 200)]);
        $p = Peleador::firstWhere('alias', 'Kakarotto');
        $archivo = $this->dir.'/'.$p->imagen;
        $this->assertFileExists($archivo);
        $this->delete("/peleadores/{$p->id}");
        $this->assertFileDoesNotExist($archivo);
    }

    public function test_usuario_normal_no_puede_subir_imagenes(): void
    {
        $this->actingAs($this->usuario())->post('/peleadores', $this->datos + ['imagen' => UploadedFile::fake()->image('a.png', 200, 200)])->assertForbidden();
        $this->assertSame([], glob($this->dir.'/*') ?: []);
    }

    public function test_personajes_de_demo_traen_su_imagen_incluida_sin_red(): void
    {
        \Illuminate\Support\Facades\Http::fake();   // cualquier petición a la red sería un error
        $this->artisan('torneo:cargar-demo');
        $this->assertSame(6, Peleador::whereNotNull('imagen')->count());
        $this->assertSame('personajes/krilin.webp', Peleador::firstWhere('nombre', 'Krilin')->imagen);
        $this->assertSame('personajes/goku.webp', Peleador::firstWhere('nombre', 'Son Goku')->imagen);
        $this->actingAs($this->admin())->get('/peleadores')->assertOk()->assertSee('img/personajes/vegeta.webp', false)->assertSee('Retrato de Piccolo', false);
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_retratos_ilustrados_aleatorios_son_estables(): void
    {
        $a = \App\Support\Retrato::perfil(new Peleador(['nombre' => 'Zarbon', 'alias' => 'Z', 'raza' => 'Alien']));
        $b = \App\Support\Retrato::perfil(new Peleador(['nombre' => 'Zarbon', 'alias' => 'Z', 'raza' => 'Alien']));
        $this->assertSame($a, $b);
    }
}
