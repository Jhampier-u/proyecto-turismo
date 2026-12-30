<?php

namespace Tests\Feature;

use App\Http\Controllers\Plataforma\CursoController;
use App\Matrices\Irritacion;
use App\Models\Bitacora;
use App\Models\Certificado;
use App\Models\Curso;
use App\Models\Documento;
use App\Models\Licencia;
use App\Models\Organizacion;
use App\Models\Tutoria;
use App\Models\User;
use App\Servicios\GuiaRapida;
use App\Servicios\Manual;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaClientes;
use Tests\TestCase;

class FormacionTest extends TestCase
{
    use CreaClientes, RefreshDatabase;

    private Organizacion $cliente;
    private Organizacion $otro;
    private User $super;
    private User $admin;
    private User $jefe;
    private User $luis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);
        $this->travelTo('2027-03-10 15:00:00');
        Storage::fake(config('filesystems.default'));
        $this->cliente = $this->cliente('GAD de Gualaceo');
        $this->otro    = $this->cliente('GAD de Paute');
        $this->super   = $this->persona(User::ROL_SUPERADMIN);
        $this->admin   = $this->persona(User::ROL_ADMIN, $this->cliente, ['name' => 'Ana Admin']);
        $this->jefe    = $this->persona(User::ROL_JEFE, $this->cliente, ['name' => 'Jorge Jefe']);
        $this->luis    = $this->persona(User::ROL_EQUIPO, $this->cliente, ['name' => 'Luis Campo']);
    }

    private function licencia(array $datos = []): void
    {
        $this->cliente->licencia()->create($datos + ['herramientas' => ['paisaje'], 'inicio' => '2027-01-01', 'fin' => '2027-12-31']);
        foreach ([$this->cliente, $this->admin, $this->jefe, $this->luis] as $modelo) {
            $modelo->unsetRelations();
        }
    }

    private function curso(array $datos = [], array $fechas = ['2027-03-08', '2027-03-10'], ?Organizacion $cliente = null): Curso
    {
        $curso = Curso::forceCreate($datos + ['organizacion_id' => ($cliente ?? $this->cliente)->id, 'titulo' => 'Uso de la aplicación', 'horas' => 8]);
        foreach ($fechas as $fecha) {
            $curso->sesiones()->create(['fecha' => $fecha, 'desde' => '09:00', 'hasta' => '11:00']);
        }

        return $curso;
    }

    private function datosCurso(array $cambios = []): array
    {
        return $cambios + [
            'organizacion_id' => $this->cliente->id, 'titulo' => 'Curso nuevo', 'modalidad' => 'linea', 'lugar' => 'https://ejemplo.test/sala',
            'horas' => 4, 'cupo' => '', 'asistencia_minima' => 80,
            'sesiones' => [['id' => '', 'fecha' => '2027-04-01', 'desde' => '09:00', 'hasta' => '11:00']],
        ];
    }

    private function certificado(?User $persona = null, ?Curso $curso = null): Certificado
    {
        $persona ??= $this->luis;
        $curso   ??= $this->curso();
        $curso->inscritos()->syncWithoutDetaching([$persona->id]);
        $curso->sesiones->each(fn ($s) => $s->asistentes()->syncWithoutDetaching([$persona->id]));
        $this->actingAs($this->super)->post("/plataforma/cursos/{$curso->id}/certificados")->assertSessionHas('success');

        return Certificado::latest('id')->first();
    }

    // ── Guías y manuales ─────────────────────────────────────────────────

    public function test_cada_rol_entra_en_formacion_y_ve_su_guia(): void
    {
        foreach (['admin' => $this->admin, 'jefe' => $this->jefe, 'equipo' => $this->luis] as $rol => $persona) {
            $this->actingAs($persona)->get('/formacion')->assertOk()->assertSee("/formacion/guia/{$rol}");
            $this->get('/dashboard');
            foreach (GuiaRapida::ROLES as $clave => $guia) {
                $this->get("/formacion/guia/{$clave}")->assertOk()->assertSeeInOrder(array_keys($guia['pasos']));
            }
        }
        $this->get('/formacion/guia/otra')->assertNotFound();
        $this->actingAs($this->super)->get('/formacion')->assertRedirect('/plataforma/formacion');
    }

    /** Nombrar un botón que no existe es peor que no nombrarlo. */
    public function test_las_guias_nombran_lo_que_hay_en_pantalla(): void
    {
        $vistas = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))->map->getContents()->implode("\n");

        foreach (GuiaRapida::ROLES as $guia) {
            preg_match_all('/«([^»]+)»/u', implode(' ', $guia['pasos']), $nombres);
            foreach ($nombres[1] as $nombre) {
                $this->assertStringContainsString($nombre, $vistas);
            }
        }
    }

    /** Un criterio que se añada a una matriz tiene que salir solo en su manual. */
    public function test_cada_manual_trae_todos_sus_criterios(): void
    {
        $this->assertCount(11, Manual::matrices());
        $cuantos = [
            'inventario' => 8, 'fit' => $this->contar(\App\Matrices\Fit::BLOQUES), 'fet' => $this->contar(\App\Matrices\Fet::BLOQUES),
            'potencialidad' => 156, 'paisaje' => $this->contar(\App\Matrices\Paisaje::CATEGORIAS),
            'valoracion_territorial' => count(\App\Matrices\ValoracionTerritorial::CT) + count(\App\Matrices\ValoracionTerritorial::UC),
            'percepcion' => collect(\App\Matrices\Percepcion::$categorias)->sum(fn ($c) => count($c['items'])),
            'concentracion' => count(\Illuminate\Support\Arr::flatten([\App\Matrices\Concentracion::ATRACTIVOS, \App\Matrices\Concentracion::PLANTA])),
            'irritacion' => count(Irritacion::ETIQUETAS), 'involucrados' => 11, 'frecuentacion' => 3,
        ];

        foreach (Manual::matrices() as $clave => $entrada) {
            $m = Manual::de($clave);
            $this->assertNotEmpty($m['responder'], $clave);
            $total = array_sum(array_map(fn ($b) => count($b['criterios']), $m['bloques']));
            $this->assertSame($cuantos[$clave], $total, $clave);

            foreach (['manual', 'ficha'] as $vista) {
                $html = view("formacion.pdf.{$vista}", ['m' => $m])->render();
                $this->assertStringContainsString(e($entrada['nombre']), $html);
                foreach ($clave === 'frecuentacion' ? [] : $m['bloques'] as $bloque) {
                    foreach ($bloque['criterios'] as $criterio) {
                        $this->assertStringContainsString(e($criterio['nombre']), $html, "{$vista} de {$clave}");
                        foreach ($criterio['niveles'] as $texto) {
                            $this->assertStringContainsString(e($texto), $html, "{$vista} de {$clave}");
                        }
                    }
                }
            }
        }
    }

    private function contar(array $bloques): int
    {
        return array_sum(array_map(fn ($b) => count($b['criterios']), $bloques));
    }

    public function test_los_manuales_y_las_fichas_son_pdf(): void
    {
        $this->actingAs($this->luis);
        foreach (['paisaje', 'frecuentacion', 'involucrados', 'inventario'] as $clave) {
            foreach (['manual', 'ficha'] as $cual) {
                $r = $this->get("/formacion/{$cual}/{$clave}.pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
                $this->assertStringStartsWith('%PDF', $r->getContent());
            }
        }
        $this->get('/formacion/manual/vocacion.pdf')->assertNotFound();
        $this->get('/formacion/manual/nada.pdf')->assertNotFound();
    }

    public function test_el_manual_depende_de_la_licencia(): void
    {
        $this->actingAs($this->luis)->get('/formacion')->assertSee('/formacion/manual/fit.pdf');

        $this->licencia();
        $this->get('/formacion')->assertSee('No está incluido en tu licencia')->assertDontSee('/formacion/manual/');
        $this->get('/formacion/manual/paisaje.pdf')->assertRedirect('/formacion')->assertSessionHas('error');
        $this->get('/formacion/ficha/paisaje.pdf')->assertRedirect('/formacion');
        $this->get('/formacion/guia/equipo')->assertOk();

        $this->cliente->licencia()->first()->update(['herramientas' => ['paisaje', Licencia::DOCUMENTACION]]);
        $this->luis->unsetRelations();
        $this->get('/formacion')->assertSee('/formacion/manual/paisaje.pdf')->assertDontSee('/formacion/manual/fit.pdf');
        $this->get('/formacion/ficha/paisaje.pdf')->assertOk();
        $this->get('/formacion/manual/fit.pdf')->assertRedirect('/formacion');
    }

    // ── Documentos ───────────────────────────────────────────────────────

    public function test_la_biblioteca_se_sube_en_privado_y_se_descarga_segun_licencia(): void
    {
        $this->actingAs($this->super)->post('/plataforma/documentos', [
            'titulo' => 'Modelo de informe', 'archivo' => UploadedFile::fake()->create('a.pdf', 200, 'application/pdf'), 'con_manual' => '1',
        ])->assertSessionHasNoErrors();
        $this->post('/plataforma/documentos', ['titulo' => 'Bienvenida', 'archivo' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')]);
        [$modelo, $bienvenida] = Documento::orderBy('id')->get()->all();
        $this->assertTrue($modelo->con_manual);

        $this->licencia();
        $this->actingAs($this->luis)->get('/formacion')->assertSee('Bienvenida')->assertSee('PDF, 10 KB')->assertDontSee('Modelo de informe');
        $this->assertSame('PDF, 1,5 MB', (new Documento(['extension' => 'pdf', 'tamano' => 1572864]))->peso());
        $this->get("/formacion/documentos/{$modelo->id}")->assertNotFound();
        $this->get("/formacion/documentos/{$bienvenida->id}")->assertDownload('bienvenida.pdf');

        $this->actingAs($this->super)->delete("/plataforma/documentos/{$modelo->id}")->assertSessionHas('success');
        Storage::assertMissing($modelo->ruta);
        $this->assertModelMissing($modelo);
    }

    /** En Windows los permisos de un archivo no dicen nada: se mira qué se le pide al disco. */
    public function test_un_documento_se_guarda_como_privado(): void
    {
        $disco = \Mockery::mock(Storage::disk());
        $disco->shouldReceive('putFileAs')->once()
            ->withArgs(fn ($carpeta, $archivo, $nombre, $opciones) => ($opciones['visibility'] ?? null) === 'private')->andReturn('documentos/a.pdf');
        Storage::set(config('filesystems.default'), $disco);

        $this->actingAs($this->super)->post('/plataforma/documentos', ['titulo' => 'A', 'archivo' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')])->assertSessionHas('success');
    }

    public function test_solo_se_suben_archivos_conocidos_y_que_quepan(): void
    {
        $this->actingAs($this->super);
        foreach ([UploadedFile::fake()->create('a.html', 1, 'text/html'), UploadedFile::fake()->create('a.pdf', Documento::MAXIMO + 1, 'application/pdf'), 'texto'] as $archivo) {
            $this->post('/plataforma/documentos', ['titulo' => 'X', 'archivo' => $archivo])->assertSessionHasErrorsIn('documento', 'archivo');
        }
        $this->assertSame(0, Documento::count());
        $this->assertMatchesRegularExpression('/upload_max_filesize\s*=\s*20M/', file_get_contents(base_path('Dockerfile')));
    }

    public function test_el_material_de_un_curso_es_de_quien_va(): void
    {
        $curso = $this->curso();
        $this->actingAs($this->super)->post('/plataforma/documentos', ['curso_id' => $curso->id, 'titulo' => 'Diapositivas', 'con_manual' => '1', 'archivo' => UploadedFile::fake()->create('d.pdf', 5, 'application/pdf')]);
        $doc = Documento::sole();
        $this->assertFalse($doc->con_manual);

        $ajeno = $this->persona(User::ROL_ADMIN, $this->otro);
        $this->actingAs($ajeno)->get("/formacion/documentos/{$doc->id}")->assertNotFound();
        $this->actingAs($this->luis)->get("/formacion/documentos/{$doc->id}")->assertNotFound();
        $this->get('/formacion')->assertDontSee('Diapositivas');
        $curso->inscritos()->attach($this->luis);
        $this->get("/formacion/documentos/{$doc->id}")->assertOk();
        $this->actingAs($this->admin)->get("/formacion/documentos/{$doc->id}")->assertOk();
    }

    // ── Cursos ───────────────────────────────────────────────────────────

    public function test_nuestro_equipo_crea_un_curso_y_el_cliente_se_entera(): void
    {
        $this->actingAs($this->super)->get("/plataforma/cursos/create?cliente={$this->cliente->id}")->assertOk()->assertSee('GAD de Gualaceo');
        $this->post('/plataforma/cursos', $this->datosCurso())->assertSessionHasNoErrors()->assertRedirect('/plataforma/cursos/' . Curso::sole()->id);

        $curso = Curso::sole();
        $this->assertSame([$this->cliente->id, null, 1], [$curso->organizacion_id, $curso->cupo, $curso->sesiones()->count()]);
        $this->assertStringContainsString('Curso nuevo', $this->admin->avisos()->sole()->texto);
        $this->assertSame(0, $this->luis->avisos()->count());
        $this->get("/plataforma/cursos/{$curso->id}")->assertOk()->assertSee('Nadie todavía');
        $this->get("/plataforma/cursos/{$curso->id}/edit")->assertOk()->assertDontSee('name="organizacion_id"', false);
    }

    public function test_un_curso_mal_escrito_no_se_guarda(): void
    {
        $this->actingAs($this->super);
        foreach ([
            'sesiones'         => ['sesiones' => []],
            'sesiones.0.hasta' => ['sesiones' => [['fecha' => '2027-04-01', 'desde' => '11:00', 'hasta' => '09:00']]],
            'sesiones.0.fecha' => ['sesiones' => [['fecha' => 'mañana', 'desde' => '09:00', 'hasta' => '11:00']]],
            'horas'            => ['horas' => 0],
            'modalidad'        => ['modalidad' => 'telepatía'],
            'organizacion_id'  => ['organizacion_id' => 9999],
        ] as $campo => $mal) {
            $this->post('/plataforma/cursos', $this->datosCurso($mal))->assertSessionHasErrors($campo);
        }
        $muchas = array_fill(0, CursoController::MAX_SESIONES + 1, ['fecha' => '2027-04-01', 'desde' => '09:00', 'hasta' => '11:00']);
        $this->post('/plataforma/cursos', $this->datosCurso(['sesiones' => $muchas]))->assertSessionHasErrors('sesiones');
        $this->assertSame(0, Curso::count());
        $this->from('/plataforma/cursos/create')->followingRedirects()->post('/plataforma/cursos', $this->datosCurso(['sesiones' => 'texto']))->assertOk();
    }

    public function test_editar_conserva_la_asistencia_y_avisa_solo_si_cambia_algo(): void
    {
        $curso = $this->curso(['modalidad' => 'presencial', 'lugar' => 'Sala']);
        [$una, $dos] = $curso->sesiones->all();
        $curso->inscritos()->attach($this->luis);
        $una->asistentes()->attach($this->luis);
        $fila  = fn ($s, $c = []) => $c + ['id' => $s->id, 'fecha' => $s->fecha->toDateString(), 'desde' => $s->desde, 'hasta' => $s->hasta];
        $envia = fn (array $c) => $this->actingAs($this->super)->put("/plataforma/cursos/{$curso->id}", $this->datosCurso($c + ['modalidad' => 'presencial', 'lugar' => 'Sala', 'organizacion_id' => $this->otro->id]));

        $envia(['sesiones' => [$fila($una), $fila($dos)]])->assertSessionHasNoErrors();
        $this->assertSame(0, $this->luis->avisos()->count());
        $this->assertSame($this->cliente->id, $curso->refresh()->organizacion_id);

        $envia(['titulo' => 'Otro', 'sesiones' => [$fila($dos)]])->assertSessionHasErrors('sesiones');
        $this->assertSame([2, 'Curso nuevo'], [$curso->sesiones()->count(), $curso->refresh()->titulo]);

        $envia(['sesiones' => [$fila($una, ['fecha' => '2027-03-09'])]])->assertSessionHasNoErrors();
        $this->assertSame([$una->id], $curso->sesiones()->pluck('id')->all());
        $this->assertSame(1, $una->asistentes()->count());
        $this->assertSame(1, $this->luis->avisos()->count());

        $curso->inscritos()->attach($this->jefe);
        $envia(['cupo' => 1, 'sesiones' => [$fila($una)]])->assertSessionHasErrors('cupo');
    }

    public function test_una_sesion_de_otro_curso_no_se_puede_robar(): void
    {
        $curso = $this->curso();
        $ajena = $this->curso([], ['2027-05-01'])->sesiones->first();
        $this->actingAs($this->super)->put("/plataforma/cursos/{$curso->id}", $this->datosCurso(['sesiones' => [['id' => $ajena->id, 'fecha' => '2027-06-01', 'desde' => '09:00', 'hasta' => '10:00']]]));
        $this->assertSame('2027-05-01', $ajena->refresh()->fecha->toDateString());
    }

    public function test_la_administracion_del_cliente_elige_quien_va(): void
    {
        $curso = $this->curso(['cupo' => 2]);
        $ajeno = $this->persona(User::ROL_EQUIPO, $this->otro, ['name' => 'Persona Ajena']);
        $this->actingAs($this->admin)->get("/formacion/cursos/{$curso->id}")->assertOk()->assertSee('Luis Campo')->assertDontSee('Persona Ajena');

        $this->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->luis->id, $ajeno->id, $this->super->id]])->assertSessionHas('success');
        $this->assertSame([$this->luis->id], $curso->inscritos()->pluck('users.id')->all());
        $this->assertSame([1, 0], [$this->luis->avisos()->count(), $ajeno->avisos()->count()]);

        $this->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->luis->id, $this->jefe->id, $this->admin->id]])->assertSessionHasErrors('personas');
        $this->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->luis->id, $this->jefe->id]])->assertSessionHasNoErrors();
        $this->assertSame([1, 1], [$this->luis->avisos()->count(), $this->jefe->avisos()->count()]);

        $curso->sesiones->first()->asistentes()->attach([$this->luis->id, $this->jefe->id]);
        $this->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->jefe->id]]);
        $this->assertSame([$this->jefe->id], DB::table('curso_asistencias')->pluck('user_id')->map(intval(...))->all());

        $this->actingAs($this->jefe)->put("/formacion/cursos/{$curso->id}/personas", [])->assertForbidden();
    }

    public function test_cada_persona_ve_solo_sus_cursos(): void
    {
        $curso = $this->curso(['titulo' => 'Curso de Gualaceo']);
        $otro  = $this->curso(['titulo' => 'Curso de Paute'], cliente: $this->otro);

        $this->actingAs($this->admin)->get('/formacion')->assertSee('Curso de Gualaceo')->assertDontSee('Curso de Paute');
        $this->get("/formacion/cursos/{$otro->id}")->assertNotFound();
        $this->put("/formacion/cursos/{$otro->id}/personas", [])->assertNotFound();
        $this->actingAs($this->luis)->get('/formacion')->assertDontSee('Curso de Gualaceo');
        $this->get("/formacion/cursos/{$curso->id}")->assertNotFound();
        $curso->inscritos()->attach($this->luis);
        $this->get("/formacion/cursos/{$curso->id}")->assertOk()->assertDontSee('Quién va')->assertDontSee('Ana Admin');
        $this->get('/plataforma/formacion')->assertForbidden();
        $this->post('/plataforma/cursos', $this->datosCurso())->assertForbidden();
    }

    public function test_la_asistencia_es_de_quien_esta_inscrito(): void
    {
        $curso = $this->curso();
        $curso->inscritos()->attach($this->luis);
        $sesion = $curso->sesiones->first();

        $this->actingAs($this->super)->put("/plataforma/cursos/{$curso->id}/asistencia", ['asistencia' => [$sesion->id => [$this->luis->id, $this->jefe->id]]])->assertSessionHas('success');
        $this->assertSame([$this->luis->id], $sesion->asistentes()->pluck('users.id')->all());
        $this->put("/plataforma/cursos/{$curso->id}/asistencia", []);
        $this->assertSame(0, $sesion->asistentes()->count());
    }

    // ── Certificados ─────────────────────────────────────────────────────

    public function test_el_certificado_exige_que_termine_y_la_asistencia_minima(): void
    {
        $curso = $this->curso([], ['2027-03-08', '2027-03-09', '2027-03-10', '2027-03-11']);
        $curso->inscritos()->attach([$this->luis->id, $this->jefe->id, $this->admin->id]);
        foreach ($curso->sesiones as $i => $sesion) {
            $sesion->asistentes()->attach($i < 3 ? [$this->luis->id, $this->jefe->id] : [$this->luis->id]);
        }

        $this->actingAs($this->super)->post("/plataforma/cursos/{$curso->id}/certificados")->assertSessionHas('error');
        $this->get("/plataforma/cursos/{$curso->id}")->assertSee('desde el día de la última sesión');

        $this->travelTo('2027-03-11 18:00:00');
        $this->get("/plataforma/cursos/{$curso->id}")->assertSee('Emitir 1 certificado');
        $this->post("/plataforma/cursos/{$curso->id}/certificados")->assertSessionHas('success', '1 certificado emitido.');
        $this->post("/plataforma/cursos/{$curso->id}/certificados")->assertSessionHas('error');
        $this->assertSame([$this->luis->id], Certificado::pluck('user_id')->all());

        $curso->update(['asistencia_minima' => 75]);
        $this->post("/plataforma/cursos/{$curso->id}/certificados")->assertSessionHas('success');
        $this->assertSame(2, Certificado::count());
        $this->assertSame(0, Certificado::where('user_id', $this->admin->id)->count());
    }

    public function test_el_certificado_guarda_lo_que_decia_ese_dia(): void
    {
        $c = $this->certificado();
        $this->luis->update(['name' => 'Otro Nombre']);
        Curso::sole()->update(['titulo' => 'Otro título', 'horas' => 99]);
        $c->refresh();
        $this->assertSame(['Luis Campo', 'Uso de la aplicación', 8, 'GAD de Gualaceo'], [$c->nombre, $c->curso, $c->horas, $c->organizacion]);

        $this->luis->delete();
        auth()->logout();
        $this->get("/certificado?codigo={$c->codigo}")->assertOk()->assertSee('Certificado válido')->assertSee('Luis Campo');
    }

    public function test_cualquiera_comprueba_un_certificado_y_uno_anulado_no_vale(): void
    {
        $c = $this->certificado();
        auth()->logout();
        $this->get('/certificado')->assertOk()->assertDontSee('role="alert"', false);
        $this->get('/certificado?codigo=' . strtolower($c->codigoLegible()))->assertSee('Certificado válido')->assertDontSee($this->luis->email);
        $this->get('/certificado?codigo=AAAA-BBBB-CCCC')->assertSee('Ningún certificado')->assertDontSee('Certificado válido');
        $this->get('/certificado?codigo[]=x')->assertOk();
        $this->patch("/plataforma/certificados/{$c->id}/anular")->assertRedirect('/login');

        $this->actingAs($this->admin)->patch("/plataforma/certificados/{$c->id}/anular")->assertForbidden();
        $this->actingAs($this->super)->patch("/plataforma/certificados/{$c->id}/anular")->assertSessionHas('success');
        $this->assertTrue(Bitacora::where('organizacion_id', $this->cliente->id)->where('texto', 'like', 'Anuló el certificado%')->exists());
        $this->get("/certificado?codigo={$c->codigo}")->assertSee('ya no es válido')->assertDontSee('Certificado válido')->assertDontSee('Luis Campo');
        $this->actingAs($this->luis)->get("/formacion/certificados/{$c->id}.pdf")->assertNotFound();

        $this->actingAs($this->super)->post('/plataforma/cursos/' . Curso::sole()->id . '/certificados')->assertSessionHas('success');
        $this->assertSame(1, Certificado::vigentes()->count());
    }

    public function test_el_pdf_lo_baja_su_duenio_su_administracion_y_nadie_mas(): void
    {
        $c = $this->certificado();
        foreach ([[$this->luis, 200], [$this->admin, 200], [$this->super, 200], [$this->jefe, 404], [$this->persona(User::ROL_ADMIN, $this->otro), 404]] as [$quien, $estado]) {
            $r = $this->actingAs($quien)->get("/formacion/certificados/{$c->id}.pdf")->assertStatus($estado);
            if ($estado === 200) {
                $this->assertStringStartsWith('%PDF', $r->getContent());
            }
        }
        $html = view('formacion.pdf.certificado', ['c' => $c])->render();
        $this->assertStringContainsString('UDAExplore certifica', $html);
        $this->assertStringContainsString($c->codigoLegible(), $html);
        $this->assertStringContainsString(e($c->enlace()), $html);
        $this->actingAs($this->luis)->get('/formacion')->assertSee('Mis certificados')->assertSee($c->codigoLegible());
    }

    public function test_quien_tiene_certificado_no_sale_de_la_lista_y_el_curso_no_se_borra(): void
    {
        $c     = $this->certificado();
        $curso = Curso::sole();
        $this->actingAs($this->admin)->put("/formacion/cursos/{$curso->id}/personas", ['personas' => []])->assertSessionHas('success');
        $this->assertSame([$this->luis->id], $curso->inscritos()->pluck('users.id')->all());
        $this->assertSame(2, DB::table('curso_asistencias')->count());

        $this->actingAs($this->super)->delete("/plataforma/cursos/{$curso->id}")->assertSessionHas('error');
        $this->assertModelExists($curso);
    }

    public function test_borrar_un_curso_se_lleva_sus_archivos(): void
    {
        $curso = $this->curso();
        $this->actingAs($this->super)->post('/plataforma/documentos', ['curso_id' => $curso->id, 'titulo' => 'D', 'archivo' => UploadedFile::fake()->create('d.pdf', 5, 'application/pdf')]);
        $ruta = Documento::sole()->ruta;
        $this->delete("/plataforma/cursos/{$curso->id}")->assertRedirect('/plataforma/formacion');
        $this->assertSame([0, 0, 0], [Curso::count(), Documento::count(), DB::table('curso_sesiones')->count()]);
        Storage::assertMissing($ruta);
    }

    // ── Tutorías ─────────────────────────────────────────────────────────

    public function test_una_tutoria_llega_a_nuestro_equipo_y_su_respuesta_vuelve(): void
    {
        $this->actingAs($this->luis)->post('/formacion/tutorias', ['tema' => ''])->assertSessionHasErrors('tema');
        $this->post('/formacion/tutorias', ['tema' => 'Leer la Potencialidad', 'detalle' => 'No entiendo FN'])->assertSessionHas('success');
        $this->assertStringContainsString('Leer la Potencialidad', $this->super->avisos()->sole()->texto);
        $this->get('/formacion')->assertSee('Pendiente de respuesta');
        $this->actingAs($this->jefe)->get('/formacion')->assertDontSee('Leer la Potencialidad');

        $tutoria = Tutoria::withoutGlobalScopes()->sole();
        $this->assertSame($this->cliente->id, (int) $tutoria->organizacion_id);
        $this->patch("/plataforma/tutorias/{$tutoria->id}", ['respuesta' => 'x'])->assertForbidden();

        $this->actingAs($this->super)->get('/plataforma/formacion')->assertOk()->assertSee('No entiendo FN');
        $this->patch("/plataforma/tutorias/{$tutoria->id}", ['respuesta' => ''])->assertSessionHasErrorsIn("tutoria{$tutoria->id}", 'respuesta');
        $this->patch("/plataforma/tutorias/{$tutoria->id}", ['respuesta' => 'Mira el manual'])->assertSessionHas('success');
        $this->patch("/plataforma/tutorias/{$tutoria->id}", ['respuesta' => 'Otra cosa'])->assertSessionHas('error');
        $this->get('/plataforma/formacion')->assertDontSee('No entiendo FN');
        $this->assertSame(1, $this->luis->avisos()->count());
        $this->actingAs($this->luis)->get('/formacion')->assertSee('Mira el manual');
    }

    public function test_con_la_licencia_vencida_se_consulta_y_se_pide_ayuda_pero_no_se_inscribe(): void
    {
        $c     = $this->certificado();
        $curso = Curso::sole();
        $this->licencia(['fin' => '2027-01-31', 'herramientas' => ['paisaje', Licencia::DOCUMENTACION]]);

        $this->actingAs($this->admin)->get("/formacion/cursos/{$curso->id}")->assertOk()->assertDontSee('Guardar la lista');
        $this->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->jefe->id]])->assertSessionHas('error');
        $this->assertSame([$this->luis->id], $curso->inscritos()->pluck('users.id')->all());
        $this->get("/formacion/certificados/{$c->id}.pdf")->assertOk();
        $this->get('/formacion/manual/paisaje.pdf')->assertOk();
        $this->post('/formacion/tutorias', ['tema' => 'Renovar'])->assertSessionHas('success');
    }

    public function test_si_el_cupo_no_alcanza_quien_ya_tiene_certificado_sigue_marcado(): void
    {
        $this->certificado($this->luis);
        $curso = Curso::sole();
        $curso->update(['cupo' => 2]);

        $this->actingAs($this->admin)->from("/formacion/cursos/{$curso->id}")
            ->put("/formacion/cursos/{$curso->id}/personas", ['personas' => [$this->jefe->id, $this->admin->id]])->assertSessionHasErrors('personas');

        $html = $this->get("/formacion/cursos/{$curso->id}")->getContent();
        $this->assertSame(1, preg_match('/marcadas: (.*?) }"/', $html, $m));
        preg_match_all('/\d+/', str_replace('\u0022', ' ', $m[1]), $ids);
        $this->assertEqualsCanonicalizing([$this->luis->id, $this->jefe->id, $this->admin->id], array_map('intval', $ids[0]));
    }

    public function test_un_curso_en_linea_pide_un_enlace_de_verdad(): void
    {
        $this->actingAs($this->super);
        foreach (['Casa comunal', 'javascript:alert(1)'] as $lugar) {
            $this->post('/plataforma/cursos', $this->datosCurso(['lugar' => $lugar]))
                ->assertSessionHasErrors(['lugar' => 'En un curso en línea tiene que ser un enlace que empiece por https://']);
        }
        $this->post('/plataforma/cursos', $this->datosCurso(['lugar' => '']))->assertSessionHasNoErrors();
        $this->post('/plataforma/cursos', $this->datosCurso(['modalidad' => 'presencial', 'lugar' => 'Casa comunal']))->assertSessionHasNoErrors();
    }
}
