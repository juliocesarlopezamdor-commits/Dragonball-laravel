<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cuenta que inicia sesión (NO es lo mismo que un peleador).
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('email')->unique();          // siempre en minúsculas
            $table->string('password');                 // hash bcrypt, nunca texto plano
            $table->boolean('is_admin')->default(false); // permisos de administración
            $table->boolean('is_active')->default(true); // estado de la cuenta
            $table->rememberToken();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
