<?php

// Ruta en el proyecto: database/migrations/2026_12_14_000001_crear_notificaciones.php (nuevo)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 30);
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->string('url', 255)->nullable();
            // Evita mandar el mismo aviso dos veces (por ejemplo, la entrega de una reserva).
            $table->string('clave', 120)->nullable();
            $table->timestamp('leida_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'clave']);
            $table->index(['user_id', 'leida_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
