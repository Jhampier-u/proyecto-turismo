<?php

namespace Tests\Feature;

use App\Models\EvaluacionFit;
use App\Models\Inventario;
use App\Models\InventarioImagen;
use App\Models\Involucrado;
use App\Models\Role;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\UltimaEdicion;
use Database\Seeders\SystemSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class UltimaEdicionTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create([
            'name'    => 'Marta Jefa',
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);
        $this->zona = $this->crearZona('Zona Edición');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function crearZona(string $nombre): Zona
    {
        return Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre'       => $nombre,
        ]);
    }

    /** Sin timestamps automáticos: save() los volvería a poner a hoy. */
    private function conFecha(Model $fila, string $fecha): void
    {
        $fila->timestamps = false;
        $fila->updated_at = Carbon::parse($fecha);
        $fila->save();
    }

    private function recurso(Zona $zona): Inventario
    {
        return Inventario::factory()->create([
            'zona_id'            => $zona->id,
            'categoria_id'       => DB::table('categorias_recurso')->value('id'),
            'creado_por_user_id' => $this->jefe->id,
        ]);
    }

    /** @return ?array{fecha: Carbon, quien: ?string} */
    private function ultima(?Zona $zona = null): ?array
    {
        return UltimaEdicion::deZonas(Zona::all())[($zona ?? $this->zona)->id];
    }

    public function test_gana_la_evaluacion_mas_reciente_y_dice_de_quien_es(): void
    {
        $ana = User::factory()->create(['name' => 'Ana Editora']);
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $fet = $this->fetCon($this->zona, 1.0);
        $fet->user_id = $ana->id;
        $this->conFecha($fet, '2026-02-20');

        $u = $this->ultima();

        $this->assertSame('2026-02-20', $u['fecha']->toDateString());
        $this->assertSame('Ana Editora', $u['quien']);
    }

    /** Editar un actor no toca la configuración de la lista. */
    public function test_un_actor_mas_reciente_manda_y_no_inventa_autor(): void
    {
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $this->conFecha(
            Involucrado::create(['zona_id' => $this->zona->id, 'nombre' => 'Actor', 'orden' => 1]),
            '2026-03-05'
        );

        $u = $this->ultima();

        $this->assertSame('2026-03-05', $u['fecha']->toDateString());
        $this->assertNull($u['quien']);
    }

    public function test_un_sitio_mas_reciente_manda_y_no_inventa_autor(): void
    {
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $this->conFecha(
            SitioFrecuentacion::create(['zona_id' => $this->zona->id, 'nombre' => 'Mirador', 'orden' => 1]),
            '2026-03-06'
        );

        $u = $this->ultima();

        $this->assertSame('2026-03-06', $u['fecha']->toDateString());
        $this->assertNull($u['quien']);
    }

    /** El inventario guarda quién lo CREÓ, que no es quién lo editó. */
    public function test_un_recurso_mas_reciente_manda_y_no_nombra_a_su_creador(): void
    {
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $this->conFecha($this->recurso($this->zona), '2026-03-07');

        $u = $this->ultima();

        $this->assertSame('2026-03-07', $u['fecha']->toDateString());
        $this->assertNull($u['quien']);
    }

    /** Las fotos no llevan fecha propia y no cambian ningún campo del recurso. */
    public function test_anadir_o_quitar_solo_una_foto_cuenta_como_edicion(): void
    {
        Carbon::setTestNow('2026-04-01 12:00');
        $recurso = $this->recurso($this->zona);

        $this->conFecha($recurso, '2026-01-10');
        $foto = InventarioImagen::create(['inventario_id' => $recurso->id, 'ruta_archivo' => 'a.jpg']);
        $this->assertSame('2026-04-01', $this->ultima()['fecha']->toDateString());

        $this->conFecha($recurso->fresh(), '2026-01-10');
        $foto->fresh()->delete();
        $this->assertSame('2026-04-01', $this->ultima()['fecha']->toDateString());
    }

    public function test_subir_solo_una_foto_desde_el_formulario_cuenta_como_edicion(): void
    {
        Storage::fake(config('filesystems.default'));
        Carbon::setTestNow('2026-04-01 12:00');

        // Lo que el formulario exige y recurso() no pone: subtipo y propietario.
        $recurso = $this->recurso($this->zona);
        $recurso->categoria_id = DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id');
        $recurso->propietario_id = DB::table('tipos_propietario')->value('id');
        $this->conFecha($recurso, '2026-01-10');

        $this->actingAs($this->jefe)->put(
            route('operativo.inventarios.update', [$this->zona->id, $recurso->id]),
            $recurso->fresh()->only([
                'categoria_id', 'propietario_id', 'nombre_recurso', 'ubicacion_detallada',
                'descripcion', 'accesibilidad', 'equipamiento_servicios', 'estado_conservacion',
            ]) + ['nuevas_fotos' => [UploadedFile::fake()->create('foto.jpg', 40, 'image/jpeg')]]
        )->assertSessionHasNoErrors();

        $this->assertSame(1, InventarioImagen::count());
        $this->assertSame('2026-04-01', $this->ultima()['fecha']->toDateString());
    }

    public function test_una_fila_hija_mas_antigua_no_quita_el_autor(): void
    {
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-03-10');
        $this->conFecha($this->recurso($this->zona), '2026-03-07');

        $u = $this->ultima();

        $this->assertSame('2026-03-10', $u['fecha']->toDateString());
        $this->assertSame('Marta Jefa', $u['quien']);
    }

    public function test_una_zona_sin_nada_no_tiene_ultima_edicion(): void
    {
        $this->assertNull($this->ultima());
    }

    public function test_cada_zona_tiene_la_suya(): void
    {
        $otra = $this->crearZona('Otra zona');
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $this->conFecha($this->recurso($otra), '2026-03-07');

        $this->assertSame('2026-01-10', $this->ultima()['fecha']->toDateString());
        $this->assertSame('2026-03-07', $this->ultima($otra)['fecha']->toDateString());
    }

    /** Se lee sin los casts del modelo: tiene que salir el mismo instante. */
    public function test_la_fecha_es_el_mismo_instante_que_da_el_modelo(): void
    {
        $fit = $this->fitCon($this->zona, 1.0);
        $this->conFecha($fit, '2026-01-10 23:45:12');

        $delModelo = EvaluacionFit::find($fit->id)->updated_at;
        $this->assertTrue($delModelo->equalTo($this->ultima()['fecha']));

        $recurso = $this->recurso($this->zona);
        $this->conFecha($recurso, '2026-03-07 23:45:12');

        $delModelo = Inventario::find($recurso->id)->updated_at;
        $this->assertTrue($delModelo->equalTo($this->ultima()['fecha']));
    }

    public function test_no_hace_mas_consultas_con_mas_zonas(): void
    {
        $contar = function (): int {
            $zonas = Zona::all();
            DB::flushQueryLog();
            DB::enableQueryLog();
            UltimaEdicion::deZonas($zonas);
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        $this->fitCon($this->zona, 1.0);
        $conUna = $contar();

        foreach (range(1, 4) as $n) {
            $this->fitCon($this->crearZona("Zona {$n}"), 1.0);
        }

        $this->assertSame($conUna, $contar());
    }
}
