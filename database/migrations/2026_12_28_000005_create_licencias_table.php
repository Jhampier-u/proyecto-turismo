<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('licencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->unique()->constrained('organizaciones')->cascadeOnDelete();
            $table->string('plan', 60)->nullable();
            $table->json('herramientas');
            // Vacío es sin límite.
            $table->unsignedInteger('max_zonas')->nullable();
            $table->unsignedInteger('max_personas')->nullable();
            $table->date('inicio');
            $table->date('fin')->index();
            // El último aviso de vencimiento que se dio: ver Licencia::hito().
            $table->smallInteger('avisada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licencias');
    }
};
