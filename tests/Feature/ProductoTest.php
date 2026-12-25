<?php

namespace Tests\Feature;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Producto\Escala;
use App\Matrices\Producto\Instrumento;
use App\Matrices\Registro;
use App\Models\EvaluacionProducto;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\EstadoProducto;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;
    private User $equipo;
    private User $admin;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        [$this->admin, $this->jefe, $this->equipo] = array_map($this->usuario(...), ['admin', 'jefe_zona', 'equipo']);
        $this->zona = $this->crearZona('Zona Uno', $this->jefe);
        $this->zona->equipo()->attach($this->equipo->id);
    }

    private function usuario(string $rol): User
    {
        return User::factory()->create(['role_id' => Role::where('nombre', $rol)->value('id')]);
    }

    private function crearZona(string $nombre, User $jefe): Zona
    {
        return Zona::create(['lugar_id' => DB::table('lugares')->value('id'), 'jefe_user_id' => $jefe->id, 'nombre' => $nombre]);
    }

    /** Respuestas válidas y completas para cualquier matriz del catálogo. */
    public static function completas(string $clave): array
    {
        $instrumento = Catalogo::instrumento($clave);

        if ($instrumento instanceof Escala) {
            return array_fill_keys(array_keys($instrumento->items()), $instrumento->maximo());
        }

        $fila = fn(array $campos) => array_map(fn(array $campo) => match ($campo['tipo']) {
            'texto', 'parrafo' => 'Texto de prueba',
            'fecha'            => '2026-12-25',
            'numero'           => $campo['min'] ?? 1 ?: 1,
            'opcion'           => array_key_first($campo['opciones']),
            'casillas'         => [array_key_first($campo['opciones'])],
        }, $campos);

        return array_map(fn(array $seccion) => match ($seccion['tipo']) {
            'campos'  => $fila($seccion['campos']),
            'tabla'   => [$fila($seccion['campos']), $fila($seccion['campos'])],
            'rejilla' => array_map(fn() => array_map(fn() => 10, $seccion['columnas']), $seccion['filas']),
        }, $instrumento->secciones());
    }

    private function crear(string $clave, string $estado = 'borrador', ?array $respuestas = null, string $nombre = '', ?Zona $zona = null): EvaluacionProducto
    {
        return EvaluacionProducto::create([
            'zona_id' => ($zona ?? $this->zona)->id, 'user_id' => $this->equipo->id, 'matriz' => $clave, 'estado' => $estado,
            'nombre'  => $nombre ?: (Catalogo::ENTRADAS[$clave]['varias'] ? 'Uno' : ''),
            'respuestas' => Catalogo::instrumento($clave)->limpiar($respuestas ?? self::completas($clave)),
        ]);
    }

    public static function matrices(): array
    {
        return array_combine(array_keys(Catalogo::ENTRADAS), array_map(fn($c) => [$c], array_keys(Catalogo::ENTRADAS)));
    }

    // ── Catálogo ─────────────────────────────────────────────────────────

    public function test_el_catalogo_es_coherente(): void
    {
        $iconos = array_column(Registro::ENTRADAS + Catalogo::ENTRADAS, 'icono');
        $this->assertCount(count(Catalogo::ENTRADAS), array_unique(array_column(Catalogo::ENTRADAS, 'icono')));
        $this->assertSame([], array_intersect(array_column(Catalogo::ENTRADAS, 'icono'), array_column(Registro::ENTRADAS, 'icono')));

        $fuente = file_get_contents(resource_path('views/components/icono.blade.php'));
        foreach ($iconos as $icono) {
            $this->assertMatchesRegularExpression("/'{$icono}'\s+=>/", $fuente);
        }

        foreach (Catalogo::ENTRADAS as $clave => $entrada) {
            $this->assertArrayHasKey($entrada['grupo'], Catalogo::GRUPOS);
            $this->assertLessThanOrEqual(40, strlen($clave));
            $this->assertInstanceOf(Instrumento::class, Catalogo::instrumento($clave));
        }
    }

    // ── Cada matriz, de punta a punta ────────────────────────────────────

    #[DataProvider('matrices')]
    public function test_se_rellena_se_valida_y_da_resultado(string $clave): void
    {
        $varias = Catalogo::ENTRADAS[$clave]['varias'] !== null;
        $lista  = route('operativo.producto.matriz.edit', [$this->zona, $clave]);

        $this->actingAs($this->jefe)->get($lista)->assertOk()->assertSee(Catalogo::ENTRADAS[$clave]['nombre']);

        if ($varias) {
            $this->post($lista, ['nombre' => 'Primero'])->assertRedirect();
            $evaluacion = EvaluacionProducto::sole();
        } else {
            $evaluacion = new EvaluacionProducto(['zona_id' => $this->zona->id, 'matriz' => $clave]);
        }

        $this->get($evaluacion->ruta('edit'))->assertOk()->assertSee('Guardar borrador');
        $this->get($evaluacion->ruta('resultados'))->assertOk()->assertSee('sin resultados');

        $datos = self::completas($clave) + ['accion_estado' => 'confirmado', 'nombre' => 'Primero', 'observaciones' => 'Vista en campo'];
        $this->post($evaluacion->ruta('update'), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect($evaluacion->ruta('resultados'));

        $guardada = EvaluacionProducto::sole();
        $this->assertSame('confirmado', $guardada->estado);
        $this->assertNotNull($guardada->resultado());

        $this->get($evaluacion->ruta('resultados'))->assertOk()
            ->assertSee($guardada->resultado()->bloques[0]->veredicto->cifra)
            ->assertSee('Vista en campo');
        $this->get(route('operativo.producto.panel', $this->zona))->assertOk()->assertSee('1 de 20');
        $this->assertStringStartsWith('%PDF', $this->get(route('operativo.producto.ficha', $this->zona))->assertOk()->getContent());

        // El formulario vuelve a abrirse con lo guardado.
        $this->get($evaluacion->ruta('edit'))->assertOk()->assertSee('Vista en campo');
    }

    #[DataProvider('matrices')]
    public function test_a_medias_se_guarda_pero_no_se_valida(string $clave): void
    {
        $evaluacion = $this->crear($clave, respuestas: []);
        $extra      = ['nombre' => 'Uno'];

        $this->actingAs($this->jefe)->from($evaluacion->ruta('edit'))
            ->post($evaluacion->ruta('update'), $extra + ['accion_estado' => 'confirmado'])
            ->assertRedirect($evaluacion->ruta('edit'))->assertSessionHasErrors();
        $this->assertSame('borrador', $evaluacion->fresh()->estado);
        $this->get($evaluacion->ruta('edit'))->assertOk()->assertSee('No se ha guardado');

        $this->post($evaluacion->ruta('update'), $extra)->assertSessionHasNoErrors()->assertRedirect($evaluacion->ruta('edit'));
        $this->assertNull($evaluacion->fresh()->resultado());
    }

    // ── Permisos y estados ───────────────────────────────────────────────

    public function test_el_equipo_y_el_admin_guardan_pero_no_validan(): void
    {
        foreach ([$this->equipo, $this->admin] as $usuario) {
            $this->actingAs($usuario)->post(
                route('operativo.producto.matriz.update', [$this->zona, 'porter']),
                self::completas('porter') + ['accion_estado' => 'confirmado']
            )->assertSessionHasNoErrors();

            $this->assertSame('borrador', EvaluacionProducto::sole()->estado);
        }
    }

    public function test_una_validada_solo_la_toca_el_jefe(): void
    {
        $evaluacion = $this->crear('porter', 'confirmado');
        $antes      = $evaluacion->respuestas;

        foreach ([$this->equipo, $this->admin] as $usuario) {
            $this->actingAs($usuario)->post($evaluacion->ruta('update'), [])->assertSessionHas('error');
            $this->get($evaluacion->ruta('edit'))->assertOk()->assertSee('solo lectura')->assertDontSee('Guardar borrador');
        }
        $this->assertSame($antes, $evaluacion->fresh()->respuestas);
        $this->assertSame('confirmado', $evaluacion->fresh()->estado);

        $this->actingAs($this->jefe)->get($evaluacion->ruta('edit'))->assertSee('Guardarla la devolverá a borrador');
        $this->post($evaluacion->ruta('update'), self::completas('porter') + ['accion_estado' => 'borrador']);
        $this->assertSame('borrador', $evaluacion->fresh()->estado);
    }

    public function test_no_se_llega_a_una_evaluacion_desde_otra_zona_ni_otra_matriz(): void
    {
        $otroJefe = $this->usuario('jefe_zona');
        $otra     = $this->crearZona('Zona Dos', $otroJefe);
        $ajena    = $this->crear('food', nombre: 'Ajeno', zona: $otra);

        $this->actingAs($this->jefe);
        $this->get(route('operativo.producto.panel', $otra))->assertForbidden();
        $this->get($ajena->ruta('edit'))->assertForbidden();

        foreach (['get' => 'edit', 'post' => 'update', 'delete' => 'destroy'] as $verbo => $accion) {
            $this->{$verbo}(route("operativo.producto.evaluacion.{$accion}", [$this->zona, 'food', $ajena->id]))->assertNotFound();
        }
        $this->actingAs($otroJefe)->get(route('operativo.producto.evaluacion.edit', [$otra, 'mier_t', $ajena->id]))->assertNotFound();
        $this->assertModelExists($ajena);
    }

    public function test_las_direcciones_que_no_existen_dan_404(): void
    {
        $porter = $this->crear('porter');
        $this->actingAs($this->jefe);

        $this->get("/operativo/zona/{$this->zona->id}/producto/inventada")->assertNotFound();
        $this->get(route('operativo.producto.evaluacion.edit', [$this->zona, 'porter', $porter->id]))->assertNotFound();
        $this->get(route('operativo.producto.matriz.resultados', [$this->zona, 'food']))->assertNotFound();
        $this->get(route('operativo.producto.evaluacion.edit', [$this->zona, 'food', 999]))->assertNotFound();
    }

    // ── Varias por zona ──────────────────────────────────────────────────

    public function test_dos_evaluaciones_no_pueden_llamarse_igual_en_la_misma_matriz(): void
    {
        $this->crear('food', nombre: 'Café Uno');
        $otra = $this->crear('food', nombre: 'Café Dos');
        $this->actingAs($this->equipo);

        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'food']), ['nombre' => 'Café Uno'])->assertSessionHasErrors('nombre');
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'food']), ['nombre' => ' '])->assertSessionHasErrors('nombre');
        $this->post($otra->ruta('update'), ['nombre' => 'Café Uno'])->assertSessionHasErrors('nombre');
        // Conservar el propio nombre no es repetirlo.
        $this->post($otra->ruta('update'), ['nombre' => 'Café Dos'])->assertSessionHasNoErrors();
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'emprendimientos']), ['nombre' => 'Café Uno'])->assertSessionHasNoErrors();
    }

    public function test_se_borra_un_borrador_y_una_validada_solo_el_jefe(): void
    {
        $borrador = $this->crear('food', nombre: 'A');
        $validada = $this->crear('food', 'confirmado', nombre: 'B');

        $this->actingAs($this->equipo)->delete($borrador->ruta('destroy'))->assertSessionHas('success');
        $this->assertModelMissing($borrador);

        $this->delete($validada->ruta('destroy'))->assertSessionHas('error');
        $this->assertModelExists($validada);

        $this->actingAs($this->jefe)->delete($validada->ruta('destroy'));
        $this->assertModelMissing($validada);
    }

    public function test_una_matriz_con_varias_esta_validada_cuando_lo_estan_todas(): void
    {
        $this->crear('food', 'confirmado', nombre: 'A');
        $this->assertSame('validada', (new EstadoProducto($this->zona, $this->jefe))->fila('food')->estado);

        $this->crear('food', nombre: 'B');
        $fila = (new EstadoProducto($this->zona, $this->jefe))->fila('food');
        $this->assertSame('borrador', $fila->estado);
        $this->assertStringContainsString('2 establecimientos · 1 con la evaluación validada', $fila->detalle);
        $this->assertSame('1 lista para validar', $fila->avisoValidacion);
    }

    // ── Entrada ──────────────────────────────────────────────────────────

    public function test_rechaza_valores_fuera_de_la_escala(): void
    {
        $campo = array_key_first(Catalogo::instrumento('experiencia')->items());
        $this->actingAs($this->jefe);

        foreach (['4', '0', 'abc', '1.5', ['1']] as $malo) {
            $this->post(route('operativo.producto.matriz.update', [$this->zona, 'experiencia']), [$campo => $malo])->assertSessionHasErrors($campo);
        }
        $this->assertDatabaseCount('evaluaciones_producto', 0);
    }

    /** «+2» pasa la regla integer, y Rule::in daba «03» por «3»: guardados tal cual rompían resultados, panel y ficha. */
    public function test_un_numero_escrito_raro_se_normaliza_o_se_rechaza(): void
    {
        $this->actingAs($this->jefe);

        $datos = self::completas('autenticidad');
        $campo = array_key_first($datos);
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'autenticidad']), [$campo => '+2', 'accion_estado' => 'confirmado'] + $datos)
            ->assertSessionHasNoErrors();
        $this->assertSame(2, EvaluacionProducto::sole()->respuestas[$campo]);

        foreach (['matriz.resultados' => ['autenticidad'], 'panel' => [], 'ficha' => []] as $ruta => $mas) {
            $this->get(route("operativo.producto.{$ruta}", [$this->zona, ...$mas]))->assertOk();
        }

        $fila = self::completas('oportunidades')['oportunidades'][0];
        foreach (['03', '3.0', '+3', '3e0'] as $malo) {
            $this->post(route('operativo.producto.matriz.update', [$this->zona, 'oportunidades']), ['oportunidades' => [['impacto' => $malo] + $fila]])
                ->assertSessionHasErrors('oportunidades.0.impacto');
        }
    }

    public function test_dos_primeros_guardados_a_la_vez_no_fallan(): void
    {
        // La fila rival aparece justo después de mirar si ya existe, una sola vez.
        $rival = function (string $matriz, string $estado, string $nombre = '') {
            $pendiente = true;
            DB::listen(function ($consulta) use (&$pendiente, $matriz, $estado, $nombre) {
                if ($pendiente && preg_match('/^select .*evaluaciones_producto/', $consulta->sql)) {
                    $pendiente = false;
                    DB::table('evaluaciones_producto')->insert([
                        'zona_id' => $this->zona->id, 'matriz' => $matriz, 'nombre' => $nombre,
                        'user_id' => $this->jefe->id, 'estado' => $estado, 'respuestas' => '{}',
                    ]);
                }
            });
        };
        $this->actingAs($this->equipo);
        $datos = self::completas('experiencia');

        $rival('experiencia', 'borrador');
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'experiencia']), $datos)->assertSessionHas('success');
        $this->assertSame($datos, EvaluacionProducto::sole()->respuestas);

        $rival('porter', 'confirmado');
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'porter']), self::completas('porter'))->assertSessionHas('error');
        $this->assertTrue(EvaluacionProducto::where('matriz', 'porter')->sole()->validada());

        $rival('food', 'borrador', 'Hostal');
        $this->post(route('operativo.producto.matriz.update', [$this->zona, 'food']), ['nombre' => 'Hostal'])->assertSessionHasErrors('nombre');
    }

    public function test_una_lista_o_un_texto_roto_donde_va_un_texto_no_rompen_nada(): void
    {
        $this->actingAs($this->jefe);
        $ruta = route('operativo.producto.matriz.edit', [$this->zona, 'arquetipo']);

        foreach (['observaciones' => ['x'], 'accion_estado' => ['x'], 'persona' => ['nombre' => "a\xffb\0"]] as $campo => $malo) {
            $this->from($ruta)->post($ruta, [$campo => $malo])->assertRedirect();
            $this->get($ruta)->assertOk();
        }

        $lista = route('operativo.producto.matriz.edit', [$this->zona, 'food']);
        $this->from($lista)->post($lista, ['nombre' => ['x']])->assertSessionHasErrors('nombre');
        $this->get($lista)->assertOk();
    }

    public function test_los_errores_dicen_que_pasa_y_en_espanol(): void
    {
        $this->actingAs($this->jefe);
        $enviar = fn(string $clave, array $datos) => $this->followingRedirects()
            ->from($ruta = route('operativo.producto.matriz.edit', [$this->zona, $clave]))->post($ruta, $datos);

        $enviar('pronostico', ['historico' => ['ene' => ['a1' => '-5']]])->assertSee('debe ser como mínimo 0');
        $enviar('bcg', ['productos' => [['lider' => 'x']]])
            ->assertSee('debe ser un n')->assertDontSee('must be');
    }

    /** Las filas vacías se descartan antes de validar, así el error señala la fila que se repinta. */
    public function test_las_filas_vacias_no_cuentan_y_el_error_cae_en_la_suya(): void
    {
        $buena = ['nombre' => 'Tour', 'expectativa' => 'fuerte', 'mercado' => 'nuevo', 'producto' => 'nuevo'];
        $vacia = ['nombre' => '', 'expectativa' => '', 'mercado' => '', 'producto' => ''];
        $ruta  = route('operativo.producto.matriz.update', [$this->zona, 'ansoff']);
        $this->actingAs($this->jefe);

        $this->from($ruta)->post($ruta, ['productos' => [3 => $vacia, 5 => $buena, 9 => ['nombre' => 'Mal', 'mercado' => 'otro'] + $buena]])
            ->assertSessionHasErrors('productos.1.mercado')->assertSessionDoesntHaveErrors('productos.0.mercado');
        $this->get($ruta)->assertOk()->assertSee('Mal');

        $this->post($ruta, ['productos' => [3 => $vacia, 5 => $buena]])->assertSessionHasNoErrors();
        $this->assertSame([$buena], EvaluacionProducto::sole()->respuestas['productos']);

        $this->post($ruta, ['productos' => array_fill(0, 22, $buena)])->assertSessionHasErrors('productos');
        $this->post($ruta, ['productos' => 'nada'])->assertSessionHasNoErrors();
        $this->assertSame([], EvaluacionProducto::sole()->respuestas['productos']);
    }

    public function test_un_texto_no_se_ejecuta_como_html(): void
    {
        $datos = self::completas('propuesta_valor');
        $datos['valor']['productos'] = '<script>alert(1)</script>';
        $this->crear('propuesta_valor', 'confirmado', $datos);
        $this->crear('oportunidades', 'confirmado', ['oportunidades' => [['nombre' => '</script><b>x', 'descripcion' => 'd', 'impacto' => '3', 'probabilidad' => '3', 'observacion' => null]]]);
        $this->actingAs($this->jefe);

        $this->get(route('operativo.producto.matriz.resultados', [$this->zona, 'propuesta_valor']))->assertDontSee('<script>alert(1)', false);
        $this->get(route('operativo.producto.matriz.edit', [$this->zona, 'oportunidades']))->assertDontSee('</script><b>x', false);
        $this->get(route('operativo.producto.ficha', $this->zona))->assertOk();
    }

    // ── Zona, tableros y ficha ───────────────────────────────────────────

    public function test_la_zona_tiene_dos_modulos_con_su_avance(): void
    {
        $this->crear('porter', 'confirmado');
        $this->actingAs($this->equipo);

        foreach (['operativo.zona.panel', 'operativo.producto.panel'] as $ruta) {
            $this->get(route($ruta, $this->zona))->assertOk()
                ->assertSeeInOrder(['Diagnóstico', '0 de 10', 'Producto', '1 de 20']);
        }
    }

    public function test_los_tableros_cuentan_producto_aparte(): void
    {
        $this->crear('porter', 'confirmado');
        $this->crear('bcg');

        $this->actingAs($this->jefe)->get('/mis-zonas')->assertOk()->assertSee('Producto: 1 de 20, 1 en borrador');
        $this->actingAs($this->admin)->get('/admin/zonas')->assertOk()->assertSee('y 1 de 20 de Producto');
        $this->get('/admin/dashboard')->assertOk()->assertSee('1 / 20')->assertSee('1 matriz en borrador');
    }

    public function test_el_siguiente_paso_lleva_a_lo_ultimo_que_se_toco_en_producto(): void
    {
        $this->crear('porter', respuestas: []);

        $this->actingAs($this->equipo)->get('/mis-zonas')->assertOk()
            ->assertSee('Sigue por aquí')->assertSee('Fuerzas de Porter')
            ->assertSee('Todavía sin empezar');
    }

    public function test_el_numero_de_consultas_no_depende_de_cuantas_evaluaciones_haya(): void
    {
        $contar = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->jefe->fresh())->get(route('operativo.producto.panel', $this->zona))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->crear('porter');
        $pocas = $contar();
        foreach (['bcg', 'ansoff', 'ciclo_vida', 'mier_t', 'food'] as $clave) {
            $this->crear($clave, 'confirmado');
        }
        $this->crear('food', nombre: 'Dos');

        $this->assertSame($pocas, $contar());
    }

    public function test_la_ficha_solo_lleva_lo_validado(): void
    {
        $this->crear('porter', 'confirmado');
        $this->crear('food', 'confirmado', nombre: 'Café Validado');
        $this->crear('food', nombre: 'Café Borrador');

        $html = view('operativo.producto.ficha-pdf', \App\Servicios\FichaProducto::datos($this->zona->fresh(), $this->jefe))->render();

        $this->assertStringContainsString('Café Validado', $html);
        $this->assertStringNotContainsString('Café Borrador', $html);
        $this->assertStringContainsString('Alta presión competitiva', $html);
        $this->assertStringContainsString('Matriz BCG', substr($html, strpos($html, 'Pendientes')));
    }

    /** dompdf recorta una fila más alta que la página: un texto largo no puede ir en una tabla. */
    public function test_un_texto_largo_no_va_en_una_fila_de_la_ficha(): void
    {
        $datos = self::completas('arquetipo');
        $datos['persona']['descripcion'] = str_repeat('palabra ', 600) . 'FINAL';
        $this->crear('arquetipo', 'confirmado', $datos);

        $html = view('operativo.producto.ficha-pdf', \App\Servicios\FichaProducto::datos($this->zona->fresh(), $this->jefe))->render();

        $this->assertMatchesRegularExpression('#<p>(?:(?!</p>).)*FINAL</p>#s', $html);
        $this->assertDoesNotMatchRegularExpression('#<td>(?:(?!</td>).)*FINAL#s', $html);
    }

    public function test_borrar_la_zona_se_lleva_sus_evaluaciones(): void
    {
        $this->crear('porter');
        $this->zona->delete();
        $this->assertDatabaseCount('evaluaciones_producto', 0);
    }

    public function test_un_diagnostico_terminado_no_esta_parado_por_no_empezar_producto(): void
    {
        $zona    = $this->zona->load('jefe');
        $edicion = [$zona->id => ['fecha' => now()->subDays(90), 'quien' => null]];
        $p       = fn(int $hechas, int $total) => [$zona->id => ['hechas' => $hechas, 'borradores' => 0, 'sin_empezar' => $total - $hechas, 'total' => $total]];
        $avisos  = fn(array $diagnostico, array $producto) => array_column(
            \App\Servicios\AvisosAdmin::de(collect([$zona]), $diagnostico, $edicion, $producto), 'tipo'
        );

        $this->assertSame([], $avisos($p(10, 10), $p(0, 20)));
        $this->assertSame(['parada'], $avisos($p(10, 10), $p(1, 20)));
        $this->assertSame(['parada'], $avisos($p(3, 10), $p(0, 20)));
    }

    public function test_una_definicion_larga_va_plegada_y_una_corta_a_la_vista(): void
    {
        $abrir = fn(string $matriz) => $this->actingAs($this->jefe)
            ->get(route('operativo.producto.matriz.edit', [$this->zona->id, $matriz]))->assertOk()->getContent();

        // Las veinte de Competitividad son párrafos; las de Porter, frases.
        $criterios = '/<span id="criterio-[^>]+>[^<]+<\/span>\s*<span[^>]*>(Qué significa|Más detalle)/u';
        $this->assertSame(20, preg_match_all($criterios, $abrir('competitividad')));
        $this->assertSame(0, preg_match_all($criterios, $abrir('porter')));

        // Sin título el texto es la pregunta: lo que la explica se pliega, pero no se pierde.
        $html = $abrir('economia_social');
        $this->assertGreaterThan(0, preg_match_all($criterios, $html));
        $this->assertStringContainsString('Esto construye confianza', $html);
    }
}
