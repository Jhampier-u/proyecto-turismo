<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class IdiomaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Una frase dentro de __() sin traducción sale en inglés y nada avisa.
     * Las que ya están en español no llevan __(): no hay otro idioma.
     */
    public function test_toda_frase_traducible_de_las_vistas_tiene_traduccion(): void
    {
        $revisadas = 0;

        foreach ([resource_path('views'), app_path()] as $carpeta) {
            foreach (File::allFiles($carpeta) as $fichero) {
                preg_match_all('/__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/', $fichero->getContents(), $m, PREG_SET_ORDER);

                foreach ($m as $frase) {
                    $clave = stripslashes($frase[1] !== '' ? $frase[1] : $frase[2]);
                    $this->assertTrue(Lang::has($clave, 'es', false), "{$fichero->getRelativePathname()}: «{$clave}»");
                    $revisadas++;
                }
            }
        }

        $this->assertGreaterThan(15, $revisadas);
    }

    public function test_el_login_dice_donde_se_entra_y_falla_en_espanol(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSeeInOrder(['Correo o usuario', 'Contraseña', 'Recordarme', '¿Olvidaste tu contraseña?', 'Iniciar sesión'])
            ->assertDontSee('Log in');

        $this->from('/login')->post('/login', ['email' => 'nadie@example.com', 'password' => 'mala'])
            ->assertSessionHasErrors(['email' => 'El usuario, el correo o la contraseña no son correctos.']);
    }

    public function test_recuperar_la_contrasena_responde_y_escribe_en_espanol(): void
    {
        $this->post('/forgot-password', ['email' => 'nadie@example.com'])
            ->assertSessionHasErrors(['email' => 'No hay ninguna cuenta con ese correo.']);

        $correo = (new ResetPassword('token'))->toMail(User::factory()->create());
        $html   = (string) $correo->render();

        $this->assertSame('Restablecer la contraseña', $correo->subject);

        foreach (['Hello!', 'Regards', 'You are receiving', 'having trouble', 'All rights'] as $ingles) {
            $this->assertStringNotContainsString($ingles, $html);
        }
    }

    public function test_la_paginacion_sale_en_espanol(): void
    {
        $html = (string) (new LengthAwarePaginator(range(1, 10), 25, 10, 2))->links();
        $texto = preg_replace('/\s+/', ' ', strip_tags($html));

        $this->assertStringContainsString('Mostrando 11 a 20 de 25 resultados', $texto);
        $this->assertStringContainsString('Anterior', $texto);
        $this->assertStringNotContainsString('Previous', $html);
        $this->assertStringNotContainsString('Go to page', $html);
    }
}
