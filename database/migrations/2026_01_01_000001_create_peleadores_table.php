<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peleadores', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('alias', 100);
            $table->string('procedencia', 100);
            $table->string('raza', 80);
            $table->unsignedInteger('edad');
            $table->string('categoria', 10);     // ligero | medio | pesado | libre
            $table->string('experiencia', 15);   // principiante | intermedio | avanzado | maestro
            $table->string('estado', 10)->default('activo'); // activo | inactivo
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('actualizado_en')->nullable();

            $table->index('estado', 'peleadores_estado_idx');
            $table->index('raza', 'peleadores_raza_idx');
        });

        if (DB::getDriverName() === 'sqlite') {
            // Alias único sin distinguir mayúsculas + reglas CHECK equivalentes (SQLite) como triggers.
            DB::statement('CREATE UNIQUE INDEX peleadores_alias_unico_ci ON peleadores (lower(alias))');
            foreach (['INSERT', 'UPDATE'] as $evento) {
                DB::statement("
                    CREATE TRIGGER peleadores_validar_" . strtolower($evento) . " BEFORE {$evento} ON peleadores
                    WHEN NEW.edad <= 0
                      OR NEW.estado NOT IN ('activo','inactivo')
                      OR NEW.categoria NOT IN ('ligero','medio','pesado','libre')
                      OR NEW.experiencia NOT IN ('principiante','intermedio','avanzado','maestro')
                    BEGIN SELECT RAISE(ABORT, 'peleadores: datos fuera de las reglas'); END");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peleadores');
    }
};
