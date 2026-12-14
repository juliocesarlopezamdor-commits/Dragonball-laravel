<?php

namespace App\Models;

use App\Enums\Categoria;
use App\Enums\EstadoPeleador;
use App\Enums\Experiencia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Peleador extends Model
{
    protected $table = 'peleadores';

    public const CREATED_AT = 'creado_en';

    public const UPDATED_AT = 'actualizado_en';

    protected $fillable = ['nombre', 'alias', 'procedencia', 'raza', 'edad', 'categoria', 'experiencia', 'estado', 'imagen'];

    protected function casts(): array
    {
        return [
            'edad' => 'integer',
            'categoria' => Categoria::class,
            'experiencia' => Experiencia::class,
            'estado' => EstadoPeleador::class,
        ];
    }

    public const DIR_IMAGENES = 'uploads/peleadores';

    public function getImagenUrlAttribute(): ?string
    {
        if (! $this->imagen) {
            return null;
        }

        // «personajes/…» son las imágenes incluidas en el proyecto; el resto son archivos subidos o descargados
        return str_starts_with($this->imagen, 'personajes/') ? asset('img/'.$this->imagen) : asset(self::DIR_IMAGENES.'/'.$this->imagen);
    }

    /** Arte de personaje (API / incluido): se muestra completo sobre un fondo de rayos en lugar de recortarse. */
    public function getImagenEsArteAttribute(): bool
    {
        return $this->imagen && (str_starts_with($this->imagen, 'personajes/') || str_starts_with($this->imagen, 'api-'));
    }

    public static function rutaImagenes(): string
    {
        return config('torneo.ruta_imagenes') ?: public_path(self::DIR_IMAGENES);
    }

    /** Borra el archivo de imagen subido (solo nombres generados por la aplicación). */
    public function borrarImagenFisica(?string $nombre = null): void
    {
        $nombre ??= $this->imagen;
        if ($nombre && preg_match('/^(api-)?[a-f0-9-]{36}\.(jpg|png|webp)$/', $nombre)) {
            @unlink(self::rutaImagenes().'/'.$nombre);
        }
    }

    public function esActivo(): bool
    {
        return $this->estado === EstadoPeleador::Activo;
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('estado', EstadoPeleador::Activo->value);
    }

    public function duelos(): Builder
    {
        return Duelo::query()->where(fn ($q) => $q->where('peleador_1_id', $this->id)->orWhere('peleador_2_id', $this->id));
    }

    public function resultadosGanados()
    {
        return $this->hasMany(Resultado::class, 'ganador_id');
    }

    public function tieneDuelos(): bool
    {
        return $this->duelos()->exists();
    }

    /** Combates disputados, victorias y derrotas calculados con los resultados reales. */
    public function estadisticas(): array
    {
        $resultados = Resultado::query()->whereHas('duelo', fn ($q) => $q
            ->where('peleador_1_id', $this->id)->orWhere('peleador_2_id', $this->id));
        $disputados = (clone $resultados)->count();
        $victorias = (clone $resultados)->where('ganador_id', $this->id)->count();

        return ['disputados' => $disputados, 'victorias' => $victorias, 'derrotas' => $disputados - $victorias];
    }

    public function inicial(): string
    {
        return mb_strtoupper(mb_substr($this->nombre, 0, 1));
    }
}
