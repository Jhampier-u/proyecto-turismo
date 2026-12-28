<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->constrained('organizaciones')->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->string('modalidad', 20);
            // La dirección, o el enlace de la reunión.
            $table->string('lugar', 500)->nullable();
            $table->unsignedSmallInteger('horas');
            $table->unsignedSmallInteger('cupo')->nullable();
            $table->unsignedTinyInteger('asistencia_minima')->default(80);
            $table->timestamps();
        });

        Schema::create('curso_sesiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->date('fecha');
            // Como se escriben, en hora de Ecuador: «08:30».
            $table->string('desde', 5);
            $table->string('hasta', 5);
            $table->timestamps();
        });

        Schema::create('curso_inscritos', function (Blueprint $table) {
            $table->foreignId('curso_id')->constrained('cursos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['curso_id', 'user_id']);
        });

        Schema::create('curso_asistencias', function (Blueprint $table) {
            $table->foreignId('curso_sesion_id')->constrained('curso_sesiones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['curso_sesion_id', 'user_id']);
        });

        // Lleva copia de todo lo que dice: sigue valiendo sin la cuenta ni el curso.
        Schema::create('certificados', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 12)->unique();
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('organizacion_id')->nullable()->constrained('organizaciones')->nullOnDelete();
            $table->string('nombre');
            $table->string('curso', 150);
            $table->string('organizacion', 150);
            $table->string('modalidad', 20);
            $table->unsignedSmallInteger('horas');
            $table->date('desde');
            $table->date('hasta');
            $table->timestamp('anulado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            // Sin curso es de la biblioteca.
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->string('ruta');
            $table->string('extension', 10);
            $table->unsignedInteger('tamano');
            $table->boolean('con_manual')->default(false);
            $table->timestamps();
        });

        Schema::create('tutorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->constrained('organizaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tema', 150);
            $table->text('detalle')->nullable();
            $table->text('respuesta')->nullable();
            $table->timestamp('atendida_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['tutorias', 'documentos', 'certificados', 'curso_asistencias', 'curso_inscritos', 'curso_sesiones', 'cursos'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
