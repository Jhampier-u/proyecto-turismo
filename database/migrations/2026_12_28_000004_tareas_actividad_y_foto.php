<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->string('matriz', 40);
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->date('vence_el')->nullable();
            $table->text('nota')->nullable();
            $table->timestamps();
            $table->unique(['zona_id', 'matriz']);
        });

        Schema::create('actividad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_id')->constrained('zonas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('matriz', 40);
            // El nombre y no el id: la línea sobrevive a la evaluación borrada.
            $table->string('nombre');
            $table->string('hecho', 12);
            $table->timestamp('created_at');
            $table->index(['zona_id', 'created_at']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->string('foto_path')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('foto_path'));
        Schema::dropIfExists('actividad');
        Schema::dropIfExists('tareas');
    }
};
