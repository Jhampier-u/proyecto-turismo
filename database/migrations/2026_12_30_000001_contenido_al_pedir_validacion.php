<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lo que decía la matriz al pedirla. Nulo en las que se pidieron antes de esta columna.
        Schema::table('solicitudes_validacion', fn (Blueprint $table) => $table->json('contenido')->nullable());
    }

    public function down(): void
    {
        Schema::table('solicitudes_validacion', fn (Blueprint $table) => $table->dropColumn('contenido'));
    }
};
