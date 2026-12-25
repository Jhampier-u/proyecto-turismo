<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Zona;
use App\Servicios\AvisosAdmin;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** La regla de los avisos, sin base de datos: AvisosAdmin no consulta nada. */
class AvisosAdminTest extends TestCase
{
    private const TOTAL = 10;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-15 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function zona(?string $jefe, int $id = 1, int $rol = User::ROL_JEFE): Zona
    {
        $zona = new Zona(['nombre' => "Zona {$id}", 'jefe_user_id' => $jefe === null ? null : 7]);
        $zona->id = $id;
        $zona->setRelation('jefe', $jefe === null ? null : (new User)->forceFill(['name' => $jefe, 'role_id' => $rol]));

        return $zona;
    }

    private function progreso(int $hechas, int $borradores): array
    {
        return [
            'hechas'      => $hechas,
            'borradores'  => $borradores,
            'sin_empezar' => self::TOTAL - $hechas - $borradores,
            'total'       => self::TOTAL,
        ];
    }

    private function edicion(?int $dias): ?array
    {
        return $dias === null ? null : ['fecha' => now()->subDays($dias), 'quien' => null];
    }

    /** Los avisos de una sola zona; $dias, desde su última edición (null: ninguna). */
    private function avisos(Zona $zona, int $hechas, int $borradores, ?int $dias): array
    {
        return AvisosAdmin::de(
            collect([$zona]),
            [$zona->id => $this->progreso($hechas, $borradores)],
            [$zona->id => $this->edicion($dias)]
        );
    }

    public function test_zona_sin_jefe_da_un_solo_aviso_aunque_tenga_borradores(): void
    {
        $avisos = $this->avisos($this->zona(jefe: null), hechas: 0, borradores: 3, dias: 90);

        $this->assertSame(['sin_jefe'], array_column($avisos, 'tipo'));
        $this->assertSame('Sin jefe: nadie puede validar sus matrices.', $avisos[0]['texto']);
    }

    /** Usuarios deja cambiar de rol a quien dirige una zona, y validar exige el rol. */
    public function test_un_jefe_que_perdio_el_rol_bloquea_como_si_no_hubiera(): void
    {
        $avisos = $this->avisos($this->zona('Marta', rol: User::ROL_EQUIPO), hechas: 0, borradores: 3, dias: 90);

        $this->assertSame(['sin_jefe'], array_column($avisos, 'tipo'));
        $this->assertSame('Marta ya no tiene el rol de jefe: nadie puede validar sus matrices.', $avisos[0]['texto']);
    }

    public function test_borradores_en_plural_y_en_singular(): void
    {
        $this->assertSame('3 matrices en borrador · jefe Marta', $this->avisos($this->zona('Marta'), 0, 3, 1)[0]['texto']);
        $this->assertSame('1 matriz en borrador · jefe Marta', $this->avisos($this->zona('Marta'), 0, 1, 1)[0]['texto']);
    }

    public function test_parada_solo_pasados_treinta_dias(): void
    {
        $this->assertSame([], $this->avisos($this->zona('Marta'), 2, 0, 30));

        $avisos = $this->avisos($this->zona('Marta'), 2, 0, 31);
        $this->assertSame(['parada'], array_column($avisos, 'tipo'));
        $this->assertSame('Sin cambios desde hace 31 días.', $avisos[0]['texto']);
    }

    /** Carbon 3 da los días con decimales: 30 días y 23 horas no son 31. */
    public function test_los_dias_se_cuentan_enteros(): void
    {
        $zona  = $this->zona('Marta');
        $fecha = now()->subDays(30)->subHours(23);

        $this->assertSame([], AvisosAdmin::de(
            collect([$zona]), [1 => $this->progreso(2, 0)], [1 => ['fecha' => $fecha, 'quien' => null]]
        ));
    }

    /** Un reloj adelantado da días negativos, no una zona parada. */
    public function test_una_fecha_futura_no_es_una_zona_parada(): void
    {
        $this->assertSame([], $this->avisos($this->zona('Marta'), 2, 0, -40));
    }

    public function test_ni_la_completa_ni_la_que_nadie_ha_empezado_estan_paradas(): void
    {
        $this->assertSame([], $this->avisos($this->zona('Marta'), 10, 0, 400));
        $this->assertSame([], $this->avisos($this->zona('Marta'), 0, 0, null));
        // Solo inventario: hay fecha, pero ninguna matriz empezada.
        $this->assertSame([], $this->avisos($this->zona('Marta'), 0, 0, 400));
    }

    public function test_van_por_urgencia_y_no_por_orden_de_zona(): void
    {
        $avisos = AvisosAdmin::de(
            collect([$this->zona('Marta', 1), $this->zona(null, 2)]),
            [1 => $this->progreso(2, 1), 2 => $this->progreso(0, 0)],
            [1 => $this->edicion(45), 2 => $this->edicion(null)]
        );

        $this->assertSame(
            [['sin_jefe', 2], ['por_validar', 1], ['parada', 1]],
            array_map(fn(array $a) => [$a['tipo'], $a['zona']->id], $avisos)
        );
    }

    public function test_sin_zonas_no_hay_avisos(): void
    {
        $this->assertSame([], AvisosAdmin::de(collect(), [], []));
    }
}
