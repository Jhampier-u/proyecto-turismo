# Panel del admin — Plan de implementación (bloque 3)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Que el admin vea de un vistazo cómo va cada zona y cuáles necesitan que alguien haga algo.

**Architecture:** Tres servicios sin vistas (`Veredictos::deZonas`, `UltimaEdicion`, `AvisosAdmin`), todos con un número de consultas que no depende del número de zonas. `PanelController` los junta y la vista solo pinta.

**Tech Stack:** Laravel 12, Blade, Tailwind 3.4, PHPUnit. Sin dependencias ni JavaScript nuevos.

Spec: `docs/superpowers/specs/2026-12-16-propuestas-auditoria-design.md`, bloque 3. Rama: `panel-admin`, **apilada sobre `ayuda-al-llenar`** (que a esta fecha espera permiso para fusionarse).

## Decisiones tomadas al planificar

- **La fecha de última edición mira también los actores, los sitios y el inventario.** Editar un actor de una lista en borrador no toca la fila de configuración: solo con las evaluaciones, una zona donde se trabaja a diario saldría como parada. Esas filas no guardan quién las editó, así que ahí se enseña la fecha sin nombre, nunca un nombre supuesto. Un borrado no deja huella: límite conocido.
- **Los avisos miran todas las zonas; la tabla, solo su página.** Un aviso que solo saliera al llegar a la página 3 no avisaría.
- **Zona sin jefe con borradores: un solo aviso**, el de que no hay jefe. Es la causa, y «jefe X» no tendría X.
- **`deZonas()` recibe qué matrices quiere.** El panel solo enseña el VTT; cargar las diez evaluaciones enteras (una tiene 156 columnas) sería tirar el trabajo.
- **Más de ocho avisos se pliegan** en un `<details>` nativo, para que la tabla no quede enterrada.

## Reglas

- PHP nativo: `php artisan test`. **Nada de Docker.** No confirmar `package-lock.json`.
- Nombres de factory en HTML: compararlos siempre con `e($nombre)`.

---

### Task 1: `Veredictos::deZonas`, `UltimaEdicion` y `AvisosAdmin`

**Files:**
- Modify: `app/Servicios/Veredictos.php`
- Create: `app/Servicios/UltimaEdicion.php`, `app/Servicios/AvisosAdmin.php`
- Test: `tests/Feature/VeredictosTest.php` (añadir), `tests/Feature/UltimaEdicionTest.php`, `tests/Feature/AvisosAdminTest.php`

- [ ] **Step 1: Tests que fallan**

En `VeredictosTest` (adapta los nombres de propiedades y helpers a los que ya tenga ese fichero; usa el trait `CreaEvaluacionesValidadas`):

```php
    public function test_de_zonas_da_lo_mismo_que_de_zona_una_a_una(): void
    {
        $llena = $this->zona;
        $this->fitCon($llena, 2.5);
        $this->fetCon($llena, 2.0);
        $this->involucradosCon($llena, [['Ana', true, true, true], ['Luis', true, false, false]]);

        $borrador = $this->otraZona('Con borrador');
        $this->fitCon($borrador, 2.5, 'borrador');
        $this->fetCon($borrador, 2.0);

        $vacia = $this->otraZona('Vacía');

        $claves = array_keys(Veredictos::deZona($llena));
        $juntas = Veredictos::deZonas(Zona::all(), $claves);

        foreach ([$llena, $borrador, $vacia] as $zona) {
            $this->assertEquals(Veredictos::deZona($zona), $juntas[$zona->id], $zona->nombre);
        }

        $this->assertNotNull($juntas[$llena->id]['vtt']);
        $this->assertNull($juntas[$borrador->id]['vtt'], 'Con el FIT en borrador no hay VTT.');
    }

    public function test_de_zonas_solo_consulta_lo_que_se_le_pide(): void
    {
        $this->fitCon($this->zona, 2.5);
        $this->fetCon($this->zona, 2.0);
        $zonas = Zona::all();

        DB::enableQueryLog();
        $r = Veredictos::deZonas($zonas, ['vtt']);
        $consultas = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(['vtt'], array_keys($r[$this->zona->id]));
        $this->assertSame(2, $consultas, 'El VTT sale de FIT y FET, y de nada más.');
    }
```

`otraZona(string $nombre): Zona` crea una zona con el mismo lugar y jefe.

`UltimaEdicionTest` (con el mismo `setUp` de zona y jefe que los demás):

```php
    public function test_gana_la_evaluacion_mas_reciente_y_dice_de_quien_es(): void
    {
        $ana = User::factory()->create(['name' => 'Ana Editora']);
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $fet = $this->fetCon($this->zona, 1.0);
        $fet->user_id = $ana->id;
        $this->conFecha($fet, '2026-02-20');

        $u = UltimaEdicion::deZonas(Zona::all())[$this->zona->id];

        $this->assertSame('2026-02-20', $u['fecha']->toDateString());
        $this->assertSame('Ana Editora', $u['quien']);
    }

    /** Editar un actor no toca la configuración de la lista. */
    public function test_una_fila_hija_mas_reciente_manda_y_no_inventa_autor(): void
    {
        $this->conFecha($this->fitCon($this->zona, 1.0), '2026-01-10');
        $this->conFecha(
            Involucrado::create(['zona_id' => $this->zona->id, 'nombre' => 'Actor', 'orden' => 1]),
            '2026-03-05'
        );

        $u = UltimaEdicion::deZonas(Zona::all())[$this->zona->id];

        $this->assertSame('2026-03-05', $u['fecha']->toDateString());
        $this->assertNull($u['quien']);
    }

    public function test_una_zona_sin_nada_no_tiene_ultima_edicion(): void
    {
        $this->assertNull(UltimaEdicion::deZonas(Zona::all())[$this->zona->id]);
    }

    /** Sin tocar timestamps() automáticos: update() los volvería a poner a hoy. */
    private function conFecha(Model $fila, string $fecha): void
    {
        $fila->timestamps = false;
        $fila->updated_at = $fecha;
        $fila->save();
    }
```

Añadir dos más con el mismo molde: un sitio de frecuentación y un recurso de inventario más recientes que la evaluación.

`AvisosAdminTest` prueba la regla sin base de datos (`Zona` sin guardar, con `id`, `nombre`, `jefe_user_id` y `setRelation('jefe', …)`):

```php
    public function test_zona_sin_jefe_da_un_solo_aviso_aunque_tenga_borradores(): void
    {
        $avisos = $this->avisos($this->zona(jefe: null), hechas: 0, borradores: 3, dias: 90);

        $this->assertSame(['sin_jefe'], array_column($avisos, 'tipo'));
        $this->assertSame('Sin jefe: nadie puede validar sus matrices.', $avisos[0]['texto']);
    }

    public function test_borradores_en_plural_y_en_singular(): void
    {
        $this->assertSame('3 matrices por validar · jefe Marta', $this->avisos($this->zona('Marta'), 0, 3, 1)[0]['texto']);
        $this->assertSame('1 matriz por validar · jefe Marta', $this->avisos($this->zona('Marta'), 0, 1, 1)[0]['texto']);
    }

    public function test_parada_solo_pasados_treinta_dias(): void
    {
        $this->assertSame([], $this->avisos($this->zona('Marta'), 2, 0, 30));

        $avisos = $this->avisos($this->zona('Marta'), 2, 0, 31);
        $this->assertSame(['parada'], array_column($avisos, 'tipo'));
        $this->assertSame('Sin cambios desde hace 31 días.', $avisos[0]['texto']);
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
        // Zona 1 parada y con borradores; zona 2 sin jefe.
        // Esperado: sin_jefe (2), por_validar (1), parada (1).
    }
```

Escribe el helper `avisos()` (construye `$progreso` y `$ediciones` para una zona; total 10; `Carbon::setTestNow`, restaurado en `tearDown`) y el cuerpo del último test con las tres afirmaciones de tipo e id de zona.

- [ ] **Step 2:** correrlos y verlos fallar.

- [ ] **Step 3: Código**

`Veredictos`: `validadas()` pasa a apoyarse en una versión de varias zonas, para que la regla «validada» siga escrita una vez.

```php
    /**
     * Lo mismo que deZona() para varias zonas y solo las claves pedidas, con
     * un número de consultas que depende de las claves y no de las zonas.
     *
     * @param  EloquentCollection<int, Zona> $zonas
     * @param  list<string> $claves claves de Registro::ENTRADAS
     * @return array<int, array<string, ?Veredicto>> zona_id => clave => veredicto
     */
    public static function deZonas(EloquentCollection $zonas, array $claves): array
    {
        $matrices = array_values(array_unique(array_merge(...array_map(
            fn(string $clave) => Registro::ENTRADAS[$clave]['depende_de'] ?: [$clave],
            $claves
        ))));

        // Los veredictos de las dos listas cuentan sus filas.
        $zonas->loadMissing(array_values(array_intersect_key(
            ['involucrados' => 'involucrados', 'frecuentacion' => 'frecuentacionSitios'],
            array_flip($matrices)
        )));

        $validadas = self::validadasDe($zonas, $matrices);

        return $zonas->mapWithKeys(fn(Zona $zona) => [$zona->id => array_combine($claves, array_map(
            fn(string $clave) => self::veredicto($clave, $validadas[$zona->id], $zona),
            $claves
        ))])->all();
    }

    private static function veredicto(string $clave, array $validadas, Zona $zona): ?Veredicto
    {
        return $clave === 'vtt'
            ? self::vtt($validadas['fit'], $validadas['fet'])
            : self::de($clave, $validadas[$clave], $zona);
    }

    /** @return array<int, array<string, ?Model>> zona_id => clave => evaluación confirmada o null */
    private static function validadasDe(Collection $zonas, array $claves): array
    {
        $validadas = $zonas->mapWithKeys(fn(Zona $z) => [$z->id => array_fill_keys($claves, null)])->all();

        foreach ($claves as $clave) {
            $filas = Registro::ENTRADAS[$clave]['modelo']::whereIn('zona_id', $zonas->pluck('id'))
                ->where('estado', 'confirmado')
                ->get();

            foreach ($filas as $fila) {
                $validadas[$fila->zona_id][$clave] = $fila;
            }
        }

        return $validadas;
    }
```

`validadas(Zona $zona)` queda en `return self::validadasDe(collect([$zona]), array_keys(Registro::matrices()))[$zona->id];` y `deZona()` usa `self::veredicto()` en vez de su `match`. Importar `Illuminate\Database\Eloquent\Collection as EloquentCollection`.

`app/Servicios/UltimaEdicion.php`:

```php
<?php

namespace App\Servicios;

use App\Matrices\Registro;
use App\Models\Inventario;
use App\Models\Involucrado;
use App\Models\SitioFrecuentacion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Cuándo se tocó cada zona por última vez, y quién lo hizo si se sabe.
 *
 * Las evaluaciones guardan autor; los actores, los sitios y el inventario no
 * guardan quién los EDITÓ. Se miran igual, porque editar un actor no toca la
 * configuración de su lista y sin ellos una zona con trabajo diario parecería
 * parada; cuando la fecha viene de ahí, `quien` es null y no un nombre
 * supuesto. Borrar una fila no deja huella: es el límite de este dato.
 */
final class UltimaEdicion
{
    private const SIN_AUTOR = [Involucrado::class, SitioFrecuentacion::class, Inventario::class];

    /** @return array<int, ?array{fecha: Carbon, quien: ?string}> por zona_id */
    public static function deZonas(Collection $zonas): array
    {
        $ids     = $zonas->pluck('id');
        $ultimas = $ids->mapWithKeys(fn(int $id) => [$id => null])->all();

        $anotar = function (int $zonaId, ?string $fecha, ?int $userId) use (&$ultimas): void {
            if ($fecha === null) {
                return;
            }

            $fecha = Carbon::parse($fecha);

            if ($ultimas[$zonaId] === null || $fecha->gt($ultimas[$zonaId]['fecha'])) {
                $ultimas[$zonaId] = ['fecha' => $fecha, 'user_id' => $userId];
            }
        };

        // toBase(): interesan tres columnas, no diez modelos con sus casts.
        foreach (Registro::matrices() as $entrada) {
            $filas = $entrada['modelo']::whereIn('zona_id', $ids)->toBase()->get(['zona_id', 'user_id', 'updated_at']);

            foreach ($filas as $fila) {
                $anotar($fila->zona_id, $fila->updated_at, $fila->user_id);
            }
        }

        foreach (self::SIN_AUTOR as $modelo) {
            $filas = $modelo::whereIn('zona_id', $ids)->toBase()
                ->groupBy('zona_id')
                ->selectRaw('zona_id, max(updated_at) as ultima')
                ->get();

            foreach ($filas as $fila) {
                $anotar($fila->zona_id, $fila->ultima, null);
            }
        }

        $nombres = User::whereIn('id', collect($ultimas)->pluck('user_id')->filter()->unique())->pluck('name', 'id');

        return array_map(fn(?array $u) => $u === null ? null : [
            'fecha' => $u['fecha'],
            'quien' => $nombres[$u['user_id']] ?? null,
        ], $ultimas);
    }
}
```

`app/Servicios/AvisosAdmin.php`:

```php
<?php

namespace App\Servicios;

use App\Models\Zona;
use Illuminate\Support\Collection;

/**
 * Qué zonas necesitan que alguien haga algo, de lo más a lo menos urgente.
 *
 * No consulta nada: recibe el progreso (EstadoZona::progresoDe) y las fechas
 * (UltimaEdicion::deZonas) ya cargados.
 */
final class AvisosAdmin
{
    public const DIAS_PARADA = 30;

    /**
     * @param  Collection<int, Zona> $zonas con `jefe` cargado
     * @return list<array{tipo: string, zona: Zona, texto: string}>
     */
    public static function de(Collection $zonas, array $progreso, array $ediciones): array
    {
        $porTipo = ['sin_jefe' => [], 'por_validar' => [], 'parada' => []];

        foreach ($zonas as $zona) {
            // Sin jefe, lo demás es consecuencia: no hay quien valide.
            if ($zona->jefe === null) {
                $porTipo['sin_jefe'][] = self::aviso('sin_jefe', $zona, 'Sin jefe: nadie puede validar sus matrices.');

                continue;
            }

            $p = $progreso[$zona->id];

            if ($p['borradores'] > 0) {
                $cuantas = $p['borradores'] === 1 ? '1 matriz' : "{$p['borradores']} matrices";
                $porTipo['por_validar'][] = self::aviso('por_validar', $zona, "{$cuantas} por validar · jefe {$zona->jefe->name}");
            }

            $empezada = $p['hechas'] + $p['borradores'] > 0;
            $completa = $p['hechas'] >= $p['total'];
            $edicion  = $ediciones[$zona->id];

            if ($empezada && ! $completa && $edicion !== null) {
                $dias = (int) $edicion['fecha']->diffInDays(now());

                if ($dias > self::DIAS_PARADA) {
                    $porTipo['parada'][] = self::aviso('parada', $zona, "Sin cambios desde hace {$dias} días.");
                }
            }
        }

        return array_merge(...array_values($porTipo));
    }

    private static function aviso(string $tipo, Zona $zona, string $texto): array
    {
        return ['tipo' => $tipo, 'zona' => $zona, 'texto' => $texto];
    }
}
```

- [ ] **Step 4:** filtros en verde, suite entera. Commit `feat: veredictos, última edición y avisos de varias zonas a la vez`.

---

### Task 2: La pantalla

**Files:**
- Modify: `app/Http/Controllers/Admin/PanelController.php`, `resources/views/admin/dashboard.blade.php`, `tests/Feature/AdminPanelTest.php`

- [ ] **Step 1: Tests.** En `AdminPanelTest`: `test_el_panel_avisa_de_las_zonas_sin_jefe` y `test_sin_zonas_huerfanas_no_sale_el_aviso` hablan del texto viejo; se reescriben, no se borran. Los demás siguen valiendo tal cual. Casos (por DOM, con `data-aviso`, `data-zona` y `data-cifras`):

1. Con un jefe, la línea de cifras dice «1 jefe de zona» y no «1 jefes»; con una zona, «1 zona».
2. Zona sin jefe: un `[data-aviso="sin_jefe"]` con enlace a `route('operativo.zona.panel', $zona)`; la zona con jefe y sin borradores no tiene ninguno.
3. Sin avisos: «Todo al día» y ningún `[data-aviso]`.
4. Con nueve zonas sin jefe: ocho avisos fuera de `<details>` y uno dentro; el resumen dice «Ver 1 aviso más».
5. Fila de la tabla (`tr[data-zona]`) de una zona con FIT 2.5 y FET 2.0 confirmados y Paisaje en borrador: jefe, «2 / 10», «1» borrador, quién editó, y el veredicto «2.30 · Alta Vocación Turística».
6. Zona sin nada: «Sin empezar» en última edición y «—» en vocación.
7. Once zonas sin jefe: la tabla enseña diez filas y los avisos cuentan once.
8. **Consultas:** con 1 zona y con 5, todas con FIT, FET, un actor y un borrador, `assertSame` del número de consultas del panel.

- [ ] **Step 2:** verlos fallar.

- [ ] **Step 3: Controlador**

```php
    public function index()
    {
        // Los ids de rol salen del seeder, no son constantes: se leen de una
        // vez en lugar de consultar por cada rol.
        $idRol = Role::pluck('id', 'nombre');

        $cifras = [
            'usuarios' => User::count(),
            'jefes'    => User::where('role_id', $idRol['jefe_zona'] ?? null)->count(),
            'equipo'   => User::where('role_id', $idRol['equipo'] ?? null)->count(),
            'lugares'  => Lugar::count(),
            'zonas'    => Zona::count(),
        ];

        // Los avisos miran TODAS las zonas; la tabla, solo su página. Un aviso
        // que saliera al llegar a la página 3 no avisaría de nada.
        $todas     = Zona::with('jefe')->orderBy('nombre')->orderBy('id')->get();
        $progreso  = EstadoZona::progresoDe($todas);
        $ediciones = UltimaEdicion::deZonas($todas);
        $avisos    = AvisosAdmin::de($todas, $progreso, $ediciones);

        $zonas      = Zona::with('jefe')->orderBy('nombre')->orderBy('id')->paginate(10);
        $veredictos = Veredictos::deZonas($zonas->getCollection(), ['vtt']);

        return view('admin.dashboard', compact('cifras', 'avisos', 'zonas', 'progreso', 'ediciones', 'veredictos'));
    }
```

- [ ] **Step 4: Vista** (`resources/views/admin/dashboard.blade.php` completa)

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
            {{ __('Panel de administración') }}
        </h2>
    </x-slot>

    @php
        $n = fn(int $cuantos, string $uno, string $varios) => $cuantos . ' ' . ($cuantos === 1 ? $uno : $varios);

        // Pasados estos, los avisos se pliegan: la tabla no puede quedar
        // enterrada bajo una lista de cuarenta.
        $aLaVista = array_slice($avisos, 0, 8);
        $plegados = array_slice($avisos, 8);
    @endphp

    <div class="py-10">

        <p data-cifras class="mb-8 flex flex-wrap gap-x-6 gap-y-2 text-base text-gray-700">
            <span>
                <a href="{{ route('admin.users.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['usuarios'], 'usuario', 'usuarios') }}</a>
                ({{ $n($cifras['jefes'], 'jefe de zona', 'jefes de zona') }} · {{ $cifras['equipo'] }} en equipos)
            </span>
            <a href="{{ route('admin.lugares.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['lugares'], 'lugar', 'lugares') }}</a>
            <a href="{{ route('admin.zonas.index') }}" class="font-semibold text-indigo-700 hover:underline">{{ $n($cifras['zonas'], 'zona', 'zonas') }}</a>
        </p>

        <section class="mb-10">
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Necesita atención</h3>

            @if($avisos === [])
                <x-tarjeta>
                    <p class="text-base text-gray-700">Todo al día.</p>
                </x-tarjeta>
            @else
                <x-tarjeta :padding="false">
                    <ul class="divide-y divide-gray-200">
                        @foreach($aLaVista as $aviso)
                            @include('admin.partials.aviso', ['aviso' => $aviso])
                        @endforeach
                    </ul>

                    @if($plegados !== [])
                        <details class="border-t border-gray-200">
                            <summary class="cursor-pointer px-6 py-3 text-sm font-medium text-indigo-700">
                                Ver {{ $n(count($plegados), 'aviso más', 'avisos más') }}
                            </summary>
                            <ul class="divide-y divide-gray-200 border-t border-gray-200">
                                @foreach($plegados as $aviso)
                                    @include('admin.partials.aviso', ['aviso' => $aviso])
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </x-tarjeta>
            @endif
        </section>

        <section>
            <h3 class="text-lg font-semibold text-gray-900 mb-3">Avance de las zonas</h3>

            <x-tarjeta :padding="false" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach(['Zona', 'Jefe', 'Validadas', 'Borradores', 'Última edición', 'Vocación turística'] as $columna)
                                <th class="px-6 py-3 text-left text-sm font-medium text-gray-600 whitespace-nowrap">{{ $columna }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($zonas as $zona)
                            @php
                                $p       = $progreso[$zona->id];
                                $edicion = $ediciones[$zona->id];
                                $vtt     = $veredictos[$zona->id]['vtt'];
                            @endphp
                            <tr data-zona="{{ $zona->id }}" class="hover:bg-gray-50">
                                <td class="px-6 py-4 min-w-[12rem]">
                                    <a href="{{ route('operativo.zona.panel', $zona->id) }}"
                                       class="font-semibold text-indigo-700 hover:underline">{{ $zona->nombre }}</a>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $zona->jefe?->name ?? 'Sin asignar' }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-24 h-2 bg-gray-200 rounded-full overflow-hidden" aria-hidden="true">
                                            <div class="h-full bg-green-500 rounded-full"
                                                 style="width: {{ $p['total'] > 0 ? round($p['hechas'] / $p['total'] * 100) : 0 }}%"></div>
                                        </div>
                                        <span class="text-sm text-gray-700 whitespace-nowrap">{{ $p['hechas'] }} / {{ $p['total'] }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-700">{{ $p['borradores'] }}</td>
                                <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                                    @if($edicion === null)
                                        Sin empezar
                                    @else
                                        <span title="{{ $edicion['fecha']->format('d/m/Y H:i') }}">{{ $edicion['fecha']->diffForHumans() }}</span>
                                        @if($edicion['quien'] !== null)
                                            <span class="block text-gray-500">{{ $edicion['quien'] }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    @if($vtt !== null)
                                        <x-veredicto :veredicto="$vtt" />
                                    @else
                                        <span class="text-gray-400" title="Hace falta validar FIT y FET">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-600">
                                    Todavía no hay zonas.
                                    <a href="{{ route('admin.zonas.create') }}" class="font-medium text-indigo-700 hover:underline">Crear la primera</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-tarjeta>

            <div class="mt-4">{{ $zonas->links() }}</div>
        </section>
    </div>
</x-app-layout>
```

`resources/views/admin/partials/aviso.blade.php`:

```blade
{{-- Un aviso del panel. El color acompaña al texto, que dice lo mismo solo. --}}
@php
    $punto = [
        'sin_jefe'    => 'bg-red-500',
        'por_validar' => 'bg-amber-500',
        'parada'      => 'bg-gray-400',
    ][$aviso['tipo']];
@endphp
<li data-aviso="{{ $aviso['tipo'] }}" class="flex items-start gap-3 px-6 py-3">
    <span class="mt-2 h-2 w-2 shrink-0 rounded-full {{ $punto }}" aria-hidden="true"></span>
    <p class="text-base text-gray-700">
        <a href="{{ route('operativo.zona.panel', $aviso['zona']->id) }}"
           class="font-semibold text-indigo-700 hover:underline">{{ $aviso['zona']->nombre }}</a>
        <span class="block sm:inline sm:before:content-['—'] sm:before:mx-1">{{ $aviso['texto'] }}</span>
    </p>
</li>
```

- [ ] **Step 5:** filtros en verde, suite entera, `npm run build`. Commit `feat: el panel del admin enseña qué zonas necesitan atención y cómo van`.

---

### Task 3: Cierre

- [ ] Navegador como admin a 375, 1024 y 1280, con zonas en cada situación; y que jefe y equipo no entran.
- [ ] Revisión de la rama entera.
- [ ] `docs/ESTADO-PROYECTO.md`, `.superpowers/sdd/progress.md`, `.superpowers/sdd/panel-admin-report.md`.
- [ ] Preguntar antes de fusionar.
