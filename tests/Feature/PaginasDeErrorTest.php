<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaginasDeErrorTest extends TestCase
{
    use RefreshDatabase;

    private function como(string $rol): static
    {
        $this->seed(SystemSeeder::class);

        return $this->actingAs(User::factory()->create(['role_id' => Role::where('nombre', $rol)->value('id')]));
    }

    public function test_sin_permiso_dice_por_que_y_deja_volver(): void
    {
        $this->como('equipo')->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('No puedes entrar aquí')
            ->assertSee('No tienes permiso para acceder a esta sección')
            ->assertSee('href="' . route('dashboard') . '"', false)
            ->assertDontSee('Forbidden');
    }

    /** El mensaje de Laravel nombra la clase del modelo: no se enseña. */
    public function test_lo_que_no_existe_no_ensena_detalles_internos(): void
    {
        $this->como('admin')->get('/admin/users/999999/edit')
            ->assertNotFound()
            ->assertSee('Esta página no existe')
            ->assertDontSee('No query results');

        $this->get('/no-existe')->assertNotFound()->assertSee('Volver al inicio');
    }

    public function test_un_fallo_del_servidor_no_ensena_el_mensaje(): void
    {
        config(['app.debug' => false]);
        Route::get('/_revienta', fn () => throw new \RuntimeException('clave secreta'));

        $this->get('/_revienta')
            ->assertStatus(500)
            ->assertSee('Algo ha fallado')
            ->assertDontSee('clave secreta');
    }

    public function test_las_demas_se_pintan(): void
    {
        foreach ([419 => 'La página ha caducado', 405 => 'Esta página no se abre así', 413 => 'Has enviado demasiado de una vez', 429 => 'Demasiados intentos', 503 => 'Estamos en mantenimiento'] as $codigo => $titulo) {
            Route::get("/_error{$codigo}", fn () => abort($codigo));
            $this->get("/_error{$codigo}")->assertStatus($codigo)->assertSee($titulo);
        }
    }
}
