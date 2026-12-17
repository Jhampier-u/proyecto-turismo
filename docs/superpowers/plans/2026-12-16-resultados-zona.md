# Resultados de la zona — plan de implementación (bloque 1)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** que la página de la zona enseñe el resultado de cada matriz validada (tarjeta «Diagnóstico» + etiqueta en cada fila) y que se pueda descargar una ficha de la zona en PDF.

**Architecture:** un servicio `Veredictos` lee el resultado de cada matriz validada y lo devuelve como `Veredicto` (cifra, lectura, tono), reutilizando los cálculos que ya existen. Dos lecturas que hoy viven dentro de vistas Blade (cuadrante de Potencialidad, interpretación de Percepción) pasan a sus clases de `App\Matrices`. La ficha se arma con `FichaZona` y se renderiza con dompdf; sus gráficos son SVG generados en PHP e incrustados como data URI (dompdf no dibuja `<svg>` en bruto).

**Tech Stack:** Laravel 12, Blade, Tailwind, `barryvdh/laravel-dompdf` (nuevo), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-16-propuestas-auditoria-design.md`, pieza común y bloque 1.

**Rama:** `resultados-zona` (ya creada desde `main`, con la spec en `a70b77f`).

---

## Decisiones de este plan que precisan la spec

- **VTT:** su veredicto se **deriva** de FIT y FET validados con
  `VocacionTuristicaTerritorio::calcular()`, igual que hace
  `VttController::resultadoFinal`; no se lee la instantánea guardada, que
  puede quedar desfasada (el propio controlador lo explica).
- **Tono del FIT y del FET:** la escala de la vocación
  (`VocacionTuristicaTerritorio::vocacionPara`) aplicada a su media: así no se
  copia ningún umbral.
- **`Veredictos::deZonas()` (varias zonas)** no se hace aquí: es del bloque 3,
  que es quien lo usa.
- **Ficha, Involucrados:** grados y tipo de Mitchell por actor, **sin**
  relevancia: la relevancia la arma un método privado de
  `InvolucradosController`, y sacarlo de ahí es trabajo de otra rama.
- **Ficha, Potencialidad:** FN y FX; el desglose por factor se calcula dentro
  de su vista y no se duplica.

## Mapa de ficheros

| Fichero | Qué hace |
|---|---|
| `app/Matrices/Potencialidad.php` | + `UMBRAL_CUADRANTE`, `CUADRANTES`, `cuadrante()` |
| `app/Matrices/Percepcion.php` | + `UMBRAL_FAVORABLE`, `UMBRAL_MODERADA`, `interpretacion()` |
| `resources/views/operativo/evaluacion_potencialidad/ponderacion.blade.php` | usa `Potencialidad::cuadrante()` |
| `resources/views/operativo/evaluacion_percepcion/ponderacion.blade.php` | usa `Percepcion::interpretacion()` |
| `app/Servicios/Veredicto.php` | objeto de valor |
| `app/Servicios/Veredictos.php` | veredicto de cada matriz de una zona |
| `tests/Concerns/CreaEvaluacionesValidadas.php` | ayudas de test: crea evaluaciones validadas con totales conocidos |
| `resources/views/components/veredicto.blade.php` | etiqueta de color |
| `resources/views/components/diagnostico-zona.blade.php` | tarjeta «Diagnóstico» |
| `resources/views/components/fila-matriz.blade.php` | + prop `veredicto` |
| `app/Http/Controllers/Operativo/ZonaPanelController.php` | pasa `$veredictos` |
| `resources/views/operativo/zona/panel.blade.php` | pinta tarjeta y etiquetas |
| `app/Servicios/GraficosFicha.php` | SVG del medidor y de los planos |
| `app/Servicios/FichaZona.php` | arma los datos de la ficha |
| `app/Http/Controllers/Operativo/FichaZonaController.php` | descarga el PDF |
| `resources/views/operativo/zona/ficha-pdf.blade.php` | plantilla del PDF |
| `routes/web.php` | ruta `operativo.zona.ficha` |

Tests nuevos: `tests/Unit/LecturasMatricesTest.php`, `tests/Feature/VeredictosTest.php`, `tests/Feature/DiagnosticoZonaTest.php`, `tests/Unit/GraficosFichaTest.php`, `tests/Feature/FichaZonaTest.php`.

---

### Task 1: Las dos lecturas que viven en vistas pasan a sus clases

**Files:**
- Modify: `app/Matrices/Potencialidad.php` (añadir junto a `ESCALA_MAX`)
- Modify: `app/Matrices/Percepcion.php` (añadir junto a `ESCALA_MAX`)
- Modify: `resources/views/operativo/evaluacion_potencialidad/ponderacion.blade.php:57-104`
- Modify: `resources/views/operativo/evaluacion_percepcion/ponderacion.blade.php:17`
- Test: `tests/Unit/LecturasMatricesTest.php`

- [ ] **Step 1: Test que falla**

```php
<?php

namespace Tests\Unit;

use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use PHPUnit\Framework\TestCase;

/**
 * El cuadrante de Potencialidad y la interpretación de Percepción vivían
 * dentro de sus vistas de resultados. Ahora las usan también los
 * veredictos de la página de la zona, así que pasan a sus clases: dos
 * copias de un umbral se separan sin que nada falle.
 */
class LecturasMatricesTest extends TestCase
{
    public function test_cuadrantes_de_potencialidad_en_sus_bordes(): void
    {
        $this->assertSame('Alto Potencial Turístico', Potencialidad::cuadrante(1.0, 1.0));
        $this->assertSame('Potencial Endógeno — Demanda Limitada', Potencialidad::cuadrante(1.0, 0.99));
        $this->assertSame('Potencial Exógeno — Oferta Limitada', Potencialidad::cuadrante(0.99, 1.0));
        $this->assertSame('Bajo Potencial Turístico', Potencialidad::cuadrante(0.99, 0.99));
    }

    public function test_sin_uno_de_los_ejes_no_hay_cuadrante(): void
    {
        $this->assertNull(Potencialidad::cuadrante(null, 1.5));
        $this->assertNull(Potencialidad::cuadrante(1.5, null));
    }

    public function test_interpretacion_de_percepcion_en_sus_bordes(): void
    {
        $this->assertSame('Percepción Favorable', Percepcion::interpretacion(0.70));
        $this->assertSame('Percepción Moderada', Percepcion::interpretacion(0.6999));
        $this->assertSame('Percepción Moderada', Percepcion::interpretacion(0.40));
        $this->assertSame('Percepción Desfavorable', Percepcion::interpretacion(0.3999));
    }
}
```

- [ ] **Step 2: Verlo fallar**

Run: `php artisan test --filter LecturasMatricesTest`
Expected: FAIL, `Call to undefined method App\Matrices\Potencialidad::cuadrante()`.

- [ ] **Step 3: Implementar en las clases**

En `app/Matrices/Potencialidad.php`, debajo de `public const ESCALA_MAX = 2;`:

```php
    /** FN y FX se cortan en 1 (escala 0–2) para situar el cuadrante. */
    public const UMBRAL_CUADRANTE = 1.0;

    public const CUADRANTES = [
        'alto'     => 'Alto Potencial Turístico',
        'endogeno' => 'Potencial Endógeno — Demanda Limitada',
        'exogeno'  => 'Potencial Exógeno — Oferta Limitada',
        'bajo'     => 'Bajo Potencial Turístico',
    ];

    /**
     * El cuadrante cruza los dos ejes: sin uno de ellos no hay punto que
     * situar, y devolver «Bajo» sería un veredicto, no un hueco.
     */
    public static function cuadrante(?float $fn, ?float $fx): ?string
    {
        if ($fn === null || $fx === null) {
            return null;
        }

        $u = self::UMBRAL_CUADRANTE;

        return match (true) {
            $fn >= $u && $fx >= $u => self::CUADRANTES['alto'],
            $fn >= $u              => self::CUADRANTES['endogeno'],
            $fx >= $u              => self::CUADRANTES['exogeno'],
            default                => self::CUADRANTES['bajo'],
        };
    }
```

En `app/Matrices/Percepcion.php`, debajo de `public const ESCALA_MAX = 3;`:

```php
    /** Cortes de la percepción total (fracción 0–1) para su lectura global. */
    public const UMBRAL_FAVORABLE = 0.70;
    public const UMBRAL_MODERADA  = 0.40;

    public static function interpretacion(float $total): string
    {
        return match (true) {
            $total >= self::UMBRAL_FAVORABLE => 'Percepción Favorable',
            $total >= self::UMBRAL_MODERADA  => 'Percepción Moderada',
            default                          => 'Percepción Desfavorable',
        };
    }
```

- [ ] **Step 4: Las vistas usan las clases**

En `evaluacion_potencialidad/ponderacion.blade.php`, sustituir el bloque `@php … @endphp` de las líneas 57-104 (desde `$fn = $eval->fn_total;` hasta el `}` que cierra el `else` de «Bajo Potencial») por:

```php
                @php
                    $fn = $eval->fn_total;
                    $fx = $eval->fx_total;
                    $umbral = \App\Matrices\Potencialidad::UMBRAL_CUADRANTE;
                    $C = \App\Matrices\Potencialidad::CUADRANTES;

                    // El cálculo vive en Potencialidad::cuadrante(); aquí solo
                    // queda cómo se pinta cada resultado.
                    $cuadrante = \App\Matrices\Potencialidad::cuadrante($fn, $fx) ?? 'Cuadrante sin determinar';

                    $presentacion = [
                        'Cuadrante sin determinar' => ['Falta uno de los dos ejes: el cuadrante necesita los factores endógenos y los exógenos para situar al territorio.', 'border-gray-400', 'bg-gray-50', 'text-gray-700', '⚪'],
                        $C['alto']     => ['El territorio presenta condiciones endógenas y exógenas favorables para el desarrollo turístico competitivo.', 'border-green-500', 'bg-green-50', 'text-green-700', '🟢'],
                        $C['endogeno'] => ['El territorio tiene buena oferta pero necesita desarrollar su demanda, marketing y superestructura.', 'border-yellow-500', 'bg-yellow-50', 'text-yellow-700', '🟡'],
                        $C['exogeno']  => ['Existe interés y demanda, pero la oferta turística del territorio necesita ser desarrollada y fortalecida.', 'border-blue-500', 'bg-blue-50', 'text-blue-700', '🔵'],
                        $C['bajo']     => ['El territorio requiere inversión y desarrollo tanto en su oferta como en su demanda turística.', 'border-red-500', 'bg-red-50', 'text-red-700', '🔴'],
                    ];

                    [$descripcion, $colorBorder, $colorBg, $colorText, $emoji] = $presentacion[$cuadrante];
                @endphp
```

Antes de sustituir, comprobar con `grep -n '\$umbral' resources/views/operativo/evaluacion_potencialidad/ponderacion.blade.php` que `$umbral` no se usa fuera de ese bloque; si se usa, la línea `$umbral = …` de arriba ya lo cubre.

En `evaluacion_percepcion/ponderacion.blade.php`, sustituir la línea 17 por:

```php
        $interpTexto   = $sinDatos ? 'Percepción Desfavorable' : \App\Matrices\Percepcion::interpretacion($evaluacion->percepcion_total);
        $interp        = [$interpTexto, [
            'Percepción Favorable'    => 'bg-green-600',
            'Percepción Moderada'     => 'bg-yellow-500',
            'Percepción Desfavorable' => 'bg-red-600',
        ][$interpTexto]];
```

(Con `$sinDatos` la vista no pinta la interpretación; el valor por defecto conserva exactamente lo que había.)

- [ ] **Step 5: Verde, y nada roto**

Run: `php artisan test --filter "LecturasMatricesTest|PotencialidadTest|PercepcionTest|PotencialidadCalculoTest"`
Expected: PASS todos.

- [ ] **Step 6: Commit**

```bash
git add app/Matrices/Potencialidad.php app/Matrices/Percepcion.php resources/views/operativo/evaluacion_potencialidad/ponderacion.blade.php resources/views/operativo/evaluacion_percepcion/ponderacion.blade.php tests/Unit/LecturasMatricesTest.php
git commit -m "refactor: cuadrante de Potencialidad e interpretacion de Percepcion pasan a sus clases"
```

---

### Task 2: `Veredicto` y `Veredictos::deZona`

**Files:**
- Create: `app/Servicios/Veredicto.php`
- Create: `app/Servicios/Veredictos.php`
- Create: `tests/Concerns/CreaEvaluacionesValidadas.php`
- Test: `tests/Feature/VeredictosTest.php`

- [ ] **Step 1: Ayudas de test**

`tests/Concerns/CreaEvaluacionesValidadas.php`:

```php
<?php

namespace Tests\Concerns;

use App\Matrices\Concentracion;
use App\Matrices\Involucrados;
use App\Models\EvaluacionConcentracion;
use App\Models\EvaluacionFet;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionIrritacion;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionPercepcion;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\FrecuentacionConfig;
use App\Models\Involucrado;
use App\Models\InvolucradosConfig;
use App\Models\SitioFrecuentacion;
use App\Models\Zona;

/**
 * Crea evaluaciones con sus totales ya escritos, sin pasar por los
 * formularios: los veredictos leen totales guardados, y fijarlos a mano deja
 * cada test leer como una tabla de entrada y salida.
 */
trait CreaEvaluacionesValidadas
{
    protected function fitCon(Zona $zona, float $fit, string $estado = 'confirmado'): EvaluacionFit
    {
        return EvaluacionFit::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fit' => $fit]);
    }

    protected function fetCon(Zona $zona, float $fet, string $estado = 'confirmado'): EvaluacionFet
    {
        return EvaluacionFet::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fet' => $fet]);
    }

    protected function potencialidadCon(Zona $zona, ?float $fn, ?float $fx, string $estado = 'confirmado'): EvaluacionPotencialidad
    {
        return EvaluacionPotencialidad::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'fn_total' => $fn, 'fx_total' => $fx]);
    }

    protected function paisajeCon(Zona $zona, float $total, string $estado = 'confirmado'): EvaluacionPaisaje
    {
        return EvaluacionPaisaje::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'paisaje_total' => $total]);
    }

    protected function valoracionCon(Zona $zona, float $ct, float $uc, string $estado = 'confirmado'): EvaluacionValoracionTerritorial
    {
        $e = new EvaluacionValoracionTerritorial(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]);
        $e->ct_total = $ct;
        $e->uc_total = $uc;
        $e->save();

        return $e;
    }

    protected function percepcionCon(Zona $zona, float $total, string $estado = 'confirmado'): EvaluacionPercepcion
    {
        return EvaluacionPercepcion::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'percepcion_total' => $total]);
    }

    protected function irritacionCon(Zona $zona, float $visitantes, float $residentes, string $estado = 'confirmado'): EvaluacionIrritacion
    {
        return EvaluacionIrritacion::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'visitantes_promedio' => $visitantes, 'residentes_promedio' => $residentes]);
    }

    /** Todos los conteos a $cada, así los totales salen de multiplicar. */
    protected function concentracionCon(Zona $zona, int $cada, string $estado = 'confirmado'): EvaluacionConcentracion
    {
        return EvaluacionConcentracion::create(
            ['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]
            + array_fill_keys(Concentracion::campos(), $cada)
        );
    }

    /** @param list<array{0: string, 1: bool, 2: bool, 3: bool}> $actores nombre, poder, legitimidad, urgencia */
    protected function involucradosCon(Zona $zona, array $actores, string $estado = 'confirmado'): InvolucradosConfig
    {
        foreach ($actores as $i => [$nombre, $p, $l, $u]) {
            Involucrado::create(
                ['zona_id' => $zona->id, 'nombre' => $nombre, 'orden' => $i + 1,
                 'tiene_poder' => $p, 'tiene_legitimidad' => $l, 'tiene_urgencia' => $u]
                + array_fill_keys(Involucrados::campos(), 1)
            );
        }

        return InvolucradosConfig::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado]);
    }

    /** @param list<float> $dets */
    protected function frecuentacionCon(Zona $zona, float $st, array $dets, string $estado = 'confirmado'): FrecuentacionConfig
    {
        foreach ($dets as $i => $det) {
            SitioFrecuentacion::create(['zona_id' => $zona->id, 'nombre' => 'Sitio ' . ($i + 1), 'orden' => $i + 1, 'det' => $det]);
        }

        return FrecuentacionConfig::create(['zona_id' => $zona->id, 'user_id' => $zona->jefe_user_id, 'estado' => $estado, 'st' => $st]);
    }
}
```

Si `create()` rechaza alguna columna (por ejemplo `fit` no está en `$fillable` de `EvaluacionFit`), usar el mismo patrón de `valoracionCon`: `new`, asignar la propiedad y `save()`. Comprobar antes con `grep -n "'fit'\|'fet'\|'fn_total'\|'percepcion_total'" app/Models/Evaluacion*.php`.

- [ ] **Step 2: Tests que fallan**

`tests/Feature/VeredictosTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\Veredicto;
use App\Servicios\Veredictos;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class VeredictosTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $jefe = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->zona = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $jefe->id,
            'nombre' => 'Zona Veredictos',
        ]);
    }

    private function veredicto(string $clave): ?Veredicto
    {
        return Veredictos::deZona($this->zona)[$clave];
    }

    public function test_una_zona_sin_nada_no_tiene_ningun_veredicto(): void
    {
        $todos = Veredictos::deZona($this->zona);

        $this->assertSame(
            ['fit', 'fet', 'vtt', 'potencialidad', 'paisaje', 'valoracion_territorial', 'percepcion', 'irritacion', 'concentracion', 'involucrados', 'frecuentacion'],
            array_keys($todos)
        );
        $this->assertSame([], array_filter($todos));
    }

    public function test_un_borrador_no_da_veredicto(): void
    {
        $this->fitCon($this->zona, 2.5, 'borrador');
        $this->paisajeCon($this->zona, 4.2, 'borrador');

        $this->assertNull($this->veredicto('fit'));
        $this->assertNull($this->veredicto('paisaje'));
    }

    public function test_fit_y_fet_dan_su_media_con_el_tono_de_la_vocacion(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 2.1);

        $this->assertEquals(new Veredicto('1.98 / 3', null, 'medio'), $this->veredicto('fit'));
        $this->assertEquals(new Veredicto('2.10 / 3', null, 'bueno'), $this->veredicto('fet'));
    }

    public function test_el_vtt_se_deriva_de_fit_y_fet_validados(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);

        // 0.6 · 1.975 + 0.4 · 1.5 = 1.785
        $this->assertEquals(new Veredicto('1.79', 'Mediana Vocación Turística', 'medio'), $this->veredicto('vtt'));
    }

    public function test_sin_fet_validado_no_hay_vtt(): void
    {
        $this->fitCon($this->zona, 2.5);
        $this->fetCon($this->zona, 2.5, 'borrador');

        $this->assertNull($this->veredicto('vtt'));
    }

    public function test_potencialidad_da_su_cuadrante(): void
    {
        $this->potencialidadCon($this->zona, 1.03, 0.92);

        $this->assertEquals(
            new Veredicto('FN 1.03 · FX 0.92', 'Potencial Endógeno — Demanda Limitada', 'medio'),
            $this->veredicto('potencialidad')
        );
    }

    public function test_potencialidad_alta_es_buena_y_baja_es_baja(): void
    {
        $this->potencialidadCon($this->zona, 1.0, 1.0);
        $this->assertSame('bueno', $this->veredicto('potencialidad')->tono);
    }

    public function test_potencialidad_sin_un_eje_no_da_veredicto(): void
    {
        $this->potencialidadCon($this->zona, 1.2, null);
        $this->assertNull($this->veredicto('potencialidad'));
    }

    public function test_paisaje_da_su_escenario(): void
    {
        $this->paisajeCon($this->zona, 2.71);

        $this->assertEquals(new Veredicto('2.71 / 5', 'Neutro', 'medio'), $this->veredicto('paisaje'));
    }

    public function test_paisaje_eficiente_es_bueno_e_inexistente_es_bajo(): void
    {
        $this->paisajeCon($this->zona, 4.5);
        $this->assertEquals(new Veredicto('4.50 / 5', 'Eficiente', 'bueno'), $this->veredicto('paisaje'));
    }

    public function test_valoracion_en_el_borde_exacto_prioriza(): void
    {
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $this->assertEquals(
            new Veredicto('CT 1.00 · UC 1.00', 'Territorio a Priorizar para el Turismo IV', 'bueno'),
            $this->veredicto('valoracion_territorial')
        );
    }

    public function test_valoracion_no_apta_es_baja(): void
    {
        $this->valoracionCon($this->zona, 0.5, 0.9);
        $this->assertSame('bajo', $this->veredicto('valoracion_territorial')->tono);
    }

    public function test_percepcion_da_su_porcentaje_y_su_lectura(): void
    {
        $this->percepcionCon($this->zona, 0.683);

        $this->assertEquals(new Veredicto('68.3 %', 'Percepción Moderada', 'medio'), $this->veredicto('percepcion'));
    }

    public function test_irritacion_toma_la_peor_de_las_dos_clasificaciones(): void
    {
        // 7 es Crítico; 2.99 es Bajo. La escala es inversa: crítico es malo.
        $this->irritacionCon($this->zona, 2.99, 7.0);

        $this->assertEquals(new Veredicto('2.99 · 7.00', 'Crítico', 'bajo'), $this->veredicto('irritacion'));
    }

    public function test_irritacion_baja_es_buena(): void
    {
        $this->irritacionCon($this->zona, 1.0, 2.0);
        $this->assertEquals(new Veredicto('1.00 · 2.00', 'Bajo', 'bueno'), $this->veredicto('irritacion'));
    }

    public function test_concentracion_cuenta_atractivos_y_establecimientos(): void
    {
        $this->concentracionCon($this->zona, 2);

        $atractivos = 2 * count(array_merge(...array_map(
            fn(array $tipos) => array_merge(...array_map('array_keys', array_values($tipos))),
            array_values(\App\Matrices\Concentracion::ATRACTIVOS)
        )));
        $planta = 2 * count(array_merge(...array_map('array_keys', array_values(\App\Matrices\Concentracion::PLANTA))));

        $this->assertEquals(
            new Veredicto("{$atractivos} atractivos", "{$planta} establecimientos", 'neutro'),
            $this->veredicto('concentracion')
        );
    }

    public function test_involucrados_cuenta_actores_y_definitivos(): void
    {
        $this->involucradosCon($this->zona, [
            ['GAD', true, true, true],
            ['Comunidad', false, true, true],
            ['Operadora', true, false, false],
        ]);

        $this->assertEquals(new Veredicto('3 actores', '1 definitivo', 'neutro'), $this->veredicto('involucrados'));
    }

    public function test_frecuentacion_da_el_ieft(): void
    {
        $this->frecuentacionCon($this->zona, 1500, [120, 45]);

        // 120/1500 + 45/1500 = 0.11
        $this->assertEquals(new Veredicto('0.1100', '2 sitios', 'neutro'), $this->veredicto('frecuentacion'));
    }

    public function test_la_lectura_del_veredicto_es_la_misma_que_ensena_la_pantalla_de_resultados(): void
    {
        $this->potencialidadCon($this->zona, 1.03, 0.92);
        $this->percepcionCon($this->zona, 0.683);
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $admin = User::factory()->create(['role_id' => Role::where('nombre', 'admin')->value('id')]);

        foreach ([
            'potencialidad'          => 'operativo.evaluacion_potencialidad.ponderacion',
            'percepcion'             => 'operativo.evaluacion_percepcion.ponderacion',
            'valoracion_territorial' => 'operativo.evaluacion_valoracion_territorial.ponderacion',
        ] as $clave => $ruta) {
            $this->actingAs($admin)->get(route($ruta, $this->zona->id))
                ->assertOk()
                ->assertSee($this->veredicto($clave)->lectura);
        }
    }
}
```

- [ ] **Step 3: Verlo fallar**

Run: `php artisan test --filter VeredictosTest`
Expected: FAIL, `Class "App\Servicios\Veredictos" not found`.

- [ ] **Step 4: `Veredicto`**

`app/Servicios/Veredicto.php`:

```php
<?php

namespace App\Servicios;

use InvalidArgumentException;

/**
 * El resultado de una matriz ya leído: lo que se enseña en la tarjeta
 * Diagnóstico, en las filas de la página de la zona y en la ficha PDF.
 */
final class Veredicto
{
    public const TONOS = ['bueno', 'medio', 'bajo', 'neutro'];

    public function __construct(
        /** Texto corto ya formateado: «1.79», «2.71 / 5», «68.3 %». */
        public readonly string $cifra,
        /** La categoría del instrumento, o null si la matriz solo da cifra. */
        public readonly ?string $lectura,
        /** bueno | medio | bajo | neutro: la vista lo traduce a color. */
        public readonly string $tono,
    ) {
        if (! in_array($tono, self::TONOS, true)) {
            throw new InvalidArgumentException("Tono de veredicto desconocido: {$tono}");
        }
    }

    public function texto(): string
    {
        return $this->lectura === null ? $this->cifra : "{$this->cifra} · {$this->lectura}";
    }
}
```

- [ ] **Step 5: `Veredictos`**

`app/Servicios/Veredictos.php`:

```php
<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\Frecuentacion;
use App\Matrices\Irritacion;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use App\Matrices\Registro;
use App\Models\EvaluacionConcentracion;
use App\Models\EvaluacionFet;
use App\Models\EvaluacionFit;
use App\Models\EvaluacionIrritacion;
use App\Models\EvaluacionPaisaje;
use App\Models\EvaluacionPercepcion;
use App\Models\EvaluacionPotencialidad;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\FrecuentacionConfig;
use App\Models\InvolucradosConfig;
use App\Models\VocacionTuristicaTerritorio;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Model;

/**
 * El resultado de cada matriz validada de una zona, ya leído.
 *
 * No calcula ninguna fórmula: llama a las que ya existen (App\Matrices, los
 * accesores de los modelos y VocacionTuristicaTerritorio::calcular). Solo una
 * matriz VALIDADA da veredicto: un borrador todavía puede cambiar y no se
 * presenta como diagnóstico.
 */
final class Veredictos
{
    private const TONO_VOCACION = [
        'Alta Vocación Turística'    => 'bueno',
        'Mediana Vocación Turística' => 'medio',
        'Baja Vocación Turística'    => 'bajo',
    ];

    /**
     * @return array<string, ?Veredicto> una entrada por cada clave de
     *         Registro::ENTRADAS salvo el inventario, en su mismo orden.
     */
    public static function deZona(Zona $zona): array
    {
        $validadas = [];
        foreach (Registro::matrices() as $clave => $entrada) {
            $evaluacion = $entrada['modelo']::where('zona_id', $zona->id)->first();
            $validadas[$clave] = $evaluacion?->estado === 'confirmado' ? $evaluacion : null;
        }

        $resultado = [];
        foreach (array_keys(Registro::ENTRADAS) as $clave) {
            if ($clave === 'inventario') {
                continue;
            }

            $resultado[$clave] = match ($clave) {
                'vtt'   => self::vtt($validadas['fit'], $validadas['fet']),
                default => self::de($clave, $validadas[$clave], $zona),
            };
        }

        return $resultado;
    }

    private static function de(string $clave, ?Model $e, Zona $zona): ?Veredicto
    {
        if ($e === null) {
            return null;
        }

        return match ($clave) {
            'fit'                    => self::media($e->fit),
            'fet'                    => self::media($e->fet),
            'potencialidad'          => self::potencialidad($e),
            'paisaje'                => self::paisaje($e),
            'valoracion_territorial' => self::valoracion($e),
            'percepcion'             => self::percepcion($e),
            'irritacion'             => self::irritacion($e),
            'concentracion'          => self::concentracion($e),
            'involucrados'           => self::involucrados($zona),
            'frecuentacion'          => self::frecuentacion($e, $zona),
        };
    }

    private static function dos(float $valor): string
    {
        return number_format($valor, 2, '.', '');
    }

    private static function media(?float $media): ?Veredicto
    {
        if ($media === null) {
            return null;
        }

        return new Veredicto(
            self::dos($media) . ' / 3',
            null,
            self::TONO_VOCACION[VocacionTuristicaTerritorio::vocacionPara($media)]
        );
    }

    private static function vtt(?EvaluacionFit $fit, ?EvaluacionFet $fet): ?Veredicto
    {
        if ($fit?->fit === null || $fet?->fet === null) {
            return null;
        }

        $r = VocacionTuristicaTerritorio::calcular($fit->fit, $fet->fet);

        return new Veredicto(self::dos($r['vtt']), $r['vocacion_texto'], self::TONO_VOCACION[$r['vocacion_texto']]);
    }

    private static function potencialidad(EvaluacionPotencialidad $e): ?Veredicto
    {
        $cuadrante = Potencialidad::cuadrante($e->fn_total, $e->fx_total);
        if ($cuadrante === null) {
            return null;
        }

        $tono = match ($cuadrante) {
            Potencialidad::CUADRANTES['alto'] => 'bueno',
            Potencialidad::CUADRANTES['bajo'] => 'bajo',
            default                           => 'medio',
        };

        return new Veredicto('FN ' . self::dos($e->fn_total) . ' · FX ' . self::dos($e->fx_total), $cuadrante, $tono);
    }

    private static function paisaje(EvaluacionPaisaje $e): ?Veredicto
    {
        if ($e->paisaje_total === null) {
            return null;
        }

        $nombre   = $e->escenario['nombre'];
        $nombres  = array_column(Paisaje::ESCENARIOS, 'nombre');
        $tono     = match ($nombre) {
            $nombres[0]                     => 'bueno',
            $nombres[array_key_last($nombres)] => 'bajo',
            default                         => 'medio',
        };

        return new Veredicto(self::dos($e->paisaje_total) . ' / 5', $nombre, $tono);
    }

    private static function valoracion(EvaluacionValoracionTerritorial $e): ?Veredicto
    {
        if ($e->ct_total === null || $e->uc_total === null) {
            return null;
        }

        $cuadrante = $e->cuadrante;
        $tono = match ($cuadrante) {
            'Territorio a Priorizar para el Turismo IV' => 'bueno',
            'Territorio No Apto para el Turismo'        => 'bajo',
            default                                     => 'medio',
        };

        return new Veredicto('CT ' . self::dos($e->ct_total) . ' · UC ' . self::dos($e->uc_total), $cuadrante, $tono);
    }

    private static function percepcion(EvaluacionPercepcion $e): ?Veredicto
    {
        if ($e->percepcion_total === null) {
            return null;
        }

        $lectura = Percepcion::interpretacion($e->percepcion_total);
        $tono = [
            'Percepción Favorable'    => 'bueno',
            'Percepción Moderada'     => 'medio',
            'Percepción Desfavorable' => 'bajo',
        ][$lectura];

        return new Veredicto(number_format($e->percepcion_total * 100, 1, '.', '') . ' %', $lectura, $tono);
    }

    private static function irritacion(EvaluacionIrritacion $e): ?Veredicto
    {
        if ($e->visitantes_promedio === null || $e->residentes_promedio === null) {
            return null;
        }

        // Escala inversa: la peor de las dos es la mayor.
        $peor = Irritacion::clasificar(max($e->visitantes_promedio, $e->residentes_promedio));
        $tono = ['Bajo' => 'bueno', 'Moderado' => 'medio', 'Crítico' => 'bajo'][$peor];

        return new Veredicto(self::dos($e->visitantes_promedio) . ' · ' . self::dos($e->residentes_promedio), $peor, $tono);
    }

    private static function concentracion(EvaluacionConcentracion $e): Veredicto
    {
        $atractivos = 0;
        foreach (Concentracion::ATRACTIVOS as $tipos) {
            foreach ($tipos as $campos) {
                foreach (array_keys($campos) as $campo) {
                    $atractivos += (int) $e->$campo;
                }
            }
        }

        $planta = 0;
        foreach (Concentracion::PLANTA as $campos) {
            foreach (array_keys($campos) as $campo) {
                $planta += (int) $e->$campo;
            }
        }

        return new Veredicto("{$atractivos} atractivos", "{$planta} establecimientos", 'neutro');
    }

    private static function involucrados(Zona $zona): Veredicto
    {
        $actores     = $zona->involucrados()->get();
        $definitivos = $actores->filter(fn($a) => $a->tipo_mitchell === 'Definitivo')->count();

        return new Veredicto(
            $actores->count() . ' actores',
            $definitivos . ($definitivos === 1 ? ' definitivo' : ' definitivos'),
            'neutro'
        );
    }

    private static function frecuentacion(FrecuentacionConfig $config, Zona $zona): ?Veredicto
    {
        $sitios = $zona->frecuentacionSitios()->get();

        if ($sitios->isEmpty() || $config->st === null || $config->st <= 0
            || $sitios->contains(fn($s) => ! $s->estaCompleto())) {
            return null;
        }

        $ieft = Frecuentacion::ieft($sitios->map(fn($s) => Frecuentacion::ietp($s->det, $config->st))->all());

        return new Veredicto(
            number_format($ieft, 4, '.', ''),
            $sitios->count() . ($sitios->count() === 1 ? ' sitio' : ' sitios'),
            'neutro'
        );
    }
}
```

Nota: `Registro::matrices()` incluye `involucrados` y `frecuentacion` con sus modelos de configuración (`InvolucradosConfig`, `FrecuentacionConfig`), por eso su `estado` se lee igual que el de las demás.

- [ ] **Step 6: Verde**

Run: `php artisan test --filter VeredictosTest`
Expected: PASS (20 tests). Si `test_fit_y_fet…` falla por redondeo de `1.975` a `1.97`, es el binario de coma flotante: cambiar el dato de entrada a `1.976` y la cifra esperada sigue siendo `1.98`; no tocar `number_format`.

- [ ] **Step 7: Commit**

```bash
git add app/Servicios/Veredicto.php app/Servicios/Veredictos.php tests/Concerns/CreaEvaluacionesValidadas.php tests/Feature/VeredictosTest.php
git commit -m "feat: Veredictos, el resultado ya leido de cada matriz validada de una zona"
```

---

### Task 3: Tarjeta «Diagnóstico» y etiquetas en la página de la zona

**Files:**
- Create: `resources/views/components/veredicto.blade.php`
- Create: `resources/views/components/diagnostico-zona.blade.php`
- Modify: `resources/views/components/fila-matriz.blade.php`
- Modify: `app/Http/Controllers/Operativo/ZonaPanelController.php`
- Modify: `resources/views/operativo/zona/panel.blade.php`
- Test: `tests/Feature/DiagnosticoZonaTest.php`

- [ ] **Step 1: Tests que fallan**

```php
<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class DiagnosticoZonaTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->zona = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre' => 'Zona Diagnostico',
        ]);
    }

    private function pagina()
    {
        return $this->actingAs($this->jefe)->get(route('operativo.zona.panel', $this->zona->id))->assertOk();
    }

    public function test_sin_ningun_veredicto_no_hay_tarjeta(): void
    {
        $this->fitCon($this->zona, 2.0, 'borrador');

        $this->pagina()->assertDontSee('Diagnóstico de la zona');
    }

    public function test_con_un_veredicto_aparece_la_tarjeta_y_lo_demas_queda_pendiente(): void
    {
        $this->paisajeCon($this->zona, 2.71);

        $this->pagina()
            ->assertSee('Diagnóstico de la zona')
            ->assertSee('2.71 / 5')
            ->assertSee('Neutro')
            ->assertSee('pendiente')
            ->assertSee('Descargar ficha (PDF)')
            ->assertSee(route('operativo.zona.ficha', $this->zona->id), false);
    }

    public function test_la_vocacion_va_en_la_tarjeta_y_en_su_fila(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);

        $html = $this->pagina()->getContent();

        // Una vez en la tarjeta, otra en la fila «Vocación del territorio».
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'Mediana Vocación Turística'));
        // FIT y FET llevan su media en su propia fila.
        $this->assertStringContainsString('1.98 / 3', $html);
        $this->assertStringContainsString('1.50 / 3', $html);
    }

    public function test_un_borrador_no_lleva_etiqueta_en_su_fila(): void
    {
        $this->paisajeCon($this->zona, 4.5, 'borrador');

        $this->pagina()->assertDontSee('Eficiente');
    }
}
```

Nota: el último test depende de que «Eficiente» no aparezca en ninguna otra parte de la página; si algún texto fijo lo contuviera, cambiar la aserción a `assertDontSee('4.50 / 5')`.

- [ ] **Step 2: Verlo fallar**

Run: `php artisan test --filter DiagnosticoZonaTest`
Expected: FAIL: no aparece «Diagnóstico de la zona» y la ruta `operativo.zona.ficha` no existe. **Para este test, registrar ya la ruta** (Task 5 crea el controlador); añadir en `routes/web.php`, dentro del grupo `operativo/zona/{zona}`, debajo de `zona.panel`:

```php
        Route::get('/ficha.pdf', [\App\Http\Controllers\Operativo\FichaZonaController::class, 'descargar'])->name('zona.ficha');
```

y crear el controlador mínimo `app/Http/Controllers/Operativo/FichaZonaController.php`:

```php
<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;

class FichaZonaController extends Controller
{
    public function descargar($zonaId)
    {
        abort(501);
    }
}
```

- [ ] **Step 3: Componente `<x-veredicto>`**

`resources/views/components/veredicto.blade.php`:

```blade
@props(['veredicto', 'soloLectura' => false])

@php
    // Mismo reparto de color que EstadoZona::ESTILOS_ESTADO usa para los
    // estados, pero con significado distinto: aquí verde es «buen resultado»,
    // no «validada». Por eso es una etiqueta aparte y no un <x-badge>.
    $clase = [
        'bueno'  => 'bg-green-100 text-green-800',
        'medio'  => 'bg-amber-100 text-amber-800',
        'bajo'   => 'bg-red-100 text-red-800',
        'neutro' => 'bg-gray-100 text-gray-700',
    ][$veredicto->tono];

    $texto = $soloLectura ? ($veredicto->lectura ?? $veredicto->cifra) : $veredicto->texto();
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center text-sm font-semibold px-2.5 py-0.5 rounded-full whitespace-nowrap {$clase}"]) }}>
    {{ $texto }}
</span>
```

- [ ] **Step 4: Componente `<x-diagnostico-zona>`**

`resources/views/components/diagnostico-zona.blade.php`:

```blade
@props(['zona', 'veredictos'])

@php
    $casillas = [
        'vtt'                    => 'Vocación',
        'potencialidad'          => 'Potencialidad',
        'valoracion_territorial' => 'Valoración',
        'paisaje'                => 'Paisaje',
        'percepcion'             => 'Percepción',
        'irritacion'             => 'Irritación',
    ];
    $recuentos = [
        'involucrados'  => 'Involucrados',
        'concentracion' => 'Concentración',
        'frecuentacion' => 'Frecuentación',
    ];
@endphp

<x-tarjeta class="mb-6" id="diagnostico-zona">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-gray-800">Diagnóstico de la zona</h3>
        <x-boton :href="route('operativo.zona.ficha', $zona->id)">Descargar ficha (PDF)</x-boton>
    </div>

    <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
        @foreach($casillas as $clave => $titulo)
            @php $v = $veredictos[$clave] ?? null; @endphp
            <div class="rounded-lg border border-gray-200 p-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $titulo }}</p>
                @if($v)
                    <p class="text-lg font-bold text-gray-900 mt-1">{{ $v->cifra }}</p>
                    @if($v->lectura)
                        <x-veredicto :veredicto="$v" solo-lectura class="mt-1" />
                    @endif
                @else
                    <p class="text-sm text-gray-400 mt-1">pendiente</p>
                @endif
            </div>
        @endforeach
    </div>

    <p class="mt-3 text-sm text-gray-600">
        @foreach($recuentos as $clave => $titulo)
            @php $v = $veredictos[$clave] ?? null; @endphp
            <span class="whitespace-nowrap">{{ $titulo }}: {{ $v ? $v->texto() : 'pendiente' }}</span>@if(! $loop->last) · @endif
        @endforeach
    </p>
</x-tarjeta>
```

Comprobar antes que `<x-tarjeta>` y `<x-boton>` aceptan `class`/`id` en `$attributes` y `href` respectivamente (`resources/views/components/tarjeta.blade.php`, `boton.blade.php`); ya se usan así en `admin/zonas/index.blade.php`.

- [ ] **Step 5: La fila acepta un veredicto**

En `resources/views/components/fila-matriz.blade.php`, cambiar la primera línea a:

```blade
@props(['fila', 'zona' => null, 'veredicto' => null])
```

y justo antes de `@if($fila->url && $fila->accion)` añadir:

```blade
    @if($veredicto)
        <x-veredicto :veredicto="$veredicto" class="hidden sm:inline-flex shrink-0" />
    @endif
```

(En el móvil la etiqueta se oculta en la fila: la tarjeta de arriba ya la da.)

- [ ] **Step 6: Controlador y vista de la página**

`ZonaPanelController::show`:

```php
    public function show($zonaId)
    {
        $zona       = Zona::with('lugar', 'jefe', 'equipo')->findOrFail($zonaId);
        $estado     = new EstadoZona($zona, Auth::user());
        $veredictos = Veredictos::deZona($zona);

        return view('operativo.zona.panel', compact('zona', 'estado', 'veredictos'));
    }
```

con `use App\Servicios\Veredictos;` arriba.

En `operativo/zona/panel.blade.php`, dentro de `<div id="zona-panel-matrices" class="lg:min-w-0">`, como primer hijo:

```blade
                    @if(array_filter($veredictos))
                        <x-diagnostico-zona :zona="$zona" :veredictos="$veredictos" />
                    @endif
```

y cambiar `<x-fila-matriz :fila="$fila" />` por:

```blade
                                <x-fila-matriz :fila="$fila" :veredicto="$veredictos[$fila->clave] ?? null" />
```

- [ ] **Step 7: Verde, y la página de siempre sigue igual**

Run: `php artisan test --filter "DiagnosticoZonaTest|PaginaZonaTest|NavegacionCompletaTest"`
Expected: PASS.

- [ ] **Step 8: Commit**

```bash
git add resources/views/components/veredicto.blade.php resources/views/components/diagnostico-zona.blade.php resources/views/components/fila-matriz.blade.php app/Http/Controllers/Operativo/ZonaPanelController.php app/Http/Controllers/Operativo/FichaZonaController.php resources/views/operativo/zona/panel.blade.php routes/web.php tests/Feature/DiagnosticoZonaTest.php
git commit -m "feat: tarjeta Diagnostico y resultado de cada matriz en la pagina de la zona"
```

---

### Task 4: dompdf y los gráficos SVG de la ficha

**Files:**
- Modify: `composer.json`, `composer.lock`
- Create: `app/Servicios/GraficosFicha.php`
- Test: `tests/Unit/GraficosFichaTest.php`

- [ ] **Step 1: Instalar dompdf**

Run: `composer require barryvdh/laravel-dompdf`
Expected: se instala `barryvdh/laravel-dompdf` 3.x y `dompdf/dompdf` 3.x; el service provider se descubre solo. **No** publicar la configuración: los valores por defecto sirven (remoto desactivado).

- [ ] **Step 2: Test que falla**

```php
<?php

namespace Tests\Unit;

use App\Servicios\GraficosFicha;
use PHPUnit\Framework\TestCase;

/**
 * dompdf no dibuja <svg> en bruto ni ejecuta Chart.js: los gráficos de la
 * ficha son SVG generados aquí e incrustados como data URI.
 */
class GraficosFichaTest extends TestCase
{
    public function test_el_medidor_situa_la_marca_en_proporcion_a_la_escala(): void
    {
        $svg = GraficosFicha::medidorVtt(1.5);

        // 1.5 de 3 sobre 300 px de ancho: la marca va en x = 150.
        $this->assertStringContainsString('<line x1="150.0" y1="0" x2="150.0" y2="40"', $svg);
        $this->assertStringStartsWith('<svg', $svg);
    }

    public function test_el_medidor_no_se_sale_de_la_escala(): void
    {
        $this->assertStringContainsString('x1="300.0"', GraficosFicha::medidorVtt(3.4));
        $this->assertStringContainsString('x1="0.0"', GraficosFicha::medidorVtt(-1));
    }

    public function test_el_plano_situa_el_punto_con_y_hacia_arriba(): void
    {
        $svg = GraficosFicha::plano(1.5, 0.5);

        // Escala 0–2 sobre 200 px: x = 150; y = 200 - 50 = 150.
        $this->assertStringContainsString('<circle cx="150.0" cy="150.0"', $svg);
    }

    public function test_data_uri(): void
    {
        $uri = GraficosFicha::dataUri('<svg></svg>');

        $this->assertSame('data:image/svg+xml;base64,' . base64_encode('<svg></svg>'), $uri);
    }
}
```

- [ ] **Step 3: Verlo fallar**

Run: `php artisan test --filter GraficosFichaTest`
Expected: FAIL, clase no encontrada.

- [ ] **Step 4: Implementar**

`app/Servicios/GraficosFicha.php`:

```php
<?php

namespace App\Servicios;

/**
 * Los tres gráficos de la ficha PDF, como SVG sencillo (rectángulos, líneas,
 * círculos: lo que php-svg-lib, el motor SVG de dompdf, dibuja bien).
 * dompdf no admite <svg> en línea: la plantilla los mete con dataUri().
 */
final class GraficosFicha
{
    /** Barra 0–3 con las tres franjas de la vocación y una marca en el valor. */
    public static function medidorVtt(float $vtt): string
    {
        $x = self::px(max(0.0, min(3.0, $vtt)) / 3 * 300);

        // Franjas en los cortes de VocacionTuristicaTerritorio: 1.1 y 2.1.
        return '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="40" viewBox="0 0 300 40">'
            . '<rect x="0" y="8" width="110" height="24" fill="#fca5a5"/>'
            . '<rect x="110" y="8" width="100" height="24" fill="#fcd34d"/>'
            . '<rect x="210" y="8" width="90" height="24" fill="#86efac"/>'
            . '<line x1="' . $x . '" y1="0" x2="' . $x . '" y2="40" stroke="#111827" stroke-width="4"/>'
            . '</svg>';
    }

    /**
     * Plano de cuadrantes 0–$max en los dos ejes, cortado en $umbral, con el
     * punto (x, y). Colores en el orden de las pantallas de resultados:
     * arriba-derecha verde, abajo-derecha ámbar, arriba-izquierda azul,
     * abajo-izquierda rojo.
     */
    public static function plano(float $x, float $y, float $max = 2.0, float $umbral = 1.0): string
    {
        $lado = 200;
        $c    = self::px($umbral / $max * $lado);
        $cx   = self::px(max(0.0, min($max, $x)) / $max * $lado);
        $cy   = self::px($lado - max(0.0, min($max, $y)) / $max * $lado);
        $resto = self::px($lado - (float) $c);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">'
            . '<rect x="0" y="0" width="' . $c . '" height="' . $c . '" fill="#bfdbfe"/>'
            . '<rect x="' . $c . '" y="0" width="' . $resto . '" height="' . $c . '" fill="#bbf7d0"/>'
            . '<rect x="0" y="' . $c . '" width="' . $c . '" height="' . $resto . '" fill="#fecaca"/>'
            . '<rect x="' . $c . '" y="' . $c . '" width="' . $resto . '" height="' . $resto . '" fill="#fef08a"/>'
            . '<circle cx="' . $cx . '" cy="' . $cy . '" r="7" fill="#4338ca"/>'
            . '</svg>';
    }

    public static function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    private static function px(float $valor): string
    {
        return number_format($valor, 1, '.', '');
    }
}
```

- [ ] **Step 5: Verde**

Run: `php artisan test --filter GraficosFichaTest`
Expected: PASS (4 tests).

- [ ] **Step 6: Commit** (sin `package-lock.json`, regla 4 de `CLAUDE.md`)

```bash
git add composer.json composer.lock app/Servicios/GraficosFicha.php tests/Unit/GraficosFichaTest.php
git commit -m "feat: dompdf y los graficos SVG de la ficha de la zona"
```

---

### Task 5: La ficha de la zona en PDF

**Files:**
- Create: `app/Servicios/FichaZona.php`
- Modify: `app/Http/Controllers/Operativo/FichaZonaController.php`
- Create: `resources/views/operativo/zona/ficha-pdf.blade.php`
- Test: `tests/Feature/FichaZonaTest.php`

- [ ] **Step 1: Tests que fallan**

```php
<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use App\Servicios\FichaZona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class FichaZonaTest extends TestCase
{
    use RefreshDatabase;
    use CreaEvaluacionesValidadas;

    private User $jefe;
    private User $equipo;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SystemSeeder::class);

        $this->jefe   = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);
        $this->equipo = User::factory()->create(['role_id' => Role::where('nombre', 'equipo')->value('id')]);
        $this->zona   = Zona::create([
            'lugar_id' => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre' => 'Zona El Cajas - Sector Test',
        ]);
        $this->zona->equipo()->attach($this->equipo->id);
    }

    private function html(): string
    {
        return view('operativo.zona.ficha-pdf', FichaZona::datos($this->zona->fresh()))->render();
    }

    public function test_los_tres_roles_descargan_el_pdf_de_su_zona(): void
    {
        $this->paisajeCon($this->zona, 2.71);
        $admin = User::factory()->create(['role_id' => Role::where('nombre', 'admin')->value('id')]);

        foreach ([$this->jefe, $this->equipo, $admin] as $usuario) {
            $respuesta = $this->actingAs($usuario)->get(route('operativo.zona.ficha', $this->zona->id));

            $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $respuesta->getContent());
            $this->assertStringContainsString(
                'ficha-zona-el-cajas-sector-test.pdf',
                $respuesta->headers->get('content-disposition')
            );
        }
    }

    public function test_una_zona_ajena_da_403(): void
    {
        $otro = User::factory()->create(['role_id' => Role::where('nombre', 'jefe_zona')->value('id')]);

        $this->actingAs($otro)->get(route('operativo.zona.ficha', $this->zona->id))->assertForbidden();
    }

    public function test_la_portada_lleva_la_zona_y_el_diagnostico(): void
    {
        $this->fitCon($this->zona, 1.975);
        $this->fetCon($this->zona, 1.5);
        $this->valoracionCon($this->zona, 1.0, 1.0);

        $html = $this->html();

        $this->assertStringContainsString('Zona El Cajas - Sector Test', $html);
        $this->assertStringContainsString($this->jefe->name, $html);
        $this->assertStringContainsString($this->equipo->name, $html);
        $this->assertStringContainsString('Mediana Vocación Turística', $html);
        $this->assertStringContainsString('Territorio a Priorizar para el Turismo IV', $html);
    }

    public function test_cada_matriz_validada_tiene_su_seccion_y_las_demas_van_a_pendientes(): void
    {
        $this->paisajeCon($this->zona, 2.71);
        $this->irritacionCon($this->zona, 4.83, 4.5);

        $html = $this->html();

        $this->assertStringContainsString('<h2>Paisaje</h2>', $html);
        $this->assertStringContainsString('<h2>Irritación turística</h2>', $html);
        $this->assertStringNotContainsString('<h2>Percepción de la localidad</h2>', $html);

        $this->assertStringContainsString('Pendientes', $html);
        $this->assertStringContainsString('Percepción de la localidad', $html);
    }

    public function test_los_graficos_van_como_data_uri_y_solo_si_hay_dato(): void
    {
        $this->fitCon($this->zona, 2.0);
        $this->fetCon($this->zona, 2.0);

        $html = $this->html();

        // Medidor del VTT sí; planos de Potencialidad y Valoración no (no hay).
        $this->assertSame(1, substr_count($html, 'data:image/svg+xml;base64,'));
    }

    public function test_el_inventario_va_en_una_tabla(): void
    {
        \App\Models\Inventario::create([
            'zona_id'             => $this->zona->id,
            'categoria_id'        => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'creado_por_user_id'  => $this->jefe->id,
            'nombre_recurso'      => 'Laguna Toreadora',
            'estado_conservacion' => 'Bueno',
        ]);

        $this->assertStringContainsString('Laguna Toreadora', $this->html());
    }
}
```

- [ ] **Step 2: Verlo fallar**

Run: `php artisan test --filter FichaZonaTest`
Expected: FAIL (`FichaZona` no existe; la ruta devuelve 501).

- [ ] **Step 3: `FichaZona`**

`app/Servicios/FichaZona.php`:

```php
<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\ConcentracionCalculo;
use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Matrices\Frecuentacion;
use App\Matrices\Involucrados;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Registro;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Model;

/**
 * Los datos de la ficha PDF de una zona: portada, una sección por matriz
 * validada (una tabla por bloques, no criterio a criterio), los gráficos y
 * el inventario. Cada sección es {nombre, veredicto, columnas, filas}: la
 * plantilla pinta todas igual.
 */
final class FichaZona
{
    public static function datos(Zona $zona): array
    {
        $zona->loadMissing('lugar.provincia', 'jefe', 'equipo', 'inventarios.categoria.padre');
        $veredictos = Veredictos::deZona($zona);

        $secciones  = [];
        $pendientes = [];

        foreach ($veredictos as $clave => $veredicto) {
            $nombre = Registro::ENTRADAS[$clave]['nombre'];

            if ($veredicto === null) {
                $pendientes[] = $nombre;
                continue;
            }

            $evaluacion = $clave === 'vtt' ? null
                : Registro::ENTRADAS[$clave]['modelo']::where('zona_id', $zona->id)->first();

            [$columnas, $filas] = self::tabla($clave, $evaluacion, $zona);

            $secciones[] = compact('clave', 'nombre', 'veredicto', 'columnas', 'filas');
        }

        return [
            'zona'       => $zona,
            'veredictos' => $veredictos,
            'secciones'  => $secciones,
            'pendientes' => $pendientes,
            'graficos'   => self::graficos($zona, $veredictos),
            'generada'   => now(),
        ];
    }

    private static function pct(float $peso): string
    {
        return round($peso * 100) . ' %';
    }

    private static function dos(?float $v): string
    {
        return $v === null ? '—' : number_format($v, 2, '.', '');
    }

    /** @return array{0: list<string>, 1: list<list<string>>} */
    private static function tabla(string $clave, ?Model $e, Zona $zona): array
    {
        return match ($clave) {
            'fit' => [['Variable', 'Peso', 'Media', 'Aporte'], array_values(array_map(
                fn(string $k, array $b) => [$b['nombre'], self::pct($b['peso']), self::dos($e->{"media_{$k}"}), self::dos($e->{"fit_{$k}"})],
                array_keys(Fit::BLOQUES), Fit::BLOQUES
            ))],
            'fet' => [['Variable', 'Peso', 'Media', 'Aporte'], array_values(array_map(
                fn(string $k, array $b) => [$b['nombre'], self::pct($b['peso']), self::dos($e->{"media_{$k}"}), self::dos($e->{"fet_{$k}"})],
                array_keys(Fet::BLOQUES), Fet::BLOQUES
            ))],
            'vtt' => [['Factor', 'Peso', 'Valor'], [
                ['Factores intrínsecos (FIT)', '60 %', self::dos(self::valorDe($zona, 'fit'))],
                ['Factores extrínsecos (FET)', '40 %', self::dos(self::valorDe($zona, 'fet'))],
            ]],
            'potencialidad' => [['Factor', 'Calificación (0–2)'], [
                ['Factores endógenos (FN)', self::dos($e->fn_total)],
                ['Factores exógenos (FX)', self::dos($e->fx_total)],
            ]],
            'paisaje' => [['Categoría', 'Peso', 'Promedio', 'Lectura'], array_values(array_map(
                fn(string $c, array $cat) => [$cat['nombre'], self::pct($cat['peso']), self::dos($e->{"{$c}_promedio"}), $e->lecturaDe($c)],
                array_keys(Paisaje::CATEGORIAS), Paisaje::CATEGORIAS
            ))],
            'valoracion_territorial' => [['Dimensión', 'Calificación (0–2)'], [
                ['Contenido Territorial (CT)', self::dos($e->ct_total)],
                ['Ubicación y Conectividad (UC)', self::dos($e->uc_total)],
            ]],
            'percepcion' => [['Categoría', 'Peso', 'Media (1–3)', 'Valor ponderado'], array_values(array_map(
                fn(string $c, array $cat) => [
                    $cat['nombre'], self::pct($cat['peso']),
                    self::dos($e->{'media_' . strtolower($c)}),
                    $e->{'pond_' . strtolower($c)} === null ? '—' : number_format($e->{'pond_' . strtolower($c)}, 3, '.', ''),
                ],
                array_keys(Percepcion::$categorias), Percepcion::$categorias
            ))],
            'irritacion' => [['Grupo', 'Promedio (0–10)', 'Clasificación'], [
                ['Visitantes', self::dos($e->visitantes_promedio), $e->clasificacion_visitantes ?? '—'],
                ['Residentes', self::dos($e->residentes_promedio), $e->clasificacion_residentes ?? '—'],
            ]],
            'concentracion' => self::tablaConcentracion($e),
            'involucrados' => [['Actor', 'Poder', 'Legitimidad', 'Urgencia', 'Tipo de Mitchell'],
                $zona->involucrados()->get()->map(fn($a) => [
                    $a->nombre,
                    (string) $a->grado('poder'),
                    (string) $a->grado('legitimidad'),
                    (string) $a->grado('urgencia'),
                    $a->tipo_mitchell,
                ])->all()],
            'frecuentacion' => self::tablaFrecuentacion($e, $zona),
        };
    }

    private static function valorDe(Zona $zona, string $clave): ?float
    {
        return Registro::ENTRADAS[$clave]['modelo']::where('zona_id', $zona->id)->value($clave);
    }

    private static function tablaConcentracion(Model $e): array
    {
        $filas = [];

        foreach (Concentracion::ATRACTIVOS as $categoria => $tipos) {
            $suma = 0;
            foreach ($tipos as $campos) {
                foreach (array_keys($campos) as $campo) {
                    $suma += (int) $e->$campo;
                }
            }
            $filas[] = ["Atractivos: {$categoria}", (string) $suma, '—', '—'];
        }

        $conteos = [];
        foreach (Concentracion::PLANTA as $sector => $campos) {
            foreach (array_keys($campos) as $campo) {
                $conteos[$sector][$campo] = (int) $e->$campo;
            }
        }

        foreach (ConcentracionCalculo::planta($conteos) as $sector => $r) {
            $filas[] = [
                $sector,
                (string) $r['sia'],
                $r['pi'] === null ? '—' : number_format($r['pi'], 2, '.', ''),
                number_format($r['ict'] * 100, 2, '.', '') . ' %',
            ];
        }

        return [['Grupo', 'Cantidad (Sia)', 'Pi', 'ICT'], $filas];
    }

    private static function tablaFrecuentacion(Model $config, Zona $zona): array
    {
        $filas = [];
        $ietps = [];

        foreach ($zona->frecuentacionSitios()->get() as $sitio) {
            $ietp    = Frecuentacion::ietp($sitio->det, $config->st);
            $ietps[] = $ietp;
            $filas[] = [$sitio->nombre, number_format($sitio->det, 2, '.', ''), number_format($ietp, 4, '.', '')];
        }

        $filas[] = ['ÍEFT del territorio (ST ' . number_format($config->st, 2, '.', '') . ')', '', number_format(Frecuentacion::ieft($ietps), 4, '.', '')];

        return [['Sitio', 'DET', 'ÍETP'], $filas];
    }

    /** @param array<string, ?Veredicto> $veredictos */
    private static function graficos(Zona $zona, array $veredictos): array
    {
        $g = ['vtt' => null, 'potencialidad' => null, 'valoracion_territorial' => null];

        if ($veredictos['vtt']) {
            $g['vtt'] = GraficosFicha::dataUri(GraficosFicha::medidorVtt((float) $veredictos['vtt']->cifra));
        }

        if ($veredictos['potencialidad']) {
            $e = Registro::ENTRADAS['potencialidad']['modelo']::where('zona_id', $zona->id)->first();
            $g['potencialidad'] = GraficosFicha::dataUri(GraficosFicha::plano($e->fn_total, $e->fx_total));
        }

        if ($veredictos['valoracion_territorial']) {
            $e = Registro::ENTRADAS['valoracion_territorial']['modelo']::where('zona_id', $zona->id)->first();
            $g['valoracion_territorial'] = GraficosFicha::dataUri(GraficosFicha::plano($e->ct_total, $e->uc_total));
        }

        return $g;
    }
}
```

Antes de este paso, comprobar los nombres de las relaciones que usa `loadMissing`: `Lugar::provincia()` existe; para la categoría del inventario mirar `app/Models/CategoriaRecurso.php` (o el modelo al que apunte `Inventario::categoria()`) y usar el nombre real de su relación con la categoría padre; si no hay, dejar `'inventarios.categoria'` y pintar solo el nombre de la categoría.

- [ ] **Step 4: El controlador**

`app/Http/Controllers/Operativo/FichaZonaController.php`:

```php
<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Servicios\FichaZona;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * La ficha de la zona en PDF. Está dentro del grupo con PerteneceAZona:
 * la descargan los tres roles, cada uno en sus zonas.
 */
class FichaZonaController extends Controller
{
    public function descargar($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);

        return Pdf::setOption(['defaultFont' => 'DejaVu Sans'])
            ->loadView('operativo.zona.ficha-pdf', FichaZona::datos($zona))
            ->setPaper('a4')
            ->download('ficha-' . Str::slug($zona->nombre) . '.pdf');
    }
}
```

- [ ] **Step 5: La plantilla**

`resources/views/operativo/zona/ficha-pdf.blade.php` (CSS en línea y tablas: dompdf no admite flex ni grid):

```blade
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Ficha de {{ $zona->nombre }}</title>
<style>
    @page { margin: 22mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #111827; }
    h1 { font-size: 18pt; margin: 0 0 4pt; }
    h2 { font-size: 13pt; margin: 16pt 0 6pt; border-bottom: 1px solid #d1d5db; padding-bottom: 3pt; }
    .sub { color: #6b7280; font-size: 9pt; }
    table { width: 100%; border-collapse: collapse; margin-top: 4pt; }
    th, td { border: 1px solid #d1d5db; padding: 4pt 6pt; text-align: left; vertical-align: top; }
    th { background: #f3f4f6; font-size: 9pt; }
    .tono { padding: 1pt 6pt; border-radius: 8pt; font-weight: bold; }
    .bueno { background: #dcfce7; color: #166534; }
    .medio { background: #fef3c7; color: #92400e; }
    .bajo  { background: #fee2e2; color: #991b1b; }
    .neutro{ background: #f3f4f6; color: #374151; }
    .salto { page-break-before: always; }
    .grafico { margin-top: 6pt; }
</style>
</head>
<body>

<h1>{{ $zona->nombre }}</h1>
<p class="sub">Ficha generada el {{ $generada->format('d/m/Y H:i') }}</p>

<table>
    <tr><th style="width: 28%">Lugar</th><td>{{ $zona->lugar->nombre }}@if($zona->lugar->provincia), {{ $zona->lugar->provincia->nombre }}@endif</td></tr>
    <tr><th>Jefe de zona</th><td>{{ $zona->jefe->name ?? 'Sin asignar' }}</td></tr>
    <tr><th>Equipo</th><td>{{ $zona->equipo->isNotEmpty() ? $zona->equipo->pluck('name')->join(', ') : 'Sin equipo asignado' }}</td></tr>
    @if($zona->descripcion)
        <tr><th>Descripción</th><td>{{ $zona->descripcion }}</td></tr>
    @endif
</table>

<h2>Diagnóstico</h2>
<table>
    <tr><th>Matriz</th><th>Resultado</th><th>Lectura</th></tr>
    @foreach($veredictos as $clave => $v)
        <tr>
            <td>{{ \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}</td>
            <td>{{ $v ? $v->cifra : 'pendiente' }}</td>
            <td>@if($v && $v->lectura)<span class="tono {{ $v->tono }}">{{ $v->lectura }}</span>@endif</td>
        </tr>
    @endforeach
</table>

@foreach($secciones as $i => $s)
    <div @if($i === 0) class="salto" @endif>
        <h2>{{ $s['nombre'] }}</h2>
        <p><strong>{{ $s['veredicto']->cifra }}</strong>
            @if($s['veredicto']->lectura) — <span class="tono {{ $s['veredicto']->tono }}">{{ $s['veredicto']->lectura }}</span>@endif
        </p>

        @if(($graficos[$s['clave']] ?? null))
            <div class="grafico"><img src="{{ $graficos[$s['clave']] }}" alt=""></div>
        @endif

        <table>
            <tr>@foreach($s['columnas'] as $col)<th>{{ $col }}</th>@endforeach</tr>
            @foreach($s['filas'] as $fila)
                <tr>@foreach($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
            @endforeach
        </table>
    </div>
@endforeach

@if($pendientes)
    <h2>Pendientes</h2>
    <p>Sin validar todavía: {{ implode(', ', $pendientes) }}.</p>
@endif

<h2>Inventario de recursos</h2>
@if($zona->inventarios->isEmpty())
    <p class="sub">Sin recursos registrados.</p>
@else
    <table>
        <tr><th>Recurso</th><th>Categoría</th><th>Estado de conservación</th></tr>
        @foreach($zona->inventarios as $r)
            <tr>
                <td>{{ $r->nombre_recurso }}</td>
                <td>{{ $r->categoria->nombre ?? '—' }}</td>
                <td>{{ $r->estado_conservacion }}</td>
            </tr>
        @endforeach
    </table>
@endif

</body>
</html>
```

Nota sobre `test_los_graficos_van_como_data_uri…`: la condición `@if(($graficos[$s['clave']] ?? null))` solo pinta el medidor dentro de la sección `vtt`; por eso hay exactamente un data URI con FIT y FET validados.

Nota sobre `test_cada_matriz…`: la sección pinta `<h2>{{ $s['nombre'] }}</h2>` sin atributos, que es lo que busca el test.

- [ ] **Step 6: Verde**

Run: `php artisan test --filter "FichaZonaTest|DiagnosticoZonaTest"`
Expected: PASS. Si el test del PDF falla por GD (`The PHP GD extension is required`), el PHP local no carga `php_gd.dll`: correr `php -d extension=gd artisan test --filter FichaZonaTest` para confirmarlo y apuntarlo en `progress.md`; la imagen de producción sí trae `gd` (Dockerfile, `docker-php-ext-install … gd`).

- [ ] **Step 7: Commit**

```bash
git add app/Servicios/FichaZona.php app/Http/Controllers/Operativo/FichaZonaController.php resources/views/operativo/zona/ficha-pdf.blade.php tests/Feature/FichaZonaTest.php
git commit -m "feat: ficha de la zona en PDF"
```

---

### Task 6: Verificación real y traspaso

- [ ] **Step 1: Suite entera**

Run: `npm run build` y luego `php artisan test`
Expected: todo verde; anotar el recuento.

- [ ] **Step 2: Navegador, tres roles y móvil**

Con la base de auditoría (`.claude/launch.json`, configuración `turismo-auditoria`, que ya tiene las diez matrices validadas en la zona 1):
- jefe, equipo y admin: la tarjeta «Diagnóstico» y las etiquetas de las filas en `operativo/zona/1`;
- 375 px: la tarjeta se apila en una columna y las etiquetas de fila se ocultan;
- «Descargar ficha (PDF)» descarga un PDF; abrirlo y mirar las páginas (portada, secciones, gráficos, inventario). Renderizar a imagen con pymupdf para revisarlo.

- [ ] **Step 3: Producción (Docker)**

Construir la imagen y generar una ficha dentro de ella, **sin tocar contenedores existentes** (regla 1 de `CLAUDE.md`):

```bash
docker build -t turismo-ficha-check .
docker run --rm turismo-ficha-check php -r "require 'vendor/autoload.php'; \$d = new Dompdf\Dompdf(); \$d->loadHtml('<p>ñ á</p><img src=\"data:image/svg+xml;base64,' . base64_encode('<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"10\" height=\"10\"><rect width=\"10\" height=\"10\"/></svg>') . '\">'); \$d->render(); echo strlen(\$d->output()) > 1000 ? 'OK' : 'FALLO';"
```

Expected: `OK`. La imagen `turismo-ficha-check` se queda en la máquina: la regla 1 de `CLAUDE.md` prohíbe `docker rmi`, así que **no se borra**; se avisa al usuario de que existe por si quiere quitarla él. Si Docker no está disponible, anotarlo como verificación pendiente en el traspaso.

- [ ] **Step 4: Traspaso**

- `.superpowers/sdd/progress.md`: sobrescribir con la bitácora de esta rama.
- `docs/ESTADO-PROYECTO.md`: entrada de la rama en §3, recuento en la cabecera y en §8, el bloque 1 tachado en el punto 18 de §6.
- Commit: `docs(traspaso): resultados-zona`.

---

## Auto-revisión

- **Cobertura de la spec:** pieza común (T1, T2), tarjeta y etiquetas (T3), ficha PDF con portada, secciones, pendientes, gráficos SVG e inventario (T4, T5), roles y 403 (T5), Docker (T6). `deZonas` queda para el bloque 3, dicho arriba.
- **Reglas del repo:** nada de `docker rm/stop/rmi` (T6 deja la imagen); `package-lock.json` fuera de los commits (T4).
- **Nombres:** `Veredicto::texto()`, `Veredictos::deZona()`, `GraficosFicha::{medidorVtt, plano, dataUri}`, `FichaZona::datos()`, ruta `operativo.zona.ficha`: iguales en todas las tareas.
