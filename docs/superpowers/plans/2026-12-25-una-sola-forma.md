# Una sola forma de decir las cosas — plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** que el mismo dato, el mismo botón y la misma pantalla se escriban igual en las once matrices.

**Architecture:** los rangos del VTT salen de sus constantes; dos componentes nuevos (`<x-cabecera-matriz>` y el aviso de siempre, `<x-flash-exito>`) sustituyen lo que cada vista escribía por su cuenta; el mensaje de validar vive en la clase base.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4, PHPUnit.

Origen: `docs/AUDITORIA-UX-2026-12.md` §2, puntos 2.3 a 2.7, 2.9 y 2.15, y dos
decisiones del usuario del 24 de diciembre: el VTT se clasifica con los dos
decimales que se enseñan, y el panel del admin dice «n en borrador». La rama
sale de `espanol-y-usuarios`.

## Reglas

- Comentarios en español, solo donde el porqué no se vea en el código.
- Grises `gray-*`. Clases de Tailwind completas y literales.
- Los tests que afirman un texto que aquí cambia a propósito se actualizan sin
  aflojarlos: un `assertDontSee('Validar y Finalizar')` que se quedara tal cual
  pasaría siempre. Para saber si hay botón de validar se busca
  `value="confirmado"` (matrices) o la acción del formulario (listas).
- `package-lock.json` no entra en ningún commit. `npm run build` antes de probar.

---

### Task 1: Cifras y rangos

**Files:**
- Modify: `app/Models/VocacionTuristicaTerritorio.php`, `app/Matrices/Frecuentacion.php`, `app/Matrices/Glosario.php`, `app/Servicios/{AvisosAdmin,FichaZona,Veredictos}.php`, `resources/views/operativo/vtt/resultado.blade.php`, `resources/views/operativo/frecuentacion/{index,resultados}.blade.php`, `resources/views/operativo/evaluacion_valoracion_territorial/ponderacion.blade.php`
- Test: `tests/Feature/CifrasTest.php`, `tests/Feature/AvisosAdminTest.php`

- [ ] **Step 1: tests que fallan** — `CifrasTest` (con los helpers de zona validada que ya usan `VttTest`/`FichaZonaTest`):

```php
    /** Si se lee 1.10, tiene que clasificarse como 1.10. */
    public function test_el_vtt_se_clasifica_con_los_decimales_que_se_ensenan(): void
    {
        $this->assertSame('Baja Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(1.0949));
        $this->assertSame('Mediana Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(1.0951));
        $this->assertSame('Mediana Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(2.0949));
        $this->assertSame('Alta Vocación Turística', VocacionTuristicaTerritorio::vocacionPara(2.0951));
    }

    public function test_los_rangos_del_vtt_no_dejan_huecos(): void
    {
        $this->assertSame(
            ['baja' => 'menos de 1.1', 'mediana' => 'de 1.1 a menos de 2.1', 'alta' => '2.1 o más'],
            VocacionTuristicaTerritorio::rangos()
        );
    }
```

más: la página del VTT con FIT 1.975 y FET 1.5 validadas enseña `1.98`, `1.50` y `1.79` (0.6·1.975+0.4·1.5 = 1.785), no contiene `1.785`, `1.975` ni `De 0 a 1`, y contiene los tres rangos; la leyenda de Valoración Territorial contiene `CT ≥ 1 · UC ≥ 1` y no `&gt; 1`; con ST 1500 y un DET de 3000 la página de resultados de Frecuentación enseña `1 500` y `3 000` (espacio duro, `\u{00A0}`) y no `1,500`.

```php
    public function test_los_datos_de_frecuentacion_se_escriben_sin_coma_ni_ceros_de_relleno(): void
    {
        $this->assertSame("1\u{00A0}500", Frecuentacion::dato(1500));
        $this->assertSame('0.25', Frecuentacion::dato(0.25));
        $this->assertSame('10', Frecuentacion::dato(10));
        $this->assertSame('0', Frecuentacion::dato(0));
        $this->assertSame("1\u{00A0}234.5000", Frecuentacion::indice(1234.5));
    }
```

En `AvisosAdminTest`: `3 matrices en borrador · jefe Marta` y `1 matriz en borrador · jefe Marta`.

- [ ] **Step 2:** correrlos → FAIL.

- [ ] **Step 3: código**

`VocacionTuristicaTerritorio`:

```php
    /**
     * Se clasifica la cifra que se enseña, con dos decimales: sin redondear,
     * un 1.096 se leía «1.10» y salía «Baja».
     */
    public static function vocacionPara(float $score): string
    {
        $score = round($score, 2);

        return match (true) { /* igual que ahora */ };
    }

    /** @return array{baja: string, mediana: string, alta: string} */
    public static function rangos(): array
    {
        return [
            'baja'    => 'menos de ' . self::UMBRAL_MEDIA,
            'mediana' => 'de ' . self::UMBRAL_MEDIA . ' a menos de ' . self::UMBRAL_ALTA,
            'alta'    => self::UMBRAL_ALTA . ' o más',
        ];
    }
```

`calcular()` no cambia: `vtt` se sigue guardando entero.

`Frecuentacion`:

```php
    /** ST y DET como se registraron: hasta cuatro decimales, sin ceros de relleno. */
    public static function dato(float $valor): string
    {
        return rtrim(rtrim(self::indice($valor), '0'), '.');
    }

    /** ÍETP e ÍEFT. Los miles van con espacio: con coma o punto se confunden con los decimales. */
    public static function indice(float $valor): string
    {
        return number_format($valor, 4, '.', "\u{00A0}");
    }
```

Se usan en `frecuentacion/resultados` (ST y DET con `dato`, ÍETP e ÍEFT con `indice`), en `frecuentacion/index` (las dos veces que se pinta ST y DET como texto, no los `value` de los campos), en `FichaZona` (DET, ÍETP, ST, ÍEFT) y en `Veredictos` (ÍEFT).

`Glosario`: `ÍEFT` añade al final « No tiene una escala de alto o bajo: sirve para comparar una misma zona a lo largo del tiempo.»; `DET` y `ST` añaden « Usa la misma unidad en todos los sitios de la zona.» y « El instrumento no fija la unidad: anota siempre la misma.» respectivamente.

`AvisosAdmin`: `"{$cuantas} en borrador · jefe {$zona->jefe->name}"`. El tipo `por_validar` se queda: es interno.

`vtt/resultado`: todas las cifras con `number_format(…, 2)`; leyenda y tabla con `VocacionTuristicaTerritorio::rangos()` (en la leyenda «Baja Vocación (menos de 1.1)»; en la tabla con `ucfirst`). El medidor se dibuja con los cortes reales:

```blade
@php
    $media = \App\Models\VocacionTuristicaTerritorio::UMBRAL_MEDIA;
    $alta  = \App\Models\VocacionTuristicaTerritorio::UMBRAL_ALTA;

    // valor 0 → izquierda, 3 → derecha
    $punto = function (float $valor, float $radio) use ($cx, $cy): string {
        $angulo = deg2rad(180 - $valor / 3 * 180);

        return round($cx + $radio * cos($angulo), 2) . ',' . round($cy - $radio * sin($angulo), 2);
    };

    $sectores = [
        ['de' => 0,      'a' => $media, 'nombre' => 'Baja',    'fondo' => '#ef4444', 'letra' => '#7f1d1d'],
        ['de' => $media, 'a' => $alta,  'nombre' => 'Mediana', 'fondo' => '#facc15', 'letra' => '#92400e'],
        ['de' => $alta,  'a' => 3,      'nombre' => 'Alta',    'fondo' => '#22c55e', 'letra' => '#14532d'],
    ];
@endphp

@foreach($sectores as $s)
    <path d="M {{ $punto($s['de'], $Ro) }} A {{ $Ro }},{{ $Ro }} 0 0,1 {{ $punto($s['a'], $Ro) }} L {{ $punto($s['a'], $Ri) }} A {{ $Ri }},{{ $Ri }} 0 0,0 {{ $punto($s['de'], $Ri) }} Z"
          fill="{{ $s['fondo'] }}" stroke="white" stroke-width="2"/>
    @php $centro = ($s['de'] + $s['a']) / 2; @endphp
    <text transform="translate({{ $punto($centro, ($Ro + $Ri) / 2) }}) rotate({{ round($centro / 3 * 180 - 90, 2) }})"
          text-anchor="middle" font-size="13" font-weight="bold" fill="{{ $s['letra'] }}">
        <tspan x="0" dy="-16">{{ $s['nombre'] }}</tspan><tspan x="0" dy="17">Vocación</tspan><tspan x="0" dy="17">Turística</tspan>
    </text>
@endforeach

@foreach([0, $media, $alta, 3] as $corte)
    @php
        [$x1, $y1] = explode(',', $punto($corte, $Ro + 5));
        [$x2, $y2] = explode(',', $punto($corte, $Ro + 22));
        [$tx, $ty] = explode(',', $punto($corte, $Ro + 40));
    @endphp
    <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}" stroke="#374151" stroke-width="2.5"/>
    <text x="{{ $tx }}" y="{{ $ty }}" text-anchor="middle" dominant-baseline="middle" font-size="15" font-weight="bold" fill="#374151">{{ $corte }}</text>
@endforeach
```

El `<svg>` pierde `width`/`height` y lleva `class="w-full max-w-[560px] h-auto"`: con ancho fijo, en un teléfono la tarjeta lo recortaba. La leyenda pasa a `flex flex-wrap justify-center gap-x-8 gap-y-2`.

Valoración territorial: `UC ≥ 1 · CT < 1`, `CT ≥ 1 · UC ≥ 1`, `UC < 1 · CT < 1`, `UC < 1 · CT ≥ 1` (el `<` sigue escapado).

- [ ] **Step 4:** suite entera → PASS. **Step 5:** commit `fix: las cifras y los rangos se escriben igual en todas partes`.

---

### Task 2: Un botón «Validar» y un aviso

**Files:**
- Modify: los ocho `evaluacion_*/form.blade.php` con botón de validar, `components/{resumen-lista,barra-lateral-formulario,flash-exito}.blade.php`, las nueve vistas de resultados, `app/Http/Controllers/Operativo/{EvaluacionZonaController,Evaluacion*Controller,InvolucradosController,FrecuentacionController}.php`
- Test: `tests/Feature/ValidarIgualTest.php`

- [ ] **Step 1: tests que fallan**

Uno por comportamiento, recorriendo las ocho matrices de formulario y las dos listas:

1. El jefe valida (con los datos completos que ya usan los tests de cada matriz o `EstadoZona`/seeders existentes) → redirige a la ruta `ver` de `Registro::ENTRADAS[$clave]['rutas']`, y **la página a la que llega contiene** «Matriz validada. El equipo ya no puede editarla.». Se sigue la redirección y se mira el HTML: hoy FIT, FET, Paisaje, Valoración Territorial y Potencialidad guardan el aviso en la sesión y no lo pinta nadie.
2. En los formularios, el botón con `value="confirmado"` dice exactamente «Validar» y es un `<x-boton>` (clase `bg-indigo-600`); en las listas, el botón del formulario de validar, igual.
3. Ningún `.blade.php` contiene «Validar y Finalizar», «Validar y Cerrar», «Confirmar evaluación» ni «Guardar Borrador» con B mayúscula.
4. Potencialidad: guardar un borrador completo vuelve al formulario; validar lleva a Resultados.

- [ ] **Step 2:** correrlos → FAIL.

- [ ] **Step 3: código**

`EvaluacionZonaController`:

```php
    /** El mismo aviso en todas: lo que cambia al validar no depende de la matriz. */
    public const VALIDADA = 'Matriz validada. El equipo ya no puede editarla.';

    protected function mensajeBorrador(array $datos): string
    {
        return 'Borrador guardado. El Jefe de Zona debe validarlo.';
    }
```

y al final de `update()`:

```php
        if ($estado === 'confirmado') {
            return redirect()->route($this->rutaValidada(), $zonaId)->with('success', self::VALIDADA);
        }

        return redirect()->route($this->rutaResultados(), $zonaId)->with('success', $this->mensajeBorrador($datos));
```

`rutaValidada()` devuelve `$this->rutaResultados()` y Potencialidad la redefine a `operativo.evaluacion_potencialidad.ponderacion` (`rutaResultados()` allí sigue siendo el formulario, que es donde se sigue ajustando un borrador). `mensajeExito()` desaparece: cada controlador que lo redefinía pasa a `mensajeBorrador()` con solo su texto de borrador; los que decían lo mismo que la base (FET, Potencialidad si no aporta nada) se borran. Los comentarios que sigan siendo ciertos se conservan.

`InvolucradosController::validar()` y `FrecuentacionController::validar()` usan `EvaluacionZonaController::VALIDADA`.

Vistas de resultados: `<x-flash-exito />` justo después de `<x-pestanas-matriz>` en las diez (en Percepción sustituye al bloque propio; donde ya estaba dentro de la tarjeta, sube). El formulario de Potencialidad cambia su bloque con «✅» por `<x-flash-exito />` si el resto del bloque no hace nada más. Cuando los resultados pintan `<x-matriz-sin-resultados>` el aviso también tiene que verse: `<x-flash-exito />` va dentro de ese componente, arriba.

Botones: el texto pasa a `Validar`; los de borrador, a `Guardar borrador`. En `resumen-lista`, el `<button>` verde pasa a `<x-boton>Validar</x-boton>`. En Potencialidad los dos pasan a `<x-boton variante="secundario" …>` y `<x-boton …>` conservando `name`, `value` y los `data-confirmar`, y se borran las reglas `.pt-btn-draft` y `.pt-btn-confirm`. Se conserva el orden: borrador a la izquierda, Validar a la derecha.

- [ ] **Step 4:** suite entera → PASS. **Step 5:** commit `feat: un solo botón Validar y el mismo aviso en todas las matrices`.

---

### Task 3: Un patrón de título

**Files:**
- Create: `resources/views/components/cabecera-matriz.blade.php`
- Modify: la cabecera de los formularios y resultados de las diez matrices, `frecuentacion/form`, `involucrados/form`, `vtt/resultado`, `inventarios/{index,create,edit,show}`
- Test: `tests/Feature/CabeceraMatrizTest.php`

- [ ] **Step 1: tests que fallan** — para cada clave de `Registro::ENTRADAS` con rutas `editar` y `ver`, el `<h2>` de la cabecera dice `«nombre» · Formulario` y `«nombre» · Resultados`, y debajo va el nombre de la zona (se quitan etiquetas y espacios y se busca la secuencia). El VTT, `Vocación del territorio · Resultados`. Y ninguna vista de `operativo/evaluacion_*`, `frecuentacion`, `involucrados`, `vtt` ni `inventarios` escribe su propio `<h2` dentro de `<x-slot name="header">`.

- [ ] **Step 2:** correrlos → FAIL.

- [ ] **Step 3: código**

```blade
@props(['clave', 'zona', 'apartado' => null])

{{-- El título de toda pantalla de una matriz: qué matriz, qué parte de ella y,
     debajo, de qué zona. El nombre sale de Registro, como en el panel, las
     migas y la ficha. El slot son las acciones de la derecha. --}}
<div class="flex justify-between items-center flex-wrap gap-3">
    <div>
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ \App\Matrices\Registro::ENTRADAS[$clave]['nombre'] }}{{ $apartado ? " · {$apartado}" : '' }}
        </h2>
        <p class="mt-0.5 text-sm text-gray-500">{{ $zona->nombre }}</p>
    </div>

    @if($slot->isNotEmpty())
        <div class="flex gap-2 items-center flex-wrap">{{ $slot }}</div>
    @endif
</div>
```

Apartados: `Formulario`, `Resultados`, `Nuevo sitio`, `Editar sitio`, `Nuevo actor`, `Editar actor`; en el inventario, el listado va sin apartado, y crear/editar/ver usan el mismo texto que su miga. Los botones que hoy están en la cabecera (Potencialidad, Frecuentación, Involucrados, Inventario) pasan al slot con sus condiciones.

- [ ] **Step 4:** suite entera → PASS. **Step 5:** commit `feat: el título de cada matriz sigue un solo patrón`.

---

## Verificación en el navegador

A 375 y 1280 px: el medidor del VTT entero y con los cortes en 1.1 y 2.1;
validar las ocho matrices y las dos listas con su aviso; cabeceras largas con
botones en el teléfono; Potencialidad guarda un borrador y se queda.
