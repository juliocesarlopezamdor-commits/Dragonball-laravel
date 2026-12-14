<?php

namespace App\Services;

use App\Models\Peleador;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Busca la imagen de un peleador en https://www.dragonball-api.com/api y la asigna.
 *
 * - El emparejamiento se hace en el servidor contra la lista completa de personajes (que se guarda en caché),
 *   así que los datos del peleador nunca se envían a la API.
 * - Los personajes de demostración tienen su imagen incluida en public/img/personajes, por lo que funcionan sin red.
 * - Solo se descargan imágenes https del host configurado, sin seguir redirecciones, con límite de tamaño y
 *   verificando el contenido real (WebP/PNG/JPEG).
 */
class PersonajesApi
{
    /** Imágenes incluidas en el proyecto, por nombre normalizado del personaje de la API. */
    public const INCLUIDAS = ['goku', 'vegeta', 'piccolo', 'gohan', 'krillin' => 'krilin', 'trunks'];

    private const SINONIMOS = [
        'krilin' => 'krillin', 'kuririn' => 'krillin', 'freeza' => 'freezer', 'frieza' => 'freezer', 'cell' => 'celula',
        'kakarotto' => 'goku', 'kakaroto' => 'goku', 'kakarot' => 'goku', 'majin boo' => 'majin buu', 'boo' => 'buu',
        'ten shin han' => 'tenshinhan', 'tien' => 'tenshinhan', 'roshi' => 'master roshi', 'kame sennin' => 'master roshi',
        'vegetta' => 'vegeta', 'picolo' => 'piccolo', 'son gohan' => 'gohan', 'son goku' => 'goku', 'bills' => 'bills',
        'beerus' => 'bills', 'androide' => 'android', 'celula' => 'celula', 'satan' => 'mr satan', 'hercule' => 'mr satan',
    ];

    private const RAZAS = [
        'saiyajin' => 'saiyan', 'saiyan' => 'saiyan', 'sayayin' => 'saiyan', 'namekiano' => 'namekian', 'namekian' => 'namekian',
        'humano' => 'human', 'human' => 'human', 'androide' => 'android', 'android' => 'android', 'dios' => 'god', 'angel' => 'angel',
        'majin' => 'majin', 'freezer' => 'frieza race', 'bio' => 'bio-android', 'jiren' => 'jiren race',
    ];

    private const IGNORAR = ['son', 'maestro', 'master', 'mr', 'dr', 'de', 'del', 'el', 'la', 'los', 'las', 'the', 'of', 'y'];

    public function activa(): bool
    {
        return (bool) config('torneo.api_personajes.activa');
    }

    // ---------------------------------------------------------------- lista de personajes

    /** @return list<array{id:int,name:string,race:string,image:?string,description:string,affiliation:string,incluida:?string}> */
    public function candidatos(): array
    {
        $api = $this->listaApi();
        if ($api === []) {
            // Sin red: se puede identificar al menos a los personajes que traen su imagen incluida.
            $api = [
                ['id' => 1, 'name' => 'Goku', 'race' => 'Saiyan'], ['id' => 2, 'name' => 'Vegeta', 'race' => 'Saiyan'],
                ['id' => 3, 'name' => 'Piccolo', 'race' => 'Namekian'], ['id' => 10, 'name' => 'Gohan', 'race' => 'Saiyan'],
                ['id' => 11, 'name' => 'Krillin', 'race' => 'Human'], ['id' => 16, 'name' => 'Trunks', 'race' => 'Saiyan'],
            ];
        }

        return array_map(function (array $c): array {
            $c += ['image' => null, 'description' => '', 'affiliation' => ''];
            $c['incluida'] = $this->imagenIncluida($c['name']);

            return $c;
        }, $api);
    }

    private function listaApi(): array
    {
        if (! $this->activa()) {
            return [];
        }

        return Cache::remember('dragonball-api.lista', now()->addHours(12), function () {
            if (Cache::has('dragonball-api.fallo')) {
                return [];
            }
            try {
                $r = Http::timeout(8)->acceptJson()->get(config('torneo.api_personajes.url'), ['limit' => 100]);
                $items = $r->json('items');
                if ($r->successful() && is_array($items) && $items !== []) {
                    return array_values(array_filter($items, fn ($i) => is_array($i) && is_string($i['name'] ?? null) && is_int($i['id'] ?? null)));
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo consultar la API de Dragon Ball', ['error' => $e->getMessage()]);
            }
            Cache::put('dragonball-api.fallo', true, now()->addMinutes(5));  // evita reintentar en cada petición

            return [];
        }) ?: tap([], fn () => Cache::forget('dragonball-api.lista'));
    }

    private function imagenIncluida(string $nombre): ?string
    {
        $clave = $this->normalizar($nombre);
        foreach (self::INCLUIDAS as $k => $archivo) {
            $api = is_int($k) ? $archivo : $k;
            if ($clave === $api && is_file(public_path("img/personajes/{$archivo}.webp"))) {
                return "personajes/{$archivo}.webp";
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- emparejamiento

    private function normalizar(?string $texto): string
    {
        $t = Str::of((string) $texto)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();

        return self::SINONIMOS[$t] ?? $t;
    }

    /** @return list<string> */
    private function palabras(?string $texto): array
    {
        $n = $this->normalizar($texto);
        $p = array_values(array_filter(explode(' ', $n), fn ($w) => $w !== '' && ! in_array($w, self::IGNORAR, true)));
        $p = array_map(fn ($w) => $this->normalizar($w), $p);

        return array_values(array_unique($p));
    }

    private function puntuarNombre(string $propio, string $api): int
    {
        $a = $this->palabras($propio);
        $b = $this->palabras($api);
        if ($a === [] || $b === []) {
            return 0;
        }
        if ($this->normalizar($propio) === $this->normalizar($api) || $a == $b) {
            return 100;
        }
        if (! array_diff($b, $a)) {          // «Son Gohan» contiene a «Gohan»
            return 80;
        }
        if (! array_diff($a, $b)) {          // «Roshi» está dentro de «Master Roshi»
            return 60;
        }

        return 0;
    }

    /**
     * @param  array{nombre?:?string,alias?:?string,raza?:?string,procedencia?:?string}  $d
     * @return array|null  el personaje de la API que mejor coincide, o null si no hay una coincidencia fiable
     */
    public function buscar(array $d): ?array
    {
        $raza = self::RAZAS[$this->normalizar($d['raza'] ?? '')] ?? self::RAZAS[$this->palabras($d['raza'] ?? '')[0] ?? ''] ?? null;
        $mejores = [];
        $tope = 0;
        foreach ($this->candidatos() as $c) {
            $base = max($this->puntuarNombre((string) ($d['nombre'] ?? ''), $c['name']), (int) ($this->puntuarNombre((string) ($d['alias'] ?? ''), $c['name']) * 0.7));
            if ($base < 50) {
                continue;
            }
            $score = $base;
            if ($raza && Str::contains($this->normalizar($c['race'] ?? ''), $raza)) {
                $score += 10;
            }
            $desc = $this->normalizar($c['description'] ?? '');
            foreach ($this->palabras($d['procedencia'] ?? '') as $w) {
                if (strlen($w) > 4 && str_contains($desc, $w)) {
                    $score += 2;
                }
            }
            $c['_score'] = $score;
            $c['_base'] = $base;
            $tope = max($tope, $score);
            $mejores[] = $c;
        }
        $mejores = array_values(array_filter($mejores, fn ($c) => $c['_score'] === $tope));
        if ($mejores === []) {
            return null;
        }
        // Una coincidencia parcial ambigua («Android» frente a Android 17/18/19…) no es fiable
        if (count($mejores) > 1 && $mejores[0]['_base'] < 80) {
            return null;
        }

        return $mejores[0];
    }

    // ---------------------------------------------------------------- asignación

    /**
     * Devuelve ['imagen' => archivo, 'personaje' => nombre] para los datos dados, o null si no hay imagen.
     * No modifica la base de datos; si descarga un archivo nuevo, ese archivo queda guardado.
     */
    public function imagenPara(array $datos): ?array
    {
        $c = $this->buscar($datos);
        if (! $c) {
            return null;
        }
        if ($c['incluida']) {
            return ['imagen' => $c['incluida'], 'personaje' => $c['name']];
        }
        $archivo = isset($c['image']) ? $this->descargar((string) $c['image']) : null;

        return $archivo ? ['imagen' => $archivo, 'personaje' => $c['name']] : null;
    }

    /** Asigna la imagen al peleador (si la encuentra). Devuelve el nombre del personaje o null. */
    public function asignar(Peleador $p): ?string
    {
        $r = $this->imagenPara($p->only(['nombre', 'alias', 'raza', 'procedencia']));
        if (! $r) {
            return null;
        }
        $anterior = $p->imagen;
        $p->update(['imagen' => $r['imagen']]);
        if ($anterior && $anterior !== $r['imagen']) {
            $p->borrarImagenFisica($anterior);
        }

        return $r['personaje'];
    }

    // ---------------------------------------------------------------- descarga segura

    public function descargar(string $url): ?string
    {
        $partes = parse_url($url);
        if (($partes['scheme'] ?? '') !== 'https' || strtolower($partes['host'] ?? '') !== config('torneo.api_personajes.host') || isset($partes['port'])) {
            Log::warning('URL de imagen rechazada (host no permitido)', ['url' => $url]);

            return null;
        }
        try {
            $r = Http::timeout(15)->withoutRedirecting()->get($url);
        } catch (\Throwable $e) {
            Log::warning('No se pudo descargar la imagen del personaje', ['error' => $e->getMessage()]);

            return null;
        }
        $cuerpo = $r->body();
        if (! $r->successful() || $cuerpo === '' || strlen($cuerpo) > 5 * 1024 * 1024) {
            return null;
        }
        $info = @getimagesizefromstring($cuerpo);
        $ext = ['image/webp' => 'webp', 'image/png' => 'png', 'image/jpeg' => 'jpg'][$info['mime'] ?? ''] ?? null;
        if (! $ext || ($info[0] ?? 0) < 50 || ($info[1] ?? 0) < 50) {
            return null;
        }
        $dir = Peleador::rutaImagenes();
        File::ensureDirectoryExists($dir);
        $nombre = 'api-'.Str::uuid().'.'.$ext;
        File::put($dir.'/'.$nombre, $cuerpo);

        return $nombre;
    }
}
