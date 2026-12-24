# Pulido visual — plan de implementación (bloque 4 de las propuestas)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** tablas que avisan de que siguen a la derecha, tarjetas de zona sin foto que no malgastan sitio, y confirmaciones con el diseño de la aplicación.

**Architecture:** tres componentes Blade (`tabla-desplazable`, `cabecera-zona`, `confirmar`), dos piezas de Alpine (`tabla_desplazable.js`, `confirmar.js`) y un método en `Zona`. Las confirmaciones se declaran con `data-confirmar*` en el formulario o en su botón; un único `<dialog>` en el layout las intercepta todas.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4, Alpine 3.15, PHPUnit.

Spec: `docs/superpowers/specs/2026-12-16-propuestas-auditoria-design.md`, bloque 4.

## Decisiones que afinan la spec

1. **Iniciales.** La spec pide ignorar los artículos y a la vez que «Zona El
   Cajas - Sector Test» dé «EC». Se cumplen las dos cosas mirando la mayúscula:
   «El» es parte del nombre propio, «de las» en minúscula no.
2. **Respaldo nativo.** La spec deja un `confirm()` en el `onsubmit` de cada
   formulario. Con el diálogo propio cargado, los dos preguntarían. El respaldo
   va una sola vez, en un `<script>` en línea dentro de `<x-confirmar>`, que
   actúa mientras el bundle no haya tomado el relevo. Mismo efecto, y ningún
   manejador en línea donde interpolar un nombre de usuario.
3. **Tablas de listado.** Cinco listados (zonas, lugares, sitios, actores,
   inventario) recortan sus columnas en el móvil con `overflow-hidden` o
   desbordan la página. Usan el mismo componente.

## Reglas

- Comentarios en español, solo donde el porqué no se vea en el código.
- Grises `gray-*`, nunca `slate-*`. Clases de Tailwind completas y literales.
- `package-lock.json` no entra en ningún commit.
- `npm run build` antes de probar: los tests leen el manifest.

---

### Task 1: Tablas que avisan de que siguen

**Files:**
- Create: `resources/views/components/tabla-desplazable.blade.php`, `resources/js/tabla_desplazable.js`
- Modify: `resources/js/app.js`, y las vistas del paso 4
- Test: `tests/Feature/TablaDesplazableTest.php`

- [ ] **Step 1: test que falla**

```php
<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TablaDesplazableTest extends TestCase
{
    public function test_los_atributos_van_a_la_caja_de_fuera(): void
    {
        $html = (string) $this->blade('<x-tabla-desplazable class="mb-8" id="t"><table></table></x-tabla-desplazable>');

        $this->assertMatchesRegularExpression('/^\s*<div[^>]*class="relative mb-8"[^>]*id="t"/', $html);
        $this->assertStringContainsString('x-data="tablaDesplazable"', $html);
        $this->assertStringContainsString('overflow-x-auto', $html);
    }

    /** La sombra tapa la última columna: no puede comerse sus clics. */
    public function test_la_sombra_nace_oculta_y_no_recibe_clics(): void
    {
        $html = (string) $this->blade('<x-tabla-desplazable><table></table></x-tabla-desplazable>');

        $this->assertMatchesRegularExpression(
            '/<div x-show="quedaPorVer"[^>]*style="display: none"[^>]*aria-hidden="true"[^>]*pointer-events-none/s',
            $html
        );
    }

    /**
     * Una tabla suelta recorta sus columnas en el móvil o ensancha la página
     * entera, y ningún otro test lo ve. La portada pública tiene su propio CSS
     * y la ficha es un PDF.
     */
    public function test_toda_tabla_de_la_aplicacion_va_dentro(): void
    {
        $revisadas = 0;

        foreach (['admin', 'operativo'] as $carpeta) {
            foreach (File::allFiles(resource_path("views/{$carpeta}")) as $vista) {
                if ($vista->getFilename() === 'ficha-pdf.blade.php') {
                    continue;
                }

                $fuente = $vista->getContents();
                $tablas = substr_count($fuente, '<table');
                $dentro = preg_match_all('/<x-tabla-desplazable[^>]*>\s*<table/', $fuente);

                $this->assertSame($tablas, $dentro, $vista->getRelativePathname());
                $this->assertStringNotContainsString('overflow-x-auto', $fuente, $vista->getRelativePathname());
                $revisadas += $tablas;
            }
        }

        $this->assertGreaterThan(20, $revisadas);
    }
}
```

- [ ] **Step 2:** `php artisan test --filter=TablaDesplazableTest` → FAIL (componente inexistente).

- [ ] **Step 3: componente y JS**

`resources/views/components/tabla-desplazable.blade.php`:

```blade
{{--
    Una tabla más ancha que la pantalla se desplaza dentro de su caja, y una
    sombra en el borde derecho dice que queda contenido por ver.

    La sombra va fuera de la caja que se desplaza: dentro se iría con la tabla.
    El margen y el borde se ponen en este componente, no en la <table>.
--}}
<div {{ $attributes->merge(['class' => 'relative']) }} x-data="tablaDesplazable">
    <div x-ref="caja" class="overflow-x-auto">
        {{ $slot }}
    </div>

    <div x-show="quedaPorVer" style="display: none" aria-hidden="true" data-sombra
         class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-gray-900/20 to-transparent print:hidden"></div>
</div>
```

`resources/js/tabla_desplazable.js`:

```js
/**
 * Dice si a una tabla le queda contenido por ver a la derecha.
 *
 * Observa la caja y la tabla, no la ventana: la vista «Lista» nace oculta, con
 * ancho cero, y solo cambia de tamaño al conmutar.
 */
export default () => ({
    quedaPorVer: false,

    init() {
        const caja = this.$refs.caja;
        // Más de 1 y no de 0: con zoom, scrollLeft trae decimales.
        const medir = () => {
            this.quedaPorVer = caja.scrollWidth - caja.clientWidth - caja.scrollLeft > 1;
        };

        caja.addEventListener('scroll', medir, { passive: true });

        const observador = new ResizeObserver(medir);
        [caja, ...caja.children].forEach(el => observador.observe(el));
    },
});
```

En `app.js`: `import tablaDesplazable from './tabla_desplazable.js';` y `Alpine.data('tablaDesplazable', tablaDesplazable);`.

- [ ] **Step 4: aplicarlo**

Sustituir `<div class="overflow-x-auto …">` por `<x-tabla-desplazable class="…">`
(el resto de clases, sin `overflow-x-auto`; sin `class` si no queda ninguna) y
su `</div>` de cierre por `</x-tabla-desplazable>`, en:
`admin/users/index` y las `ponderacion`/`resultados`/`resultado` de
concentración (2), FET (2), FIT (2), irritación, paisaje, percepción (2),
potencialidad (3), valoración territorial, frecuentación, involucrados y VTT (2).

- VTT lleva `rounded-lg`: añadir `overflow-hidden` para que la sombra respete la esquina.
- Valoración territorial: el `mb-4` pasa de la `<table>` al componente.
- Paisaje, «Detalle por criterio»: envolver la tabla de cada categoría; su `mb-3` pasa al componente.
- `admin/dashboard` y `operativo/dashboard`: el `<x-tarjeta>` cambia `overflow-x-auto` por `overflow-hidden`, y dentro va `<x-tabla-desplazable>` alrededor de la tabla.
- `admin/zonas/index`, `admin/lugares/index`, `frecuentacion/index`, `inventarios/index`, `involucrados/index`: envolver la `<table>` con `<x-tabla-desplazable>` dentro de su tarjeta; el `overflow-hidden` de la tarjeta se queda. La paginación queda fuera del componente.

- [ ] **Step 5:** `npm run build && php artisan test --filter="TablaDesplazable|Ayuda|Dashboard|AdminPanel|AdminZonas"` → PASS.
- [ ] **Step 6:** commit `feat: las tablas anchas avisan de que siguen a la derecha`.

---

### Task 2: Tarjetas de zona sin foto

**Files:**
- Modify: `app/Models/Zona.php`, `resources/views/operativo/dashboard.blade.php`, `resources/views/admin/zonas/index.blade.php`
- Create: `resources/views/components/cabecera-zona.blade.php`
- Test: `tests/Unit/InicialesZonaTest.php`, `tests/Feature/CabeceraZonaTest.php`

- [ ] **Step 1: tests que fallan**

`tests/Unit/InicialesZonaTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Models\Zona;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InicialesZonaTest extends TestCase
{
    #[DataProvider('nombres')]
    public function test_salen_de_la_parte_distintiva_del_nombre(string $nombre, string $iniciales): void
    {
        $this->assertSame($iniciales, (new Zona(['nombre' => $nombre]))->iniciales());
    }

    public static function nombres(): array
    {
        return [
            'el ejemplo de la spec'          => ['Zona El Cajas - Sector Test', 'EC'],
            'artículo y preposición fuera'   => ['Parque de las Flores', 'PF'],
            'contracción'                    => ['Ruta del Sol', 'RS'],
            'todo en mayúsculas'             => ['ZONA EL CAJAS', 'EC'],
            'una sola palabra'               => ['Girón', 'GI'],
            'una palabra tras «Sector»'      => ['Sector Norte', 'NO'],
            // substr() cortaba la letra por la mitad y daba UTF-8 inválido.
            'primera letra con tilde'        => ['Área Ñandú', 'ÁÑ'],
            'la letra es el nombre'          => ['Zona A', 'A'],
            'el número es el nombre'         => ['Zona 3', '3'],
            'nada distintivo'                => ['Zona', 'ZO'],
            'solo signos'                    => ['---', ''],
        ];
    }
}
```

`tests/Feature/CabeceraZonaTest.php`:

```php
<?php

namespace Tests\Feature;

use App\Models\Zona;
use Tests\TestCase;

class CabeceraZonaTest extends TestCase
{
    public function test_sin_foto_es_una_franja_baja_con_las_iniciales(): void
    {
        $html = (string) $this->blade('<x-cabecera-zona :zona="$zona" />', [
            'zona' => new Zona(['nombre' => 'Zona El Cajas']),
        ]);

        $this->assertMatchesRegularExpression('/h-14.*aria-hidden="true"[^>]*>\s*EC\s*</s', $html);
        $this->assertStringNotContainsString('h-40', $html);
    }

    public function test_con_foto_la_ensena_y_no_pone_iniciales(): void
    {
        $html = (string) $this->blade('<x-cabecera-zona :zona="$zona" />', [
            'zona' => new Zona(['nombre' => 'Zona El Cajas', 'imagen_path' => 'zonas/x.jpg']),
        ]);

        $this->assertStringContainsString('h-40', $html);
        $this->assertStringContainsString('zonas/x.jpg', $html);
        $this->assertStringNotContainsString('EC', $html);
    }

    /** Las dos pantallas usan la misma cabecera y ninguna recorta bytes. */
    public function test_las_dos_pantallas_la_usan(): void
    {
        foreach (['operativo/dashboard', 'admin/zonas/index'] as $vista) {
            $fuente = file_get_contents(resource_path("views/{$vista}.blade.php"));

            $this->assertSame(1, substr_count($fuente, '<x-cabecera-zona'), $vista);
            $this->assertStringNotContainsString('substr($zona->nombre', $fuente, $vista);
        }
    }
}
```

- [ ] **Step 2:** correrlos → FAIL.

- [ ] **Step 3: código**

En `Zona`:

```php
    /**
     * Las dos letras que identifican a la zona cuando no tiene foto.
     *
     * La mayúscula decide qué es nombre: «El Cajas» da EC y «Parque de las
     * Flores», PF. Las palabras de una letra también, para que «Zona A» no se
     * quede sin su A.
     */
    public function iniciales(): string
    {
        $palabras = preg_split('/[^\p{L}\p{N}]+/u', (string) $this->nombre, -1, PREG_SPLIT_NO_EMPTY);

        $distintivas = array_values(array_filter($palabras, fn (string $palabra) =>
            ! in_array(mb_strtolower($palabra), ['zona', 'sector', 'de', 'del', 'al', 'en', 'con', 'por', 'para'], true)
            && ! in_array($palabra, ['el', 'la', 'los', 'las', 'a', 'y', 'e'], true)
        ));

        return mb_strtoupper(count($distintivas) > 1
            ? mb_substr($distintivas[0], 0, 1) . mb_substr($distintivas[1], 0, 1)
            : mb_substr($distintivas[0] ?? $palabras[0] ?? '', 0, 2));
    }
```

`resources/views/components/cabecera-zona.blade.php`:

```blade
@props(['zona'])

{{-- La parte de arriba de la tarjeta de una zona. Sin foto, una franja baja:
     un bloque del alto de la foto ocupaba media tarjeta para no decir nada.
     Las iniciales repiten el nombre que va debajo, así que no se leen en voz
     alta. --}}
@if($zona->imagen_path)
    <div class="h-40 overflow-hidden rounded-t-xl">
        <x-foto :ruta="$zona->imagen_path" :alt="$zona->nombre" class="w-full h-full object-cover" />
    </div>
@else
    <div class="h-14 px-6 flex items-center bg-gradient-to-r from-blue-100 to-indigo-200 rounded-t-xl">
        <span class="text-xl font-bold text-indigo-700 select-none" aria-hidden="true">{{ $zona->iniciales() }}</span>
    </div>
@endif
```

En las dos vistas, el bloque `@if($zona->imagen_path) … @endif` de la tarjeta
pasa a `<x-cabecera-zona :zona="$zona" />`. En la lista del admin, el círculo
usa `{{ $zona->iniciales() }}` y gana `flex-shrink-0`, igual que la foto.

- [ ] **Step 4:** `npm run build && php artisan test --filter="InicialesZona|CabeceraZona|AdminZonas|Dashboard|OrdenMisZonas"` → PASS.
- [ ] **Step 5:** commit `feat: las zonas sin foto llevan una franja con sus iniciales`.

---

### Task 3: Confirmaciones con el diseño de la aplicación

**Files:**
- Create: `resources/views/components/confirmar.blade.php`, `resources/js/confirmar.js`
- Modify: `resources/js/app.js`, `resources/js/aviso_cambios.js` (comentario), `resources/views/layouts/app.blade.php`, las vistas del paso 4, `tests/Feature/AdminUsuariosTest.php`, `tests/Feature/AdminZonasTest.php`
- Test: `tests/Feature/ConfirmarTest.php`

- [ ] **Step 1: test que falla**

```php
<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Las confirmaciones se declaran con data-confirmar* y las pinta un solo
 * diálogo, el del layout.
 */
class ConfirmarTest extends TestCase
{
    public function test_el_dialogo_esta_en_el_layout_una_vez(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertSame(1, substr_count($layout, '<x-confirmar'));
    }

    /** El foco nace en «Cancelar»: un Intro de más no borra nada. */
    public function test_se_anuncia_como_alerta_y_el_foco_nace_en_cancelar(): void
    {
        $html = (string) $this->blade('<x-confirmar />');

        $this->assertMatchesRegularExpression('/<dialog[^>]*role="alertdialog"[^>]*aria-labelledby="confirmar-titulo"[^>]*aria-describedby="confirmar-frase"/s', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*autofocus[^>]*>\s*Cancelar/s', $html);
        $this->assertSame(3, preg_match_all('/<button[^>]*type="button"/s', $html));
    }

    /** Si el bundle no carga, sigue preguntando el navegador. */
    public function test_el_respaldo_nativo_va_en_linea(): void
    {
        $html = (string) $this->blade('<x-confirmar />');

        $this->assertMatchesRegularExpression('/<script>.*window\.confirmacionPropia.*confirm\(.*<\/script>/s', $html);
    }

    /**
     * Ningún confirm() suelto, y toda confirmación completa. Se mira el
     * fuente: varias solo se pintan con una matriz a medio llenar.
     */
    public function test_ninguna_vista_pregunta_por_su_cuenta(): void
    {
        $lugares = 0;

        foreach (File::allFiles(resource_path('views')) as $vista) {
            $ruta   = str_replace('\\', '/', $vista->getRelativePathname());
            $fuente = $vista->getContents();

            if ($ruta === 'components/confirmar.blade.php') {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression('/\bconfirm\(/', $fuente, $ruta);

            $frases = substr_count($fuente, 'data-confirmar=');
            $this->assertSame($frases, substr_count($fuente, 'data-confirmar-titulo='), $ruta);
            $this->assertSame($frases, substr_count($fuente, 'data-confirmar-boton='), $ruta);

            $lugares += $frases;
        }

        // 8 formularios de matriz, las 2 listas en su componente común,
        // reconfigurar Potencialidad y 8 de borrar.
        $this->assertSame(18, $lugares);
    }

    public function test_borrar_va_marcado_como_peligro_y_validar_no(): void
    {
        foreach (File::allFiles(resource_path('views')) as $vista) {
            $fuente = $vista->getContents();
            $borra  = substr_count($fuente, "@method('DELETE')");

            if (substr_count($fuente, 'data-confirmar=') > 0) {
                $this->assertSame($borra, substr_count($fuente, 'data-confirmar-peligro'), $vista->getRelativePathname());
            }
        }
    }
}
```

- [ ] **Step 2:** correrlo → FAIL.

- [ ] **Step 3: componente y JS**

`resources/views/components/confirmar.blade.php`:

```blade
{{--
    El diálogo de confirmación, uno para toda la aplicación. Lo piden, en el
    <form> o en el botón que lo envía:

        data-confirmar          la consecuencia, en una frase
        data-confirmar-titulo   la pregunta
        data-confirmar-boton    el verbo del botón que acepta
        data-confirmar-peligro  (sin valor) botón rojo, para lo que borra

    Los textos viajan en data-* y se pintan con x-text: un nombre con comillas
    no llega nunca a un contexto de JavaScript.

    Es un <dialog>: el foco atrapado, Escape y el fondo inerte los pone el
    navegador. El comportamiento está en resources/js/confirmar.js.
--}}

{{-- Respaldo: si el bundle no carga, pregunta el navegador. Va en línea y no
     en el bundle porque es justo lo que cubre. --}}
<script>
    document.addEventListener('submit', function (e) {
        if (window.confirmacionPropia) return;

        var origen = [e.submitter, e.target].find(function (el) { return el && el.dataset.confirmar; });

        if (origen && ! confirm(origen.dataset.confirmarTitulo + '\n\n' + origen.dataset.confirmar)) {
            e.preventDefault();
        }
    }, true);
</script>

<dialog x-data="confirmar" x-on:click.self="$root.close()"
        role="alertdialog" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-frase"
        class="w-[calc(100%-2rem)] max-w-md rounded-xl p-0 text-left shadow-xl backdrop:bg-gray-900/50">
    <div class="p-6">
        <h2 id="confirmar-titulo" x-text="titulo" class="text-lg font-semibold text-gray-900 [overflow-wrap:anywhere]"></h2>
        <p id="confirmar-frase" x-text="frase" class="mt-2 text-base text-gray-600 [overflow-wrap:anywhere]"></p>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-boton type="button" variante="secundario" autofocus x-on:click="$root.close()">
                Cancelar
            </x-boton>
            <x-boton type="button" x-show="! peligro" x-on:click="aceptar()"><span x-text="boton"></span></x-boton>
            <x-boton type="button" x-show="peligro" variante="peligro" x-on:click="aceptar()"><span x-text="boton"></span></x-boton>
        </div>
    </div>
</dialog>
```


`resources/js/confirmar.js`:

```js
/**
 * Pregunta antes de enviar un formulario que lleve data-confirmar, en él o en
 * el botón pulsado.
 *
 * Escucha en document y en fase de captura para ir antes que nadie: mientras
 * no se acepte, los demás oyentes del envío -el aviso de cambios sin guardar-
 * no deben enterarse. Al ser el evento submit y no el clic, el navegador ya ha
 * comprobado los campos obligatorios.
 */
export default () => ({
    titulo: '',
    frase: '',
    boton: '',
    peligro: false,

    init() {
        this.pendiente = null;
        this.aceptado = false;

        document.addEventListener('submit', e => this.interceptar(e), true);

        // Desde aquí el respaldo nativo de <x-confirmar> se calla.
        window.confirmacionPropia = true;
    },

    interceptar(e) {
        if (this.aceptado) return;

        const origen = [e.submitter, e.target].find(el => el?.dataset.confirmar);

        if (! origen) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        const datos = origen.dataset;
        this.titulo = datos.confirmarTitulo;
        this.frase = datos.confirmar;
        this.boton = datos.confirmarBoton;
        this.peligro = 'confirmarPeligro' in datos;
        this.pendiente = { form: e.target, submitter: e.submitter };

        this.$root.showModal();
    },

    aceptar() {
        const { form, submitter } = this.pendiente;

        this.$root.close();

        // Con el botón original: su name="accion_estado" es lo que distingue
        // validar de guardar un borrador.
        this.aceptado = true;
        form.requestSubmit(submitter);
        this.aceptado = false;
    },
});
```

En `app.js`, importar y registrar `confirmar`. En `layouts/app.blade.php`,
`<x-confirmar />` como último hijo de `<body>`.

En `aviso_cambios.js`, el comentario del `submit` pasa a:
«Al validar, confirmar.js retiene el envío hasta que se acepta: si se cancela,
este oyente no llega a enterarse y el formulario sigue sucio.» seguido del
«Límite aceptado» actual. La comprobación de `defaultPrevented` se queda (el
respaldo nativo anula sin parar el evento).

- [ ] **Step 4: los 18 sitios**

Quitar el `onsubmit`/`onclick` y poner los atributos en el mismo elemento.

**Validar, 8 formularios** (en el botón «Validar…» / «Confirmar evaluación»):

```blade
data-confirmar="El equipo ya no podrá editarla. Tú podrás reabrirla guardando un borrador."
data-confirmar-titulo="¿Validar esta matriz?"
data-confirmar-boton="Validar"
```

**`components/resumen-lista`** (en el `<form>`):

```blade
data-confirmar="El equipo ya no podrá cambiarla. Si tú la modificas después, vuelve a borrador."
data-confirmar-titulo="¿Validar y cerrar la lista?"
data-confirmar-boton="Validar"
```

**Potencialidad, «Activar todos los campos»**:

```blade
data-confirmar="Se restaurará la selección completa."
data-confirmar-titulo="¿Activar todos los campos?"
data-confirmar-boton="Activar todos"
```

**Borrar** (en el `<form>`, todos con `data-confirmar-peligro`):

| Vista | título | frase | botón |
|---|---|---|---|
| `admin/users/index` | `¿Eliminar a {{ $user->name }}?` | `Perderá el acceso a la aplicación. Esta acción no se puede deshacer.` | Eliminar |
| `admin/lugares/index` | `¿Eliminar el lugar «{{ $lugar->nombre }}»?` | ver abajo | Eliminar |
| `admin/zonas/index` (2) | `¿Eliminar la zona «{{ $zona->nombre }}»?` | `{{ $avisoBorrar($zona) }}` | Eliminar |
| `frecuentacion/index` | `¿Eliminar el sitio «{{ $sitio->nombre }}»?` | ver abajo | Eliminar |
| `involucrados/index` | `¿Eliminar el actor «{{ $actor->nombre }}»?` | ver abajo | Eliminar |
| `inventarios/index` (2) | `¿Eliminar «{{ $inv->nombre_recurso }}»?` | `Se borrarán también sus fotos. Esta acción no se puede deshacer.` | Eliminar |

- Lugar: `{{ $lugar->zonas_count > 0 ? 'Este lugar está en uso (' . $lugar->zonas_count . ' ' . ($lugar->zonas_count === 1 ? 'zona' : 'zonas') . '). No se puede borrar mientras siga asignado.' : 'Esta acción no se puede deshacer.' }}`. El comentario sobre `Js::from()` se reduce a: «Borrar un lugar en uso lo rechaza el controlador, pero el aviso lo dice antes en vez de después.»
- Sitio y actor: `{{ $confirmada ? 'La lista está validada: al borrarlo vuelve a borrador y hay que validarla de nuevo.' : 'Esta acción no se puede deshacer.' }}`. En los comentarios de al lado, «diálogo nativo» → «diálogo».
- Zona: `$avisoBorrar` pierde el «¿Eliminar la zona «…»? » del principio y empieza en «También se borrarán…» → «Se borrarán también sus matrices (…)…».
- Usuarios: fuera el `<script>` del final con su comentario, la clase `js-eliminar-usuario` y `data-nombre`.

- [ ] **Step 5: tests que cambian con el texto**

- `AdminUsuariosTest`: `data-nombre="&#039;); alert(1); //"` → `data-confirmar-titulo="¿Eliminar a &#039;); alert(1); //?"`; el comentario «se lee vía dataset» sigue valiendo.
- `AdminZonasTest`: el primero queda igual salvo que `assertDontSee("confirm('¿Eliminar esta zona?')")` sobra y se quita; el segundo espera `Se borrarán también sus matrices (0 de 10 validadas). Esta acción no se puede deshacer.`

- [ ] **Step 6:** `npm run build` y la suite entera → PASS.
- [ ] **Step 7:** commit `feat: las confirmaciones llevan el diseño de la aplicación`.

---

## Verificación en el navegador

- 1280 y 375 px, con los tres roles.
- Tablas: la sombra sale con contenido por ver, se va al llegar al final, y sale también al conmutar a «Lista».
- Confirmar: cancelar (botón, Escape, clic fuera) no envía y deja el aviso de cambios activo; aceptar validar manda `accion_estado=confirmado`; aceptar borrar borra. Un solo diálogo cada vez.
- Con el bundle bloqueado, pregunta el navegador.
- Tarjetas con y sin foto en la misma fila.
