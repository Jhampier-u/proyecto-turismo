# Ayuda al llenar — Plan de implementación (bloque 2)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Que quien rellena una matriz sepa qué significa cada nivel, no pierda lo escrito al salir y entienda las siglas.

**Architecture:** Los textos viven en clases PHP (`Fit`, `Fet`, `Glosario`), nunca en las vistas. Dos comportamientos de cliente (`avisoCambios`, `ayuda`) se registran una sola vez con `Alpine.data()` y se usan desde dos componentes Blade.

**Tech Stack:** Laravel 12, Blade, Alpine 3.15, Tailwind 3.4, PHPUnit. Sin dependencias nuevas.

Spec: `docs/superpowers/specs/2026-12-16-propuestas-auditoria-design.md`, bloque 2. Rama: `ayuda-al-llenar`, base `8071f8a`, 729 tests.

## Diferencias con la spec, decididas al planificar

- **Doce formularios, no once.** 8 matrices + actor + sitio + inventario **crear y editar** (dos vistas). El de la Superficie Territorial (un solo campo) queda fuera, como en la spec.
- **ST solo se explica en Frecuentación.** En Potencialidad, «ST» es «Superestructura del Turismo»: la misma sigla con otro significado. Poner ahí la ayuda explicaría algo falso.
- **«Borrar respuesta» y «Todos/Ninguno» no emiten `input` ni `change`.** Cambian el estado de Alpine a mano, así que avisan con un evento propio, `formulario-cambiado`.
- **Tras un error de validación el formulario nace «sucio»:** lo que se ve viene de `old()` y no está guardado.
- **La línea de FIT/FET lleva delante el nombre del nivel** («Medio.»): al pasar el ratón por un botón que no es el marcado, hay que saber de cuál se está leyendo.

## Erratas corregidas en los textos del instrumento

| Dice | Se escribe | Dónde |
|---|---|---|
| demuestras utilización | demuestran utilización | FIT, Senderos, 3 |
| prestadores de servicios restauración | …servicios de restauración | FIT, Restauración, 0 |
| bajos o inexistentes incidencias | bajas o inexistentes… | FET, Seguridad, 3 |
| Boletínes | Boletines | FET, fuente de Flujos y de Estadía |

Se quitó también el «0. », «1. »… inicial (el número ya está en el botón). Nada más: «categoría uno y dos» junto a «jerarquía tres» en Atractivos está así en la hoja y se respeta.

## Reglas

- PHP nativo: `php artisan test`. **Nada de Docker.** No confirmar `package-lock.json`.
- `public/build` no se versiona; no hace falta confirmar nada de ahí.
- Nombres de factory en HTML: compararlos siempre con `e($nombre)`.
- Una directiva de Alpine sin valor nunca va sobre un `<x-componente>`.

---

### Task 1: Descripción de cada nivel en FIT y FET

**Files:**
- Ya modificados (volcados por script desde el Excel): `app/Matrices/Fit.php`, `app/Matrices/Fet.php`. Cada criterio tiene `descripciones` (0–3) y `fuente`.
- Modify: `resources/views/components/criterio-pildoras.blade.php`
- Test: `tests/Feature/DescripcionesDeNivelTest.php`

- [ ] **Step 1: Test que falla**

```php
<?php

namespace Tests\Feature;

use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Models\Role;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEvaluacionesValidadas;
use Tests\TestCase;

class DescripcionesDeNivelTest extends TestCase
{
    use CreaEvaluacionesValidadas;
    use RefreshDatabase;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create([
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);

        $this->zona = Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre'       => 'Zona de prueba',
        ]);
    }

    /** @return array<string, array{0: class-string, 1: int, 2: string}> */
    public static function matrices(): array
    {
        return [
            'FIT' => [Fit::class, 18, 'operativo.evaluacion_fit.edit'],
            'FET' => [Fet::class, 9, 'operativo.evaluacion_fet.edit'],
        ];
    }

    /** @dataProvider matrices */
    public function test_ningun_criterio_se_queda_sin_texto(string $clase, int $cuantos): void
    {
        $criterios = $clase::todos();
        $this->assertCount($cuantos, $criterios);

        $vistas = [];

        foreach ($criterios as $campo => $criterio) {
            $this->assertSame(
                array_keys($criterio['niveles']),
                array_keys($criterio['descripciones']),
                "{$campo}: los niveles descritos no son los que se pueden marcar."
            );
            $this->assertNotSame('', trim($criterio['fuente']), "{$campo}: sin fuente.");

            foreach ($criterio['descripciones'] as $nivel => $texto) {
                $this->assertNotSame('', trim($texto), "{$campo}, nivel {$nivel}: sin texto.");
                // El «2. » de la hoja no se arrastra: el botón ya lo dice.
                $this->assertDoesNotMatchRegularExpression('/^\d/', $texto);
                $vistas[] = $texto;
            }
        }

        // Dos niveles con la misma frase delatarían un volcado desplazado.
        $this->assertSame($vistas, array_values(array_unique($vistas)));
    }

    /** @dataProvider matrices */
    public function test_las_cuatro_descripciones_llegan_junto_a_su_boton(string $clase, int $cuantos, string $ruta): void
    {
        $this->afirmarDescripciones($clase, $ruta, $this->jefe);
    }

    public function test_en_solo_lectura_tambien_se_leen(): void
    {
        $this->fitCon($this->zona, 1.5);

        $equipo = User::factory()->create([
            'role_id' => Role::where('nombre', 'equipo')->value('id'),
        ]);
        $this->zona->equipo()->attach($equipo->id);

        $xpath = $this->afirmarDescripciones(Fit::class, 'operativo.evaluacion_fit.edit', $equipo);

        // Que de verdad es la versión cerrada: si no, este test repetiría el
        // anterior con otro usuario.
        $this->assertSame(
            1,
            $xpath->query('//*[@data-franja="cerrada"]')->length,
            'La página no se sirvió en solo lectura.'
        );
    }

    public function test_las_matrices_sin_descripciones_no_cambian(): void
    {
        $html = $this->actingAs($this->jefe)
            ->get(route('operativo.evaluacion_paisaje.edit', $this->zona->id))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('data-descripciones', $html);
        $this->assertStringNotContainsString('mirado', $html);
    }

    private function afirmarDescripciones(string $clase, string $ruta, User $quien): \DOMXPath
    {
        $html = $this->actingAs($quien)
            ->get(route($ruta, $this->zona->id))
            ->assertOk()
            ->getContent();

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xpath = new \DOMXPath($dom);

        foreach ($clase::todos() as $campo => $criterio) {
            foreach ($criterio['descripciones'] as $nivel => $texto) {
                $radio = $xpath->query("//input[@name='{$campo}' and @value='{$nivel}']")->item(0);
                $this->assertNotNull($radio, "{$campo}: no hay botón para el nivel {$nivel}.");

                // Se sigue el aria-describedby del botón: afirma a la vez que
                // el texto está y que está atado al nivel que le toca.
                $id = $radio->getAttribute('aria-describedby');
                $descripcion = $xpath->query("//*[@id='{$id}']")->item(0);
                $this->assertNotNull($descripcion, "{$campo}, nivel {$nivel}: sin descripción.");
                $this->assertStringContainsString($texto, $descripcion->textContent);
            }

            $linea = $xpath->query("//*[@data-descripciones='{$campo}']")->item(0);
            $this->assertStringContainsString('Elige el nivel que describe el territorio', $linea->textContent);
            $this->assertStringContainsString(
                'Fuente: ' . $criterio['fuente'],
                $xpath->query("//*[@data-fuente='{$campo}']")->item(0)?->textContent ?? ''
            );
        }

        return $xpath;
    }
}
```

`$this->zona->equipo()` es una suposición: mira cómo asignan equipo a una zona los tests existentes (`AutorizacionZonaTest::crearZona`) y usa eso. Si los demás tests del proyecto usan `#[DataProvider]` en vez de `@dataProvider`, sigue lo que haya.

- [ ] **Step 2:** `php artisan test --filter=DescripcionesDeNivelTest` → el de «sin texto» y el de Paisaje pasan (los datos ya están); los otros fallan por no haber `aria-describedby`.

- [ ] **Step 3: Componente.** En `criterio-pildoras.blade.php`:

Al docblock del componente, antes de `--}}`, añadir:

```blade

    'descripciones' y 'fuente' en $criterio son opcionales y aditivos, igual
    que $activoExpr: hoy solo los traen FIT y FET. Las frases van todas en el
    HTML, apiladas en la misma celda de una rejilla y con `invisible` en vez
    de ocultas con x-show: así el hueco mide siempre lo que la más larga, y
    pasar el ratón por los botones no hace saltar los criterios de abajo.
```

Dentro del bloque `@php`, tras `$niveles`/`ksort`:

```php
    $descripciones = $criterio['descripciones'] ?? null;
    $fuente        = $criterio['fuente'] ?? null;

    // Qué frase se lee: la del botón señalado mientras dure, y si no la del
    // marcado.
    $visible = "(mirado ?? valores['{$campo}'])";
```

Sustituir el `<div>` exterior y el nombre por:

```blade
<div class="border-b border-gray-200 py-4" @if($descripciones) x-data="{ mirado: null }" @endif>
    <p class="text-base font-semibold text-gray-900 {{ $fuente ? 'mb-0.5' : 'mb-2' }} leading-snug">{{ $criterio['nombre'] }}</p>

    @if($fuente)
        <p class="text-xs text-gray-500 mb-2" data-fuente="{{ $campo }}">Fuente: {{ $fuente }}</p>
    @endif
```

En el `<label>`, tras el `:class`:

```blade
                   @if($descripciones)
                       x-on:mouseenter="mirado = {{ $valor }}"
                       x-on:mouseleave="mirado = null"
                       x-on:focusin="mirado = {{ $valor }}"
                       x-on:focusout="mirado = null"
                   @endif
```

(el `>` de cierre del `<label>` pasa a después del `@endif`). En el `<input>`, junto a `@disabled`:

```blade
                       @if($descripciones) aria-describedby="nivel-{{ $campo }}-{{ $valor }}" @endif
```

Tras cerrar el `<div class="flex flex-wrap gap-2">` y antes de `@error`:

```blade
    @if($descripciones)
        <div class="grid mt-2 text-sm leading-relaxed" data-descripciones="{{ $campo }}">
            <p class="[grid-area:1/1] text-gray-500"
               :class="{ 'invisible': {{ $visible }} !== null }">Elige el nivel que describe el territorio</p>

            @foreach($niveles as $valor => $etiqueta)
                <p id="nivel-{{ $campo }}-{{ $valor }}"
                   class="[grid-area:1/1] text-gray-700 invisible"
                   :class="{ 'invisible': {{ $visible }} !== {{ $valor }} }">
                    <span class="font-semibold">{{ $etiqueta }}.</span> {{ $descripciones[$valor] }}
                </p>
            @endforeach
        </div>
    @endif
```

`{{ $visible }}` escapa las comillas simples a `&#039;`, que el navegador deshace al leer el atributo; es correcto dentro de un atributo.

- [ ] **Step 4:** el filtro en verde, luego `php artisan test` entero y `npm run build`.
- [ ] **Step 5:** commit `feat: FIT y FET explican qué significa cada nivel` (incluye `Fit.php` y `Fet.php`).

---

### Task 2: Aviso de cambios sin guardar

**Files:**
- Create: `resources/js/aviso_cambios.js`, `resources/views/components/aviso-cambios.blade.php`
- Modify: `resources/js/app.js`; los doce formularios; `criterio-escala.blade.php` y `criterio-pildoras.blade.php` («Borrar respuesta»); `evaluacion_potencialidad/form.blade.php` («Todos»/«Ninguno»)
- Test: `tests/Feature/AvisoCambiosTest.php`

- [ ] **Step 1: Test que falla**

```php
<?php

namespace Tests\Feature;

use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\Role;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use App\Models\Zona;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Un test de servidor no puede cerrar una pestaña. Lo que sí puede afirmar es
 * que el aviso está DENTRO del formulario que guarda -es a él a quien escucha,
 * con closest('form')-, y que quien cambia un valor sin emitir `input` ni
 * `change` lo dice.
 */
class AvisoCambiosTest extends TestCase
{
    use RefreshDatabase;

    private User $jefe;
    private Zona $zona;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SystemSeeder::class);

        $this->jefe = User::factory()->create([
            'role_id' => Role::where('nombre', 'jefe_zona')->value('id'),
        ]);

        $this->zona = Zona::create([
            'lugar_id'     => DB::table('lugares')->value('id'),
            'jefe_user_id' => $this->jefe->id,
            'nombre'       => 'Zona de prueba',
        ]);
    }

    /** @return array<string, string> página => action del formulario que guarda */
    private function formularios(): array
    {
        $z = $this->zona->id;

        $actor = Involucrado::create(['zona_id' => $z, 'nombre' => 'Actor', 'orden' => 1]);
        $sitio = SitioFrecuentacion::create(['zona_id' => $z, 'nombre' => 'Sitio', 'orden' => 1, 'det' => 3]);
        $recurso = Inventario::create([
            'zona_id'             => $z,
            'categoria_id'        => DB::table('categorias_recurso')->whereNotNull('parent_id')->value('id'),
            'creado_por_user_id'  => $this->jefe->id,
            'nombre_recurso'      => 'Cascada',
            'estado_conservacion' => 'Bueno',
        ]);

        $formularios = [];

        foreach (['fit', 'fet', 'potencialidad', 'paisaje', 'percepcion', 'valoracion_territorial', 'irritacion', 'concentracion'] as $clave) {
            $formularios[route("operativo.evaluacion_{$clave}.edit", $z)] = route("operativo.evaluacion_{$clave}.update", $z);
        }

        return $formularios + [
            route('operativo.involucrados.create', $z)              => route('operativo.involucrados.store', $z),
            route('operativo.involucrados.edit', [$z, $actor->id])  => route('operativo.involucrados.update', [$z, $actor->id]),
            route('operativo.frecuentacion.create', $z)             => route('operativo.frecuentacion.store', $z),
            route('operativo.frecuentacion.edit', [$z, $sitio->id]) => route('operativo.frecuentacion.update', [$z, $sitio->id]),
            route('operativo.inventarios.create', $z)               => route('operativo.inventarios.store', $z),
            route('operativo.inventarios.edit', [$z, $recurso->id]) => route('operativo.inventarios.update', [$z, $recurso->id]),
        ];
    }

    public function test_cada_formulario_que_guarda_lleva_el_aviso_dentro(): void
    {
        foreach ($this->formularios() as $pagina => $accion) {
            $avisos = $this->avisos($this->actingAs($this->jefe)->get($pagina)->assertOk()->getContent());

            $this->assertCount(1, $avisos, "{$pagina}: tiene que haber un aviso, y solo uno.");
            $this->assertSame($accion, $avisos[0]['accion'], "{$pagina}: el aviso está en otro formulario.");
            $this->assertSame('avisoCambios(false)', $avisos[0]['alpine'], "{$pagina}: recién abierto no hay nada que perder.");
        }
    }

    public function test_tras_un_error_de_validacion_ya_hay_algo_que_perder(): void
    {
        $crear = route('operativo.frecuentacion.create', $this->zona->id);

        $html = $this->actingAs($this->jefe)
            ->from($crear)
            ->followingRedirects()
            ->post(route('operativo.frecuentacion.store', $this->zona->id), ['nombre' => '', 'det' => '4'])
            ->assertOk()
            ->getContent();

        $this->assertSame('avisoCambios(true)', $this->avisos($html)[0]['alpine']);
    }

    /**
     * Asignar a valores[...] o llamar a selectAll() desde un clic no emite
     * `input` ni `change`: sin el evento propio, borrar una respuesta y salir
     * la perdería en silencio.
     */
    public function test_los_clics_que_cambian_datos_avisan(): void
    {
        $vistas = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );

        $clics = 0;

        foreach ($vistas as $fichero) {
            preg_match_all('/@click="([^"]*(?:valores\[[^"]*\]\s*=[^=]|selectAll\()[^"]*)"/', file_get_contents($fichero->getPathname()), $m);

            foreach ($m[1] as $expresion) {
                $clics++;
                $this->assertStringContainsString("\$dispatch('formulario-cambiado')", $expresion, $fichero->getFilename());
            }
        }

        // Dos «Borrar respuesta» más «Todos» y «Ninguno».
        $this->assertSame(4, $clics, 'El patrón ya no encuentra los clics que tenía que vigilar.');
    }

    public function test_el_comportamiento_esta_registrado_antes_de_arrancar_alpine(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $registro = strpos($js, "Alpine.data('avisoCambios'");
        $this->assertNotFalse($registro);
        $this->assertLessThan(strpos($js, 'Alpine.start()'), $registro);
    }

    /** @return list<array{accion: string, alpine: string}> */
    private function avisos(string $html): array
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $avisos = [];

        foreach ((new \DOMXPath($dom))->query('//form//*[@data-aviso-cambios]') as $nodo) {
            $form = $nodo;
            while ($form->nodeName !== 'form') {
                $form = $form->parentNode;
            }
            $avisos[] = ['accion' => $form->getAttribute('action'), 'alpine' => $nodo->getAttribute('x-data')];
        }

        return $avisos;
    }
}
```

- [ ] **Step 2:** correr el filtro; fallan los cuatro.

- [ ] **Step 3: `resources/js/aviso_cambios.js`**

```js
/**
 * Avisa antes de salir de un formulario con cambios sin guardar.
 *
 * Escucha al <form> entero y no campo a campo: los eventos suben, así que un
 * campo nuevo queda cubierto sin acordarse de él. Lo que cambia el estado de
 * Alpine a mano -«Borrar respuesta», «Todos», «Ninguno»- no emite ninguno de
 * los dos eventos nativos y despacha `formulario-cambiado`.
 *
 * El texto del aviso lo pone el navegador: desde hace años ninguno deja
 * escribir uno propio.
 */
export default (sucio = false) => ({
    sucio,

    init() {
        const form = this.$root.closest('form');
        const marcar = () => { this.sucio = true; };

        ['input', 'change', 'formulario-cambiado'].forEach(
            evento => form.addEventListener(evento, marcar)
        );

        // «Validar» pide confirmación y se puede cancelar. Con onclick no
        // llega a haber submit; con onsubmit sí, pero ya anulado.
        form.addEventListener('submit', (e) => {
            if (! e.defaultPrevented) this.sucio = false;
        });

        window.addEventListener('beforeunload', (e) => {
            if (! this.sucio) return;

            e.preventDefault();
            e.returnValue = '';
        });
    },
});
```

`resources/js/app.js`:

```js
import './bootstrap';

import Alpine from 'alpinejs';
import avisoCambios from './aviso_cambios.js';

window.Alpine = Alpine;

Alpine.data('avisoCambios', avisoCambios);

Alpine.start();

import './inventario_categoria.js';
```

`resources/views/components/aviso-cambios.blade.php`:

```blade
{{--
    Va dentro del <form> que protege, justo tras @csrf. No pinta nada: el
    comportamiento está en resources/js/aviso_cambios.js.

    Con errores de validación nace sucio: lo que se ve en pantalla viene de
    old() y no está guardado en ninguna parte.
--}}
<div hidden data-aviso-cambios x-data="avisoCambios({{ $errors->any() ? 'true' : 'false' }})"></div>
```

- [ ] **Step 4: Colocarlo.** Una línea `<x-aviso-cambios />` tras el `@csrf` (y el `@method`, si lo hay) del formulario **que guarda**, en: los ocho `evaluacion_*/form.blade.php` (en Potencialidad, el de `id="pt-form"`, **no** el de «reconfigurar» de la cabecera), `involucrados/form.blade.php`, `frecuentacion/form.blade.php`, `inventarios/create.blade.php`, `inventarios/edit.blade.php`.

En los dos `criterio-*.blade.php`: `@click="valores['{{ $campo }}'] = null; $dispatch('formulario-cambiado')"`. En Potencialidad: `@click="selectAll(true); $dispatch('formulario-cambiado')"` y lo mismo con `false`.

- [ ] **Step 5:** filtro en verde, suite entera, `npm run build`. Commit `feat: aviso al salir de un formulario con cambios sin guardar`.

---

### Task 3: Ayuda «?» en los términos difíciles

**Files:**
- Create: `app/Matrices/Glosario.php`, `resources/js/ayuda.js`, `resources/views/components/ayuda.blade.php`
- Modify: `resources/js/app.js` y las vistas de la tabla del paso 4
- Test: `tests/Feature/AyudaTest.php`

- [ ] **Step 1: Test que falla**

```php
<?php

namespace Tests\Feature;

use App\Matrices\Glosario;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class AyudaTest extends TestCase
{
    /** Vista => términos que explica, con repeticiones. */
    private const COLOCACION = [
        'frecuentacion/form'                       => ['DET'],
        'frecuentacion/index'                      => ['ST', 'DET'],
        'frecuentacion/resultados'                 => ['ST', 'DET', 'ÍETP', 'ÍEFT'],
        'evaluacion_concentracion/ponderacion'     => ['Sia', 'Pi', 'ICT'],
        'involucrados/resultados'                  => ['normalizado', 'tipo de Mitchell'],
        'evaluacion_potencialidad/ponderacion'     => ['FN', 'FX', 'FN', 'FX'],
        'evaluacion_valoracion_territorial/form'   => ['CT', 'UC'],
        'evaluacion_valoracion_territorial/ponderacion' => ['CT', 'UC'],
    ];

    public function test_cada_termino_esta_donde_aparece_y_ninguno_sobra(): void
    {
        $usados = [];

        foreach (self::COLOCACION as $vista => $esperados) {
            preg_match_all(
                '/<x-ayuda termino="([^"]+)"/',
                file_get_contents(resource_path("views/operativo/{$vista}.blade.php")),
                $m
            );

            $this->assertSame($esperados, $m[1], $vista);
            $usados = array_merge($usados, $m[1]);
        }

        $this->assertEqualsCanonicalizing(
            array_keys(Glosario::TERMINOS),
            array_values(array_unique($usados)),
            'Un término del glosario que no se enseña en ninguna pantalla es texto muerto.'
        );
    }

    public function test_el_boton_no_envia_el_formulario_y_remite_a_su_explicacion(): void
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . Blade::render('<x-ayuda termino="DET" /><x-ayuda termino="DET" />'));
        $xpath = new \DOMXPath($dom);
        $botones = $xpath->query('//button');
        $this->assertSame(2, $botones->length);

        $ids = [];

        foreach ($botones as $boton) {
            // Sin type, un <button> dentro de un <form> lo envía.
            $this->assertSame('button', $boton->getAttribute('type'));
            $this->assertSame('Qué es DET', $boton->getAttribute('aria-label'));

            $ids[] = $id = $boton->getAttribute('aria-describedby');
            $this->assertSame(Glosario::explica('DET'), trim($xpath->query("//*[@id='{$id}']")->item(0)->textContent));
        }

        $this->assertNotSame($ids[0], $ids[1], 'Dos ayudas del mismo término no pueden compartir id.');
    }

    /** «Dos líneas»: más largo y nadie lo lee. */
    public function test_las_explicaciones_son_cortas(): void
    {
        foreach (Glosario::TERMINOS as $termino => $texto) {
            $this->assertLessThanOrEqual(150, mb_strlen($texto), $termino);
        }
    }

    public function test_un_termino_que_no_existe_revienta(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Glosario::explica('XYZ');
    }

    public function test_el_comportamiento_esta_registrado_antes_de_arrancar_alpine(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $registro = strpos($js, "Alpine.data('ayuda'");
        $this->assertNotFalse($registro);
        $this->assertLessThan(strpos($js, 'Alpine.start()'), $registro);
    }
}
```

- [ ] **Step 2:** correr el filtro; fallan todos.

- [ ] **Step 3: Código**

`app/Matrices/Glosario.php`:

```php
<?php

namespace App\Matrices;

use InvalidArgumentException;

/**
 * Las siglas y términos de los instrumentos, en dos líneas cada uno.
 *
 * El único sitio donde se redactan: <x-ayuda> los pinta y ninguna vista los
 * repite. Las fórmulas son las de Frecuentacion, ConcentracionCalculo e
 * Involucrados; si una cambia allí, cambia aquí.
 *
 * OJO CON «ST»: aquí es la Superficie Territorial de Frecuentación. En
 * Potencialidad la misma sigla nombra la Superestructura del Turismo, así
 * que esta ayuda no se pone allí.
 */
final class Glosario
{
    /** @var array<string, string> */
    public const TERMINOS = [
        'DET'  => 'Densidad Espacial Turística: el dato de frecuentación que se registra para cada sitio.',
        'ST'   => 'Superficie Territorial: un solo valor para toda la zona. Sin él no se puede calcular el índice de ningún sitio.',
        'ÍETP' => 'Índice de frecuentación de un sitio: su DET dividida entre la Superficie Territorial (ST).',
        'ÍEFT' => 'Índice Espacial de Frecuentación Turística: la suma de los ÍETP de todos los sitios del territorio.',
        'Sia'  => 'Cuántos establecimientos tiene el sector.',
        'Pi'   => '100 entre la raíz cuadrada de Sia. Baja cuando el sector tiene más establecimientos.',
        'ICT'  => 'Índice de Concentración Turística: qué parte del total de establecimientos tiene el sector.',
        'normalizado'      => 'El grado del actor comparado con los demás: 1 es la media del conjunto. Cambia si se añade o se quita un actor.',
        'tipo de Mitchell' => 'Clasifica al actor según tenga o no poder, legitimidad y urgencia. Modelo de Mitchell, Agle y Wood (1997).',
        'FN'   => 'Factores endógenos: lo que el lugar ofrece. Va de 0 a 2; desde 1 se considera alto.',
        'FX'   => 'Factores exógenos: lo que viene de fuera. Va de 0 a 2; desde 1 se considera alto.',
        'CT'   => 'Contenido Territorial: servicios básicos, problemas sociales, cultura y espacios naturales. Va de 0 a 2.',
        'UC'   => 'Ubicación y Conectividad: vías, transporte e infraestructura para llegar. Va de 0 a 2.',
    ];

    public static function explica(string $termino): string
    {
        return self::TERMINOS[$termino]
            ?? throw new InvalidArgumentException("«{$termino}» no está en el glosario.");
    }
}
```

`resources/js/ayuda.js`:

```js
/**
 * El globo de <x-ayuda>.
 *
 * Va en position: fixed y con las coordenadas a mano porque casi todos sus
 * sitios son cabeceras de tabla dentro de un overflow-x-auto, que recortaría
 * uno absoluto. Al ser fijo no acompaña a la página: se cierra al desplazar.
 *
 * Abrir es siempre abrir, no conmutar: pulsar el botón con el ratón primero
 * lo enfoca y luego hace clic, y un conmutador se cerraría en el mismo gesto.
 */
const ANCHO  = 288;
const MARGEN = 8;

export default () => ({
    abierta: false,
    estilo: '',

    abrir() {
        const boton = this.$refs.boton.getBoundingClientRect();
        const ancho = Math.min(ANCHO, window.innerWidth - MARGEN * 2);
        const izquierda = Math.min(
            Math.max(boton.left + boton.width / 2 - ancho / 2, MARGEN),
            window.innerWidth - ancho - MARGEN
        );
        // En la mitad de abajo de la pantalla se abre hacia arriba.
        const vertical = boton.top > window.innerHeight / 2
            ? `bottom:${window.innerHeight - boton.top + MARGEN}px`
            : `top:${boton.bottom + MARGEN}px`;

        this.estilo = `width:${ancho}px;left:${izquierda}px;${vertical}`;
        this.abierta = true;
    },

    cerrar() {
        this.abierta = false;
    },
});
```

En `app.js`: `import ayuda from './ayuda.js';` y `Alpine.data('ayuda', ayuda);` junto a los otros.

`resources/views/components/ayuda.blade.php`:

```blade
@props(['termino'])

{{--
    Un «?» que explica una sigla al pulsarlo o enfocarlo. El texto sale de
    App\Matrices\Glosario; un término que no esté allí revienta al pintar.

    Todo son <span> porque vive dentro de <th>, <h3> y <p>. Y el globo
    deshace a mano lo que hereda de una cabecera: mayúsculas, negrita,
    centrado. No lo metas dentro de un <label>: ponlo al lado.
--}}

@php $id = 'ayuda-' . \Illuminate\Support\Str::random(8); @endphp

<span x-data="ayuda" class="inline-block align-middle"
      x-on:keydown.escape="cerrar()"
      x-on:click.outside="cerrar()"
      x-on:scroll.window.capture="cerrar()"
      x-on:resize.window="cerrar()">
    <button type="button" x-ref="boton"
            aria-label="Qué es {{ $termino }}" aria-describedby="{{ $id }}"
            x-on:click="abrir()" x-on:focus="abrir()" x-on:blur="cerrar()"
            class="inline-flex items-center justify-center w-5 h-5 rounded-full border border-gray-400 bg-white text-xs font-bold normal-case text-gray-600 hover:border-indigo-500 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">?</button>
    <span id="{{ $id }}" role="tooltip" x-show="abierta" x-bind:style="estilo" style="display:none"
          class="fixed z-50 rounded-lg bg-gray-900 px-3 py-2 text-left text-sm font-normal normal-case leading-snug tracking-normal text-white shadow-lg">{{ \App\Matrices\Glosario::explica($termino) }}</span>
</span>
```

**Atención:** `x-show` y `x-bind:style` escriben los dos en `style`. Comprueba en el navegador que el globo aparece colocado y que se vuelve a ocultar; si se pisan, usa un `<span>` exterior con `x-show` y el `x-bind:style` en el interior.

- [ ] **Step 4: Colocación**

| Vista | Dónde |
|---|---|
| `frecuentacion/form` | junto al `<label for="det">`, **fuera** de él: envolver ambos en `<div class="flex items-center gap-2 mb-1">` y quitar el `mb-1` del label |
| `frecuentacion/index` | tras «Superficie Territorial (ST)» en el `<h3>`; en el `<th>` DET |
| `frecuentacion/resultados` | tras «Superficie Territorial (ST): {{ … }}»; `<th>` DET; `<th>` ÍETP; tras el texto «ÍEFT — …» |
| `evaluacion_concentracion/ponderacion` | `<th>` Sia, Pi, ICT |
| `involucrados/resultados` | primer `<th>` «(norm.)» solamente (`@if($loop->first)`); `<th>` Tipo de Mitchell |
| `evaluacion_potencialidad/ponderacion` | tarjetas «(FN)» y «(FX)»; títulos `<h4>` «Análisis de Factores …» |
| `evaluacion_valoracion_territorial/form` | `<h3>` de CT y de UC |
| `evaluacion_valoracion_territorial/ponderacion` | tarjetas «(CT)» y «(UC)» |

Forma: `<th …>DET <x-ayuda termino="DET" /></th>`. **No** poner nada en «Superestructura del Turismo (ST)» de Potencialidad.

- [ ] **Step 5:** filtro en verde, suite entera, `npm run build`. Commit `feat: ayuda «?» en las siglas de los instrumentos`.

---

### Task 4: Cierre

- [ ] Comprobar en el navegador (375 y 1280): la línea de FIT al marcar, señalar y borrar; el aviso al salir con cambios y su silencio al guardar; un «?» dentro de tabla, con ratón y con teclado.
- [ ] Revisión de la rama entera.
- [ ] `docs/ESTADO-PROYECTO.md`, `.superpowers/sdd/progress.md`, `.superpowers/sdd/ayuda-al-llenar-report.md`.
- [ ] Preguntar antes de fusionar.
