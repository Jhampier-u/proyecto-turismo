<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class FotoPerfilTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private User $luis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        Storage::fake(config('filesystems.default'));
        $this->luis = $this->persona(User::ROL_EQUIPO, $this->cliente('GAD'), ['name' => 'Luis Ángel Campo']);
    }

    private function imagen(): UploadedFile
    {
        // El servidor local no tiene GD: un PNG de un píxel ya hecho.
        return UploadedFile::fake()->createWithContent('yo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_se_sube_se_cambia_y_se_quita_sin_dejar_archivos(): void
    {
        $this->actingAs($this->luis)->get('/profile')->assertSee('Subir foto')->assertSee('LÁ');

        $this->post('/profile/foto', ['foto' => $this->imagen()])->assertSessionHasNoErrors();
        $primera = $this->luis->refresh()->foto_path;
        Storage::assertExists($primera);
        $this->get('/profile')->assertSee(Storage::url($primera))->assertSee('Cambiar foto');

        $this->post('/profile/foto', ['foto' => $this->imagen()]);
        Storage::assertMissing($primera);
        Storage::assertExists($segunda = $this->luis->refresh()->foto_path);

        $this->delete('/profile/foto')->assertSessionHas('success');
        Storage::assertMissing($segunda);
        $this->assertNull($this->luis->refresh()->foto_path);
    }

    public function test_solo_imagenes_de_hasta_2_mb(): void
    {
        $this->actingAs($this->luis);
        foreach ([UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->create('a.jpg', 2049, 'image/jpeg'), 'texto', null] as $foto) {
            $this->post('/profile/foto', ['foto' => $foto])->assertSessionHasErrors('foto', errorBag: 'foto');
        }
        $this->assertNull($this->luis->refresh()->foto_path);
    }

    public function test_borrar_la_cuenta_borra_la_foto(): void
    {
        $this->actingAs($this->luis)->post('/profile/foto', ['foto' => $this->imagen()]);
        $ruta = $this->luis->refresh()->foto_path;

        $this->actingAs($this->persona(User::ROL_ADMIN, $this->luis->organizacion))->delete("/admin/users/{$this->luis->id}")->assertSessionHas('success');
        Storage::assertMissing($ruta);
    }
}
