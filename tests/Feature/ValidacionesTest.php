<?php

namespace Tests\Feature;

use App\Mail\Mensaje;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionProducto;
use App\Models\Organizacion;
use App\Models\PotencialidadCamposActivos;
use App\Models\SolicitudValidacion;
use App\Models\User;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use App\Servicios\EstadoZona;
use App\Servicios\Matriz;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreaClientes;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class ValidacionesTest extends TestCase
{
    use CreaClientes, CreaEvaluacionesValidadas, RefreshDatabase;

    private Organizacion $cliente;
    private User $jefe;
    private User $luis;
    private User $eva;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Ana Jefa']);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
        $this->eva     = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Eva Campo']);
        $this->zona    = $this->zonaDe($this->cliente, $this->jefe, 'El Cajas');
        $this->zona->equipo()->attach([$this->luis->id, $this->eva->id]);
    }

    private function completar(string $clave): Matriz
    {
        if (isset(Catalogo::ENTRADAS[$clave])) {
            return new Matriz($this->zona, $clave, EvaluacionProducto::create([
                'zona_id' => $this->zona->id, 'user_id' => $this->luis->id, 'matriz' => $clave,
                'nombre' => Catalogo::ENTRADAS[$clave]['varias'] ? 'Uno' : '',
                'respuestas' => Catalogo::instrumento($clave)->limpiar(ProductoTest::completas($clave)),
            ]));
        }

        match ($clave) {
            'involucrados'  => $this->involucradosCon($this->zona, [['Alcaldía', true, true, false], ['Hoteles', true, false, true]], 'borrador'),
            'frecuentacion' => $this->frecuentacionCon($this->zona, 100, [50, 20], 'borrador'),
            default         => $this->rellenar($clave),
        };

        return new Matriz($this->zona, $clave);
    }

    /** Por su formulario, para que los totales sean los de verdad. */
    private function rellenar(string $clave): void
    {
        $entrada = Registro::ENTRADAS[$clave];
        $campos  = array_filter(Schema::getColumnListing((new $entrada['modelo'])->getTable()), EstadoZona::esColumnaDeCriterio(...));

        $this->actingAs($this->luis)
            ->post(route(str_replace('.edit', '.update', $entrada['rutas']['editar']), $this->zona->id), array_fill_keys($campos, $clave === 'paisaje' ? 3 : 1))
            ->assertSessionHasNoErrors();
    }

    private function pedir(Matriz $matriz, ?User $quien = null, string $mensaje = '')
    {
        return $this->actingAs($quien ?? $this->luis)->post(route('operativo.validacion.pedir', $matriz->parametros()), ['mensaje' => $mensaje]);
    }

    private function responder(string $accion, SolicitudValidacion $solicitud, array $datos = [], ?User $quien = null)
    {
        return $this->actingAs($quien ?? $this->jefe)->patch(route("operativo.validacion.{$accion}", [$this->zona->id, $solicitud->id]), $datos);
    }

    public static function matrices(): array
    {
        $claves = [...array_keys(Registro::matrices()), ...array_keys(Catalogo::ENTRADAS)];

        return array_combine($claves, array_map(fn ($c) => [$c], $claves));
    }

    /** El recorrido entero, en las treinta: ninguna pantalla puede quedarse sin el recuadro. */
    #[DataProvider('matrices')]
    public function test_se_pide_se_revisa_y_se_valida(string $clave): void
    {
        $matriz = $this->completar($clave);
        $this->assertTrue($matriz->completa());

        $formulario = $matriz->evaluacion?->ruta('edit') ?? route(Registro::ENTRADAS[$clave]['rutas']['editar'], $this->zona->id);
        foreach ([$formulario, $matriz->url()] as $url) {
            $this->actingAs($this->luis)->get($url)->assertOk()->assertSee('Está completa. Pide a Ana Jefa');
            $this->actingAs($this->jefe)->get($url)->assertOk()->assertDontSee('aria-label="Validación"', false);
        }

        $this->pedir($matriz, mensaje: 'Revisa el último bloque')->assertSessionHas('success');
        $this->get('/')->assertOk();

        $this->actingAs($this->jefe)->get('/por-validar')->assertOk()
            ->assertSee($matriz->nombre())->assertSee('Revisa el último bloque')->assertSee($matriz->url(), false);
        foreach ([$formulario, $matriz->url()] as $url) {
            $this->get($url)->assertSee('Luis Campo pide que la valides')->assertSee('Revisa el último bloque');
            $this->actingAs($this->eva)->get($url)->assertSee('Luis Campo pidió la validación')->assertDontSee('Retirar solicitud');
            $this->actingAs($this->jefe);
        }

        $solicitud = SolicitudValidacion::sole();
        $this->responder('validar', $solicitud)->assertRedirect($matriz->url())->assertSessionHas('success');

        $this->assertTrue((new Matriz($this->zona, $clave, $matriz->evaluacion?->fresh()))->validada());
        $this->assertSame(['validada', null, $this->jefe->id], [$solicitud->refresh()->estado, $solicitud->clave_abierta, $solicitud->resuelta_por_user_id]);
        $this->assertSame(["Ana Jefa validó {$matriz->nombre()}, en El Cajas."], $this->luis->avisos()->pluck('texto')->all());
        $this->assertSame(0, $this->eva->avisos()->count());
    }

    public function test_devolver_exige_un_comentario_y_se_puede_volver_a_pedir(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        $solicitud = SolicitudValidacion::sole();

        $this->responder('devolver', $solicitud, ['comentario' => '  '])->assertSessionHasErrorsIn('validacion', 'comentario');
        $this->responder('devolver', $solicitud, ['comentario' => 'Faltan los senderos'])->assertSessionHas('success');
        $this->responder('devolver', $solicitud, ['comentario' => 'Otra vez'])->assertSessionHas('error');

        $this->assertSame('borrador', EvaluacionFit::sole()->estado);
        $this->assertSame(['Faltan los senderos'], $this->luis->avisos()->pluck('detalle')->all());
        $this->actingAs($this->eva)->get($matriz->url())->assertSee('Ana Jefa la devolvió')->assertSee('Faltan los senderos')->assertSee('Volver a pedir');

        $this->pedir($matriz, $this->eva)->assertSessionHas('success');
        $this->actingAs($this->eva)->get($matriz->url())->assertDontSee('Faltan los senderos')->assertSee('Pediste la validación');

        // Retirarla no borra lo que había que corregir.
        $this->responder('retirar', SolicitudValidacion::latest('id')->first(), quien: $this->eva);
        $this->get($matriz->url())->assertSee('Faltan los senderos');
    }

    public function test_solo_hay_una_abierta_por_matriz(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz)->assertSessionHas('success');
        $this->pedir($matriz, $this->eva)->assertSessionHas('error');

        $this->assertSame(1, SolicitudValidacion::count());
        $this->assertSame(1, $this->jefe->avisos()->count());

        // Dos evaluaciones de la misma matriz de Producto son dos cosas distintas.
        foreach (['Uno', 'Dos'] as $nombre) {
            $evaluacion = EvaluacionProducto::create(['zona_id' => $this->zona->id, 'matriz' => 'emprendimientos', 'nombre' => $nombre,
                'respuestas' => Catalogo::instrumento('emprendimientos')->limpiar(ProductoTest::completas('emprendimientos'))]);
            $this->pedir(new Matriz($this->zona, 'emprendimientos', $evaluacion))->assertSessionHas('success');
        }
        $this->actingAs($this->jefe)->get("/operativo/zona/{$this->zona->id}/producto")->assertSee('Te piden validar 2');
    }

    public function test_incompleta_o_ya_validada_no_se_pide(): void
    {
        EvaluacionFit::create(['zona_id' => $this->zona->id, 'estado' => 'borrador', 'recursos_culturales' => 1]);
        $matriz = new Matriz($this->zona, 'fit');
        $this->pedir($matriz)->assertSessionHas('error');
        $this->get(route('operativo.evaluacion_fit.edit', $this->zona->id))->assertDontSee('Pedir validación');

        $this->rellenar('fit');
        EvaluacionFit::sole()->update(['estado' => 'confirmado']);
        $this->pedir($matriz)->assertSessionHas('error');
        $this->assertSame(0, SolicitudValidacion::count());
    }

    /** Entre que se pide y se responde, el equipo puede seguir editando. */
    public function test_no_se_valida_si_mientras_tanto_quedo_incompleta(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        EvaluacionFit::sole()->update(['recursos_culturales' => null]);

        $this->actingAs($this->jefe)->get(route('operativo.evaluacion_fit.edit', $this->zona->id))->assertSee('Ahora le faltan respuestas');
        $this->responder('validar', SolicitudValidacion::sole())->assertSessionHas('error');
        $this->assertSame('borrador', EvaluacionFit::sole()->estado);
        $this->assertTrue(SolicitudValidacion::sole()->abierta());
    }

    public function test_validar_desde_el_formulario_tambien_responde_a_quien_la_pidio(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        $campos = array_filter(EvaluacionFit::sole()->getAttributes(), EstadoZona::esColumnaDeCriterio(...), ARRAY_FILTER_USE_KEY);

        $this->actingAs($this->jefe)->post(route('operativo.evaluacion_fit.update', $this->zona->id), $campos + ['accion_estado' => 'confirmado']);

        $this->assertSame('validada', SolicitudValidacion::sole()->estado);
        $this->assertSame(1, $this->luis->avisos()->where('tipo', 'respuesta')->count());
        $this->get('/por-validar')->assertSee('Nadie te ha pedido');

        // Reabrirla se lo dice al equipo, y guardar otro borrador ya no.
        $this->post(route('operativo.evaluacion_fit.update', $this->zona->id), $campos);
        $this->post(route('operativo.evaluacion_fit.update', $this->zona->id), $campos);
        foreach ([$this->luis, $this->eva] as $persona) {
            $this->assertSame(['Ana Jefa reabrió Factores intrínsecos (FIT), en El Cajas. Ya se puede editar.'],
                $persona->avisos()->where('tipo', 'reabierta')->pluck('texto')->all());
        }
        $this->assertSame(0, $this->jefe->avisos()->where('tipo', 'reabierta')->count());
    }

    public function test_validar_fit_y_fet_desde_la_bandeja_calcula_la_vocacion(): void
    {
        foreach (['fit', 'fet'] as $clave) {
            $this->pedir($this->completar($clave));
            $this->responder('validar', SolicitudValidacion::latest('id')->first());
        }

        $this->assertSame($this->zona->id, VocacionTuristicaTerritorio::sole()->zona_id);
    }

    /** Antes una Potencialidad con campos desactivados nunca aparecía como lista. */
    public function test_potencialidad_esta_completa_con_sus_campos_activos(): void
    {
        $campos = array_slice(array_values(array_filter(Schema::getColumnListing((new EvaluacionPotencialidad)->getTable()), EstadoZona::esColumnaDeCriterio(...))), 0, 3);
        PotencialidadCamposActivos::create(['zona_id' => $this->zona->id, 'campos_activos' => $campos]);
        $evaluacion = EvaluacionPotencialidad::create(['zona_id' => $this->zona->id, 'estado' => 'borrador', $campos[0] => 1, $campos[1] => 0]);
        $this->assertFalse((new Matriz($this->zona, 'potencialidad'))->completa());

        $evaluacion->update([$campos[2] => 2]);
        $this->assertTrue((new Matriz($this->zona, 'potencialidad'))->completa());
        $fila = (new EstadoZona($this->zona, $this->jefe))->filaDeClave('potencialidad');
        $this->assertTrue($fila->puedeValidar);
        $this->assertStringContainsString('3 de 3', $fila->detalle);

        PotencialidadCamposActivos::sole()->update(['campos_activos' => []]);
        $this->assertFalse((new Matriz($this->zona, 'potencialidad'))->completa());
    }

    public function test_cada_accion_es_de_quien_le_toca(): void
    {
        $matriz = $this->completar('fit');
        $admin  = $this->persona(User::ROL_ADMIN, $this->cliente);
        $this->pedir($matriz, $this->jefe)->assertForbidden();
        $this->pedir($matriz, $admin)->assertForbidden();
        $this->pedir($matriz);
        $solicitud = SolicitudValidacion::sole();

        foreach ([$this->luis, $admin] as $quien) {
            $this->responder('validar', $solicitud, quien: $quien)->assertForbidden();
            $this->responder('devolver', $solicitud, ['comentario' => 'x'], $quien)->assertForbidden();
            $this->get('/por-validar')->assertForbidden();
        }
        $this->responder('retirar', $solicitud, quien: $this->eva)->assertForbidden();

        // Ni desde otra zona de la misma persona.
        $otra = $this->zonaDe($this->cliente, $this->jefe, 'Otra');
        $this->actingAs($this->jefe)->patch(route('operativo.validacion.validar', [$otra->id, $solicitud->id]))->assertNotFound();
        $this->assertTrue($solicitud->refresh()->abierta());

        $this->responder('retirar', $solicitud, quien: $this->luis)->assertSessionHas('success');
        $this->assertSame('retirada', $solicitud->refresh()->estado);
        $this->pedir($matriz)->assertSessionHas('success');
    }

    public function test_la_bandeja_es_de_las_zonas_que_dirige(): void
    {
        $this->pedir($this->completar('fit'));
        $otro = $this->persona(User::ROL_JEFE, $this->cliente);
        $this->actingAs($otro)->get('/por-validar')->assertOk()->assertDontSee('El Cajas');
        $this->actingAs($this->jefe)->get('/mis-zonas')->assertSee('Por validar (1)');

        // Si cambia quien dirige, la solicitud no se pierde.
        $this->zona->update(['jefe_user_id' => $otro->id]);
        $this->actingAs($otro)->get('/por-validar')->assertSee('El Cajas');
        $this->actingAs($this->jefe)->get('/por-validar')->assertDontSee('El Cajas');
    }

    public function test_sin_jefe_no_se_puede_pedir(): void
    {
        $matriz = $this->completar('fit');
        $this->zona->update(['jefe_user_id' => null]);

        $this->actingAs($this->luis)->get($matriz->url())->assertSee('todavía no tiene quien la valide')->assertDontSee('Pedir validación');
        $this->pedir(new Matriz($this->zona->fresh(), 'fit'))->assertSessionHas('error');
    }

    public function test_los_correos_de_pedir_y_responder(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->pedir($this->completar('fit'), mensaje: 'Mira esto');
        $this->responder('devolver', SolicitudValidacion::sole(), ['comentario' => 'Corrige']);

        Mail::assertSent(Mensaje::class, fn ($m) => $m->hasTo($this->jefe->email) && in_array('«Mira esto»', $m->lineas, true));
        Mail::assertSent(Mensaje::class, fn ($m) => $m->hasTo($this->luis->email) && in_array('«Corrige»', $m->lineas, true));
        Mail::assertSentCount(2);
    }

    public function test_varias_peticiones_seguidas_son_un_solo_correo(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        foreach (['fit', 'fet', 'paisaje'] as $clave) {
            $this->pedir($this->completar($clave));
        }
        Mail::assertSentCount(1);
        $this->assertSame(3, $this->jefe->avisos()->count());

        // Ya los leyó: lo siguiente es noticia otra vez.
        $this->jefe->avisos()->update(['leido_at' => now()]);
        $this->pedir($this->completar('irritacion'));
        Mail::assertSentCount(2);

        $this->travel(61)->minutes();
        $this->pedir($this->completar('percepcion'));
        Mail::assertSentCount(3);
    }

    public function test_cada_devolucion_se_avisa_por_correo(): void
    {
        foreach (['fit', 'fet'] as $clave) {
            $this->pedir($this->completar($clave));
        }
        config(['mail.default' => 'smtp']);
        Mail::fake();
        foreach (SolicitudValidacion::all() as $solicitud) {
            $this->responder('devolver', $solicitud, ['comentario' => 'Corrige']);
        }
        Mail::assertSentCount(2);
    }

    public function test_tras_responder_se_ofrece_la_siguiente(): void
    {
        foreach (['fit', 'fet', 'paisaje'] as $clave) {
            $this->pedir($this->completar($clave));
        }
        [$fit, $fet, $paisaje] = SolicitudValidacion::orderBy('id')->get()->all();

        $this->actingAs($this->jefe)->followingRedirects()->patch(route('operativo.validacion.validar', [$this->zona->id, $fit->id]))
            ->assertSee('Siguiente: ' . $fet->deLaMatriz()->nombre())->assertSee($fet->deLaMatriz()->url(), false);
        $this->followingRedirects()->patch(route('operativo.validacion.devolver', [$this->zona->id, $fet->id]), ['comentario' => 'Corrige'])
            ->assertSee('Siguiente: ' . $paisaje->deLaMatriz()->nombre());
        $this->followingRedirects()->patch(route('operativo.validacion.validar', [$this->zona->id, $paisaje->id]))->assertDontSee('Siguiente: ');
    }

    public function test_el_mensaje_del_borrador_depende_de_quien_guarda(): void
    {
        $this->completar('fet');
        $this->assertSame('Borrador guardado. El Jefe de Zona debe validarlo.', session('success'));
        $this->actingAs($this->jefe)->post(route('operativo.evaluacion_fet.update', $this->zona->id), session()->getOldInput() + array_fill_keys(array_keys(\App\Matrices\Fet::todos()), 1))
            ->assertSessionHas('success', 'Borrador guardado. Está completo: ya puedes validarlo.');
        $clave = array_key_first(array_filter(Catalogo::ENTRADAS, fn ($e) => $e['varias'] === null));
        $this->post(route('operativo.producto.matriz.update', [$this->zona->id, $clave]), ProductoTest::completas($clave))
            ->assertSessionHas('success', 'Borrador guardado. Está completo: ya puedes validarlo.');
    }

    private function vista(Matriz $matriz): string
    {
        $html = $this->actingAs($this->jefe)->get($matriz->url())->assertOk()->getContent();
        $this->assertSame(1, preg_match('/name="vista" value="(\w{64})"/', $html, $m), $matriz->clave);

        return $m[1];
    }

    #[DataProvider('matrices')]
    public function test_sin_cambios_no_avisa_y_se_valida(string $clave): void
    {
        $this->pedir($this->completar($clave))->assertSessionHas('success');
        $solicitud = SolicitudValidacion::sole();
        $this->assertNotEmpty($solicitud->contenido);
        $this->assertSame([], $solicitud->cambios());

        $this->responder('validar', $solicitud, ['vista' => $this->vista($solicitud->deLaMatriz())])->assertSessionHas('success');
        $this->assertSame('validada', $solicitud->fresh()->estado);
    }

    public function test_el_jefe_ve_que_cambio_desde_que_se_la_pidieron(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        $this->actingAs($this->jefe)->get('/por-validar')->assertDontSee('Cambió después de pedirla');
        EvaluacionFit::sole()->update(['recursos_naturales' => 3]);

        $nombre = \App\Matrices\Fit::todos()['recursos_naturales']['nombre'];
        $this->get($matriz->url())->assertSee('Cambió después de pedirla:')->assertSee("{$nombre}: antes «1», ahora «3»");
        $this->get('/por-validar')->assertSee('Cambió después de pedirla.');
        $this->get('/mis-zonas')->assertSee('Cambió después de pedirla.');
        $this->actingAs($this->luis)->get($matriz->url())->assertDontSee('Cambió después de pedirla');

        // Lo vio y lo acepta.
        $this->responder('validar', SolicitudValidacion::sole(), ['vista' => $this->vista($matriz)])->assertSessionHas('success');
        $this->assertSame('confirmado', EvaluacionFit::sole()->estado);
    }

    public function test_no_se_valida_si_cambio_con_la_pagina_abierta(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        $vista = $this->vista($matriz);
        EvaluacionFit::sole()->update(['recursos_naturales' => 3]);

        foreach ([['vista' => $vista], [], ['vista' => ['x']]] as $datos) {
            $this->responder('validar', SolicitudValidacion::sole(), $datos)
                ->assertSessionHas('error', 'La matriz cambió mientras la mirabas. Revísala y vuelve a validar.');
        }
        $this->assertSame('borrador', EvaluacionFit::sole()->estado);
    }

    public function test_las_pedidas_antes_de_guardar_el_contenido_se_validan_igual(): void
    {
        $matriz = $this->completar('fit');
        $this->pedir($matriz);
        SolicitudValidacion::sole()->update(['contenido' => null]);
        EvaluacionFit::sole()->update(['recursos_naturales' => 3]);

        $this->actingAs($this->jefe)->get($matriz->url())->assertOk()->assertDontSee('Cambió después de pedirla');
        $this->responder('validar', SolicitudValidacion::sole())->assertSessionHas('success');
    }

    public function test_en_las_listas_dice_que_fila_cambio(): void
    {
        $this->pedir($this->completar('involucrados'));
        [$uno, $dos] = $this->zona->involucrados()->orderBy('id')->get()->all();
        $uno->update(['tiene_urgencia' => ! $uno->tiene_urgencia]);
        $nuevo = $dos->replicate()->fill(['nombre' => 'Guías']);
        $dos->delete();
        $nuevo->save();
        $this->assertEqualsCanonicalizing(["«{$uno->nombre}»: cambió", "«{$dos->nombre}»: ya no está", '«Guías»: es nuevo'], SolicitudValidacion::sole()->cambios());

        $this->pedir($this->completar('frecuentacion'));
        \App\Models\FrecuentacionConfig::sole()->update(['st' => 120.5]);
        $this->assertSame(['Superficie Territorial: antes «100», ahora «120.5»'], SolicitudValidacion::latest('id')->first()->cambios());
    }

    public function test_en_producto_y_con_muchos_cambios(): void
    {
        $clave = array_key_first(array_filter(Catalogo::ENTRADAS, fn ($e) => $e['varias'] === null));
        $matriz = $this->completar($clave);
        $this->pedir($matriz);
        $matriz->evaluacion->update(['observaciones' => 'Falta el acta']);
        $this->assertSame(['Observaciones: antes en blanco, ahora «Falta el acta»'], SolicitudValidacion::sole()->cambios());

        $fit = $this->completar('fit');
        $this->pedir($fit);
        EvaluacionFit::sole()->update(array_fill_keys(array_slice(array_keys(\App\Matrices\Fit::todos()), 0, 7), 2));
        $this->actingAs($this->jefe)->get($fit->url())->assertSee('Ver 2 cambios más');
    }

    public function test_una_lista_tampoco_se_valida_si_cambio_con_la_pagina_abierta(): void
    {
        foreach (['involucrados', 'frecuentacion'] as $clave) {
            $matriz = $this->completar($clave);
            $url    = route("operativo.{$clave}.index", $this->zona->id);
            $abre   = function () use ($url) {
                $this->assertSame(1, preg_match('/name="vista" value="(\w{64})"/', $this->actingAs($this->jefe)->get($url)->getContent(), $m));

                return $m[1];
            };
            $valida = fn (string $vista) => $this->from($url)->post(route("operativo.{$clave}.validar", $this->zona->id), ['vista' => $vista]);

            $vieja = $abre();
            $fila  = $clave === 'involucrados' ? $this->zona->involucrados()->first() : $this->zona->frecuentacionSitios()->first();
            $fila->update(['nombre' => 'Otro nombre']);

            $valida($vieja)->assertRedirect($url)->assertSessionHas('error', \App\Servicios\Contenido::CAMBIO);
            $this->assertFalse((new Matriz($this->zona, $clave))->validada());
            $valida($abre())->assertSessionHas('success');
            $this->assertTrue((new Matriz($this->zona, $clave))->validada());
        }
    }
}
