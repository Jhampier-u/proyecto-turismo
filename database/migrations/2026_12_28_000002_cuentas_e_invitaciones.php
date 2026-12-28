<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Cifrado ocupa mucho más de lo que se escribe.
            $table->text('telefono')->nullable()->change();
            $table->string('usuario', 30)->nullable()->unique();
            $table->string('cargo', 100)->nullable();
            $table->string('email_pendiente')->nullable();
            $table->timestamp('terminos_at')->nullable();
        });

        $this->telefonos(fn (string $valor) => Crypt::encryptString($valor));

        Schema::create('invitaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->index()->constrained('organizaciones')->cascadeOnDelete();
            $table->foreignId('role_id')->index()->constrained('roles')->cascadeOnDelete();
            $table->foreignId('zona_id')->nullable()->index()->constrained('zonas')->nullOnDelete();
            $table->foreignId('invitada_por_user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('email');
            $table->string('huella', 64)->unique();
            $table->boolean('enviada')->default(false);
            $table->timestamp('expira_at');
            $table->timestamp('aceptada_at')->nullable();
            $table->timestamp('anulada_at')->nullable();
            $table->timestamps();
            $table->index(['organizacion_id', 'email']);
        });

        Schema::create('navegadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('huella', 64);
            $table->string('nombre', 60);
            $table->timestamp('expira_at');
            $table->timestamps();
            $table->unique(['user_id', 'huella']);
        });

        Schema::create('codigos_acceso', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('huella', 64);
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->timestamp('expira_at');
        });

        Schema::create('codigos_respaldo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('huella', 64);
            $table->unique(['user_id', 'huella']);
        });

        Schema::create('bitacora', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->nullable()->index()->constrained('organizaciones')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('texto');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['bitacora', 'codigos_respaldo', 'codigos_acceso', 'navegadores', 'invitaciones'] as $tabla) {
            Schema::dropIfExists($tabla);
        }

        $this->telefonos(fn (string $valor) => Crypt::decryptString($valor));

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['usuario']);
            $table->dropColumn(['usuario', 'cargo', 'email_pendiente', 'terminos_at']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->string('telefono')->nullable()->change());
    }

    private function telefonos(callable $convertir): void
    {
        foreach (DB::table('users')->whereNotNull('telefono')->get(['id', 'telefono']) as $fila) {
            DB::table('users')->where('id', $fila->id)->update(['telefono' => $convertir($fila->telefono)]);
        }
    }
};
