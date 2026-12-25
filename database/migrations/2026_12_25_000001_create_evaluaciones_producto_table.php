<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluaciones_producto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('matriz', 40);

            // Vacío, y no null, en las que admiten una sola por zona: en SQL dos
            // null no chocan, y el índice único dejaría crear dos.
            $table->string('nombre', 150)->default('');

            $table->string('estado', 20)->default('borrador');
            $table->json('respuestas');
            $table->text('observaciones')->nullable();
            $table->text('acciones_mejora')->nullable();
            $table->timestamps();

            $table->unique(['zona_id', 'matriz', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluaciones_producto');
    }
};
