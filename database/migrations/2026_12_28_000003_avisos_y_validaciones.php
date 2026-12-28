<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->text('texto');
            $table->text('detalle')->nullable();
            // Sin dominio: el aviso sigue sirviendo si cambia.
            $table->string('ruta')->nullable();
            $table->timestamp('leido_at')->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'leido_at']);
        });

        Schema::create('solicitudes_validacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->string('matriz', 40);
            $table->foreignId('evaluacion_producto_id')->nullable()->index()->constrained('evaluaciones_producto')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->text('mensaje')->nullable();
            $table->string('estado', 10)->default('abierta');
            // Con valor solo mientras está abierta: así no caben dos de la misma matriz.
            $table->string('clave_abierta', 80)->nullable()->unique();
            $table->foreignId('resuelta_por_user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->text('comentario')->nullable();
            $table->timestamps();
            $table->index(['zona_id', 'estado']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->json('sin_correo')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('sin_correo'));
        Schema::dropIfExists('solicitudes_validacion');
        Schema::dropIfExists('avisos');
    }
};
