<?php

namespace App\Support;

use App\Models\Peleador;
use Illuminate\Support\Str;

/**
 * Retratos ilustrados originales (estilo manga) generados como SVG en línea.
 * Si el peleador tiene una imagen subida se usa esa; si no, se dibuja un busto
 * a partir de su nombre/raza (los personajes de demostración tienen aspecto propio).
 */
class Retrato
{
    private const FONDOS = [['#ffd45c', '#ffbe2e'], ['#9ed8ff', '#6bb6f0'], ['#ffb3a0', '#f08a74'], ['#b9e6a0', '#8fcf76'], ['#d9c3ff', '#b99cf0'], ['#ffe0a0', '#f2b968']];

    private const PIEL = ['#f7c9a0', '#d99a6c', '#a8693f', '#f1ddc9'];

    private const PELO = ['#1b1b1b', '#5a3418', '#f5d142', '#c0392b', '#3a6fd8', '#e8e8e8'];

    private const ESTILOS = ['pinchos', 'llama', 'largo', 'corto', 'cresta', 'calvo', 'mono'];

    private const ROPA = [
        ['#f26a1b', '#1f4fa8'], ['#1f4fa8', '#ffc61a'], ['#2f8f5b', '#f3ebd8'], ['#d62828', '#17120d'], ['#6a3fa0', '#ffc61a'], ['#17120d', '#f26a1b'],
    ];

    /** Personajes de demostración con aspecto propio. */
    private const FIJOS = [
        'goku' => ['fondo' => 1, 'piel' => '#f7c9a0', 'pelo' => '#1b1b1b', 'estilo' => 'pinchos', 'traje' => 'gi', 'ropa' => ['#f26a1b', '#1f4fa8'], 'extra' => []],
        'vegeta' => ['fondo' => 4, 'piel' => '#f1d3b3', 'pelo' => '#1b1b1b', 'estilo' => 'llama', 'traje' => 'armadura', 'ropa' => ['#274690', '#f4f1e6'], 'extra' => ['ceno']],
        'piccolo' => ['fondo' => 3, 'piel' => '#79b552', 'pelo' => null, 'estilo' => 'calvo', 'traje' => 'namek', 'ropa' => ['#6a3fa0', '#f4f1e6'], 'extra' => ['antenas', 'turbante', 'orejas']],
        'gohan' => ['fondo' => 0, 'piel' => '#f7c9a0', 'pelo' => '#1b1b1b', 'estilo' => 'corto', 'traje' => 'gi', 'ropa' => ['#6a3fa0', '#f3ebd8'], 'extra' => ['lentes']],
        'krilin' => ['fondo' => 5, 'piel' => '#f7c9a0', 'pelo' => null, 'estilo' => 'calvo', 'traje' => 'gi', 'ropa' => ['#f26a1b', '#1f4fa8'], 'extra' => ['puntos']],
        'trunks' => ['fondo' => 4, 'piel' => '#f7c9a0', 'pelo' => '#9a8bdc', 'estilo' => 'largo', 'traje' => 'chaqueta', 'ropa' => ['#2d4a9a', '#ffc61a'], 'extra' => ['espada']],
    ];

    public static function perfil(Peleador $p): array
    {
        $nombre = Str::of($p->nombre)->ascii()->lower()->toString();
        foreach (self::FIJOS as $clave => $perfil) {
            if (str_contains($nombre, $clave)) {
                return self::resolver($perfil);
            }
        }
        $raza = Str::of($p->raza)->ascii()->lower()->toString();
        $h = crc32($p->nombre.'|'.$p->alias);
        $perfil = [
            'fondo' => $h % 6,
            'piel' => self::PIEL[($h >> 3) % 4],
            'pelo' => self::PELO[($h >> 5) % 6],
            'estilo' => self::ESTILOS[($h >> 8) % 7],
            'traje' => ['gi', 'chaqueta', 'armadura'][($h >> 11) % 3],
            'ropa' => self::ROPA[($h >> 13) % 6],
            'extra' => [],
        ];
        if (str_contains($raza, 'namek')) {
            $perfil = array_merge($perfil, ['piel' => '#79b552', 'estilo' => 'calvo', 'pelo' => null, 'traje' => 'namek', 'ropa' => ['#6a3fa0', '#f4f1e6'], 'extra' => ['antenas', 'orejas']]);
        } elseif (str_contains($raza, 'majin') || str_contains($raza, 'freezer') || str_contains($raza, 'alien')) {
            $perfil = array_merge($perfil, ['piel' => '#f4a6c0', 'estilo' => 'calvo', 'pelo' => null, 'extra' => ['antenas']]);
        } elseif (str_contains($raza, 'saiyaj') && in_array($perfil['estilo'], ['calvo', 'mono'], true)) {
            $perfil['estilo'] = 'pinchos';
        }
        if ($h % 5 === 0 && ! in_array($perfil['estilo'], ['calvo'], true)) {
            $perfil['extra'][] = 'cicatriz';
        }

        return self::resolver($perfil);
    }

    private static function resolver(array $p): array
    {
        $p['fondo'] = self::FONDOS[$p['fondo']];
        [$p['cabello_atras'], $p['cabello_frente']] = self::cabello($p['estilo']);

        return $p;
    }

    /** @return array{0:string,1:string} trazos SVG del cabello (detrás de la cabeza, delante). */
    private static function cabello(string $estilo): array
    {
        return match ($estilo) {
            'pinchos' => ['', '<polygon points="58,96 50,58 68,66 62,26 84,52 88,10 104,46 122,10 124,50 144,26 138,66 154,56 142,96 130,76 118,88 104,72 90,88 76,76"/>'],
            'llama' => ['', '<polygon points="58,96 52,52 70,60 66,12 88,46 100,0 112,46 134,12 130,60 148,52 142,96 124,70 100,82 76,70"/>'],
            'largo' => ['<path d="M56,90 Q44,150 60,178 L140,178 Q156,150 144,90 Z"/>', '<path d="M56,98 Q50,48 100,42 Q150,48 144,98 Q134,70 116,76 Q104,62 90,76 Q68,72 56,98 Z"/>'],
            'corto' => ['', '<path d="M56,98 Q50,50 100,42 Q150,50 144,98 L132,76 L122,92 L108,70 L94,92 L80,74 Z"/>'],
            'cresta' => ['', '<polygon points="88,64 92,22 100,6 108,22 112,64"/>'],
            'mono' => ['<circle cx="100" cy="30" r="17"/>', '<path d="M58,96 Q52,52 100,46 Q148,52 142,96 Q128,66 100,68 Q72,66 58,96 Z"/>'],
            default => ['', ''],
        };
    }
}
