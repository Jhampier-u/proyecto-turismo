<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLAS = ['users', 'zonas', 'lugares'];

    public function up(): void
    {
        Schema::create('organizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150)->unique();
            $table->string('tipo', 20);
            $table->string('ruc', 13)->nullable()->unique();
            $table->string('contacto_nombre', 150)->nullable();
            $table->string('contacto_email')->nullable();
            $table->string('contacto_telefono', 20)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->foreignId('organizacion_id')->nullable()->index()->constrained('organizaciones')->restrictOnDelete();
            });
        }

        // Dos clientes pueden trabajar en el mismo lugar.
        Schema::table('lugares', function (Blueprint $table) {
            $table->dropUnique(['provincia_id', 'nombre']);
            $table->unique(['organizacion_id', 'provincia_id', 'nombre']);
        });

        Schema::create('accesos_soporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizacion_id')->index()->constrained('organizaciones')->cascadeOnDelete();
            $table->foreignId('abierto_por_user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('hasta');
            $table->timestamp('cerrado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('visitas_soporte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acceso_soporte_id')->constrained('accesos_soporte')->cascadeOnDelete();
            $table->foreignId('user_id')->index()->constrained('users')->cascadeOnDelete();
            $table->foreignId('zona_id')->index()->constrained('zonas')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['acceso_soporte_id', 'user_id', 'zona_id']);
        });

        $this->recogerLoExistente();
    }

    private function recogerLoExistente(): void
    {
        // En una base nueva no hay nada: el rol y los datos los pone el seeder.
        if (DB::table('roles')->doesntExist()) {
            return;
        }

        // Producción no vuelve a ejecutar los seeders. El id va fijo porque
        // User::ROL_SUPERADMIN lo da por hecho.
        if (DB::table('roles')->where('nombre', 'superadmin')->doesntExist()) {
            DB::table('roles')->insert(['id' => 4, 'nombre' => 'superadmin', 'descripcion' => 'Rol del sistema']);
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SELECT setval(pg_get_serial_sequence('roles', 'id'), (SELECT MAX(id) FROM roles))");
            }
        }

        if (collect(self::TABLAS)->every(fn (string $tabla) => DB::table($tabla)->doesntExist())) {
            return;
        }

        $id = DB::table('organizaciones')->insertGetId([
            'nombre' => 'Primera organización', 'tipo' => 'universidad', 'activa' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        foreach (self::TABLAS as $tabla) {
            DB::table($tabla)->update(['organizacion_id' => $id]);
        }

        // La cuenta de ADMIN_EMAIL es la nuestra; los demás admins siguen
        // llevando su organización.
        if ($email = config('turismo.admin_email')) {
            DB::table('users')->where('email', $email)->where('role_id', 1)
                ->update(['role_id' => 4, 'organizacion_id' => null]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('visitas_soporte');
        Schema::dropIfExists('accesos_soporte');

        DB::table('users')->where('role_id', 4)->update(['role_id' => 1]);
        DB::table('roles')->where('nombre', 'superadmin')->delete();

        Schema::table('lugares', function (Blueprint $table) {
            $table->dropUnique(['organizacion_id', 'provincia_id', 'nombre']);
            $table->unique(['provincia_id', 'nombre']);
        });

        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropForeign(['organizacion_id']);
                $table->dropIndex(['organizacion_id']);
                $table->dropColumn('organizacion_id');
            });
        }

        Schema::dropIfExists('organizaciones');
    }
};
