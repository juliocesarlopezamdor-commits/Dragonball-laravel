<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duelos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peleador_1_id')->constrained('peleadores')->restrictOnDelete();
            $table->foreignId('peleador_2_id')->constrained('peleadores')->restrictOnDelete();
            $table->date('fecha');
            $table->time('hora');                    // hora local de America/Mexico_City
            $table->string('arena', 120);
            $table->string('ronda', 60);
            $table->string('estado', 12)->default('programado'); // programado | en_curso | finalizado | cancelado
            $table->foreignId('creado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('actualizado_en')->nullable();

            $table->index(['fecha', 'hora'], 'duelos_fecha_hora_idx');
            $table->index('estado', 'duelos_estado_idx');
        });

        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $evento) {
                DB::statement("
                    CREATE TRIGGER duelos_validar_" . strtolower($evento) . " BEFORE {$evento} ON duelos
                    WHEN NEW.peleador_1_id = NEW.peleador_2_id
                      OR NEW.estado NOT IN ('programado','en_curso','finalizado','cancelado')
                    BEGIN SELECT RAISE(ABORT, 'duelos: peleadores distintos y estado válido'); END");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('duelos');
    }
};
