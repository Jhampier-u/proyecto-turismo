<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Models\Aviso;
use App\Models\Organizacion;
use App\Models\User;
use App\Servicios\Avisos;
use App\Servicios\Invitaciones;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class AvisosTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private User $admin;
    private User $jefe;
    private User $luis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente);
        config(['mail.default' => 'smtp']);
        Mail::fake();
    }

    public function test_la_campana_cuenta_los_que_faltan_por_leer(): void
    {
        $this->actingAs($this->luis)->get('/mis-zonas')->assertSee('aria-label="Avisos"', false);

        Avisos::dar([$this->jefe], 'reabierta', 'Uno', '/mi-equipo');
        Avisos::dar([$this->jefe], 'reabierta', 'Dos');
        $this->actingAs($this->jefe)->get('/mis-zonas')->assertSee('Avisos: 2 sin leer');

        [$uno, $dos] = Aviso::orderBy('id')->get()->all();
        $this->get('/avisos')->assertOk()->assertSeeInOrder(['Dos', 'Uno']);
        $this->get("/avisos/{$uno->id}")->assertRedirect('/mi-equipo');
        $this->get('/mis-zonas')->assertSee('Avisos: 1 sin leer');

        $this->patch('/avisos')->assertRedirect();
        $this->assertNotNull($dos->refresh()->leido_at);
        $this->get('/avisos')->assertDontSee('sin leer')->assertDontSee('Marcar todos');
        $this->get("/avisos/{$dos->id}")->assertRedirect('/avisos');
    }

    public function test_los_avisos_de_otra_persona_no_se_ven_ni_se_marcan(): void
    {
        Avisos::dar([$this->jefe], 'reabierta', 'Privado');
        $aviso = Aviso::sole();

        $this->actingAs($this->luis)->get('/avisos')->assertDontSee('Privado');
        $this->get("/avisos/{$aviso->id}")->assertNotFound();
        $this->patch('/avisos');
        $this->assertNull($aviso->refresh()->leido_at);
    }

    public function test_nadie_recibe_aviso_de_lo_que_hace(): void
    {
        $this->actingAs($this->luis);
        Avisos::dar([$this->luis, $this->jefe, null], 'reabierta', 'Algo');

        $this->assertSame([$this->jefe->id], Aviso::pluck('user_id')->all());
    }

    public function test_entrar_y_salir_del_equipo_se_avisa(): void
    {
        $zona = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->actingAs($this->jefe);
        $this->post("/mi-equipo/{$zona->id}", ['user_id' => $this->luis->id]);
        // Ya estaba: no hay nada nuevo que contar.
        $this->post("/mi-equipo/{$zona->id}", ['user_id' => $this->luis->id]);
        $this->delete("/mi-equipo/{$zona->id}/{$this->luis->id}");
        $this->delete("/mi-equipo/{$zona->id}/{$this->luis->id}");

        $this->assertSame(['Ahora estás en el equipo de El Cajas.', 'Ya no estás en el equipo de El Cajas.'],
            $this->luis->avisos()->orderBy('id')->pluck('texto')->all());
        Mail::assertSentCount(2);
        $this->assertSame(0, $this->jefe->avisos()->count());
    }

    public function test_cambiar_quien_dirige_avisa_a_los_dos(): void
    {
        $otro  = $this->persona(User::ROL_JEFE, $this->cliente);
        $lugar = $this->lugarDe($this->cliente);
        $datos = ['nombre' => 'El Cajas', 'lugar_id' => $lugar->id];
        $this->actingAs($this->admin);

        $this->post('/admin/zonas', $datos + ['jefe_user_id' => $this->jefe->id])->assertSessionHasNoErrors();
        $id = $this->jefe->zonasComoJefe()->value('id');
        $this->put("/admin/zonas/{$id}", $datos + ['jefe_user_id' => $this->jefe->id, 'descripcion' => 'x']);
        $this->put("/admin/zonas/{$id}", $datos + ['jefe_user_id' => $otro->id]);
        $this->put("/admin/zonas/{$id}", $datos);

        $this->assertSame(['Ahora diriges la zona El Cajas.', 'Ya no diriges la zona El Cajas.'], $this->jefe->avisos()->orderBy('id')->pluck('texto')->all());
        $this->assertSame(['Ahora diriges la zona El Cajas.', 'Ya no diriges la zona El Cajas.'], $otro->avisos()->orderBy('id')->pluck('texto')->all());
    }

    public function test_quien_invita_se_entera_de_que_aceptaron(): void
    {
        $zona = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        Invitaciones::invitar($this->cliente, User::ROL_EQUIPO, 'ana@ejemplo.test', $this->jefe, $zona);
        $enlace = Mail::sent(Mensaje::class)->last()->url;
        Auth::forgetGuards();

        $this->post($enlace, ['name' => 'Ana Pérez', 'usuario' => 'ana.perez', 'terminos' => '1',
            'password' => 'clave-larga-123', 'password_confirmation' => 'clave-larga-123'])->assertSessionHasNoErrors();

        $aviso = $this->jefe->avisos()->sole();
        $this->assertSame(['Ana Pérez aceptó tu invitación.', '/mi-equipo'], [$aviso->texto, $aviso->ruta]);
        // Este no va por correo.
        Mail::assertSentCount(1);
    }

    public function test_cada_persona_elige_que_le_llega_por_correo(): void
    {
        $this->actingAs($this->luis)->get('/profile')
            ->assertSee('Validan o devuelven una matriz que pedí')->assertDontSee('Me piden validar una matriz');
        $this->patch('/profile/avisos', ['correo' => ['respuesta', 'inventado']])->assertSessionHas('success');
        $this->assertSame(['zona', 'tarea', 'curso', 'tutoria'], $this->luis->refresh()->sin_correo);

        Auth::forgetGuards();
        Avisos::zona($this->luis, $this->zonaDe($this->cliente), true);
        $this->assertSame(1, $this->luis->avisos()->count());
        $this->get('/');
        Mail::assertNothingSent();

        $this->actingAs($this->luis)->patch('/profile/avisos', ['correo' => 'zona'])->assertSessionHas('success');
        $this->assertSame(['tarea', 'respuesta', 'curso', 'tutoria'], $this->luis->refresh()->sin_correo);
        $this->actingAs($this->admin)->get('/profile')->assertSee('Una licencia está por vencer')->assertDontSee('Me piden validar una matriz');
    }

    public function test_el_correo_lleva_al_aviso(): void
    {
        $zona = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->actingAs($this->jefe)->post("/mi-equipo/{$zona->id}", ['user_id' => $this->luis->id]);

        $correo = Mail::sent(Mensaje::class)->sole();
        $this->assertTrue($correo->hasTo($this->luis->email));
        $this->actingAs($this->luis)->get($correo->url)->assertRedirect("/operativo/zona/{$zona->id}");
    }


    public function test_una_lista_larga_se_pagina(): void
    {
        foreach (range(1, 25) as $i) {
            Avisos::dar([$this->luis], 'reabierta', "Aviso número {$i}.");
        }

        $this->actingAs($this->luis)->get('/avisos')->assertSee('Aviso número 25.')->assertDontSee('Aviso número 5.');
        $this->get('/avisos?page=2')->assertSee('Aviso número 5.');
    }
}
