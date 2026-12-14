<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resultados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duelo_id')->unique()->constrained('duelos')->restrictOnDelete(); // 1 a 0..1
            $table->foreignId('ganador_id')->constrained('peleadores')->restrictOnDelete();
            $table->string('tipo_victoria', 10);        // rendicion | nocaut | decision
            $table->unsignedInteger('duracion_minutos');
            $table->text('observaciones')->nullable();
            $table->foreignId('registrado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fecha_registro')->useCurrent();
            $table->timestamp('actualizado_en')->nullable();

            $table->index('tipo_victoria', 'resultados_tipo_idx');
        });

        if (DB::getDriverName() === 'sqlite') {
            // Integridad en la base de datos: duración > 0, tipo válido y ganador ∈ {peleador_1, peleador_2} del duelo.
            foreach (['INSERT', 'UPDATE'] as $evento) {
                DB::statement("
                    CREATE TRIGGER resultados_validar_" . strtolower($evento) . " BEFORE {$evento} ON resultados
                    WHEN NEW.duracion_minutos <= 0
                      OR NEW.tipo_victoria NOT IN ('rendicion','nocaut','decision')
                      OR NOT EXISTS (SELECT 1 FROM duelos d WHERE d.id = NEW.duelo_id
                                     AND NEW.ganador_id IN (d.peleador_1_id, d.peleador_2_id))
                    BEGIN SELECT RAISE(ABORT, 'resultados: ganador debe participar en el duelo'); END");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados');
    }
};
