<?php

namespace App\Servicios;

use App\Matrices\Registro;
use App\Models\Involucrado;
use App\Models\PotencialidadCamposActivos;
use App\Models\SitioFrecuentacion;
use App\Models\SolicitudValidacion;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Traduce una zona y quien la mira a las filas de su página.
 *
 * Toda la lógica de «si está confirmada lleva a resultados, si no al
 * formulario» vivía repetida en los @php de cada vista. Aquí está una vez y
 * se puede probar sin levantar HTTP.
 */
final class EstadoZona
{
    /**
     * Estado → cómo se pinta, una sola vez para todo el sistema.
     *
     * Vivía dentro de <x-fila-matriz>. Al añadir <x-badge>, que pinta los
     * mismos cinco estados, habrían quedado dos tablas del mismo
     * conocimiento: el día que se añada un estado o se cambie un color, una
     * de las dos se queda atrás y nada falla en rojo.
     *
     * Tres claves por estado porque los dos consumidores necesitan cosas
     * distintas y ninguno debería cambiar lo que pinta solo para compartir de
     * dónde lo lee: `icono` y `detalle` son las que ya usaba fila-matriz,
     * `insignia` es la pareja fondo+texto+borde que necesita el badge.
     *
     * Clases completas: Tailwind purga las construidas por concatenación.
     *
     * @var array<string, array{icono: string, detalle: string, insignia: string}>
     */
    public const ESTILOS_ESTADO = [
        'sin_empezar' => [
            'icono'    => 'text-gray-400',
            'detalle'  => 'text-gray-500',
            'insignia' => 'bg-gray-100 text-gray-600 border-gray-200',
        ],
        'sin_estado' => [
            'icono'    => 'text-gray-500',
            'detalle'  => 'text-gray-600',
            'insignia' => 'bg-gray-100 text-gray-700 border-gray-200',
        ],
        'borrador' => [
            'icono'    => 'text-amber-600',
            'detalle'  => 'text-amber-700',
            'insignia' => 'bg-amber-100 text-amber-800 border-amber-200',
        ],
        'validada' => [
            'icono'    => 'text-green-600',
            'detalle'  => 'text-gray-600',
            'insignia' => 'bg-green-100 text-green-800 border-green-200',
        ],
        'bloqueada' => [
            'icono'    => 'text-gray-300',
            'detalle'  => 'text-gray-400',
            'insignia' => 'bg-gray-100 text-gray-600 border-gray-200',
        ],
        // Fuera de la licencia del cliente.
        'no_incluida' => [
            'icono'    => 'text-gray-300',
            'detalle'  => 'text-gray-500',
            'insignia' => 'bg-gray-100 text-gray-600 border-gray-200',
        ],
    ];

    /** Estado → cómo se llama en pantalla. */
    public const NOMBRES_ESTADO = [
        'sin_empezar' => 'Sin empezar',
        'sin_estado'  => 'Sin estado',
        'borrador'    => 'Borrador',
        'validada'    => 'Validada',
        'bloqueada'   => 'Bloqueada',
        'no_incluida' => 'No incluida',
    ];

    /**
     * Las dos entradas que se pueden empezar SIN crear su fila de
     * configuración: clave del registro => modelo de sus filas hijas.
     *
     * En las otras ocho, la evaluación ES el trabajo, así que su ausencia
     * significa «nadie la ha tocado». En estas dos el trabajo son las filas
     * hijas y la configuración es aparte: dar de alta un actor o un sitio no
     * la crea -solo la crean guardar la Superficie Territorial y validar-,
     * así que contar solo por ella daba «sin empezar» sobre listas que ya
     * tenían filas, y su propia fila las pintaba de borrador.
     *
     * Aquí y no repetida en los dos contadores porque desglose() y
     * progresoDe() tienen que decidir con la misma lista: si divergen, la
     * tarjeta de una zona en el dashboard y el panel lateral de esa misma
     * zona dan cifras distintas del mismo progreso.
     *
     * @var array<string, class-string<Model>>
     */
    private const LISTAS_CON_FILAS_HIJAS = [
        'involucrados'  => Involucrado::class,
        'frecuentacion' => SitioFrecuentacion::class,
    ];

    /** @var array<string, ?Model> evaluación cargada por clave de matriz */
    private array $evaluaciones = [];

    private const PIDE_VALIDAR = 'Completa: ya puedes pedir la validación';

    /** @var Collection<string, SolicitudValidacion> las abiertas, por matriz */
    private readonly Collection $solicitudes;

    public function __construct(
        private readonly Zona $zona,
        private readonly User $usuario,
    ) {
        foreach (Registro::matrices() as $clave => $entrada) {
            $modelo = $entrada['modelo'];

            // Lo que no está en la licencia no se cuenta ni se consulta.
            if ($this->zona->incluye($clave)) {
                $this->evaluaciones[$clave] = $modelo::where('zona_id', $this->zona->id)->first();
            }
        }

        $this->solicitudes = SolicitudValidacion::abiertas()->with('user')->where('zona_id', $this->zona->id)->get()->keyBy('matriz');
    }

    public function papel(): string
    {
        return self::papelDe($this->usuario);
    }

    public static function papelDe(User $usuario): string
    {
        return match (true) {
            $usuario->esAdmin() => 'admin',
            $usuario->esJefe()  => 'jefe',
            default             => 'equipo',
        };
    }

    /**
     * El desglose de ESTA zona por estado: cuántas matrices lleva
     * validadas, cuántas en borrador, y cuántas nadie ha abierto.
     *
     * Sustituye a validadas()/totalMatrices(), que solo tenían un
     * consumidor fuera de esta clase -panel.blade.php- y entre los dos
     * contaban la mitad de lo que este método reparte. No llama a
     * progresoDe(): esa versión existe para resolver MUCHAS zonas con un
     * número fijo de consultas por lote, un problema que aquí no hay -el
     * constructor ya hizo, una por una, las diez consultas de
     * Registro::matrices() que $this->evaluaciones necesita para pintar
     * grupos()-. Repetirlas con progresoDe() sería la misma pregunta dos
     * veces, cada una con su propio viaje a la base.
     *
     * Añade dos consultas de existencia, las de actores y sitios: en esas dos
     * entradas la fila de configuración no es prueba suficiente de que nadie
     * las haya tocado. Ver esEmpezadaSinConfig(); progresoDe() aplica la
     * misma regla en su versión por lotes, y hay un test que exige que las
     * dos den el mismo resultado para la misma zona.
     *
     * @return array{hechas: int, borradores: int, sin_empezar: int, total: int}
     */
    public function desglose(): array
    {
        $total      = count($this->evaluaciones);
        $hechas     = 0;
        $borradores = 0;

        // Una consulta de existencia por cada lista con filas hijas: dos.
        $listasEmpezadas = [];

        foreach (self::LISTAS_CON_FILAS_HIJAS as $clave => $modeloHijo) {
            $listasEmpezadas[$clave] = $modeloHijo::where('zona_id', $this->zona->id)->exists();
        }

        foreach ($this->evaluaciones as $clave => $evaluacion) {
            if ($evaluacion === null) {
                // Sin configuración puede haber trabajo igual: dar de alta un
                // sitio o un actor no crea la fila de configuración, que solo
                // nace al guardar la Superficie Territorial o al validar.
                if ($listasEmpezadas[$clave] ?? false) {
                    $borradores++;
                }

                continue;
            }

            if ($evaluacion->estado === 'confirmado') {
                $hechas++;
            } else {
                $borradores++;
            }
        }

        return [
            'hechas'      => $hechas,
            'borradores'  => $borradores,
            'sin_empezar' => $total - $hechas - $borradores,
            'total'       => $total,
        ];
    }

    /**
     * Progreso de varias zonas con un número fijo de consultas.
     *
     * El dashboard solo necesita el recuento, no las filas resueltas. Instanciar
     * un EstadoZona por zona costaba seis consultas por zona; esto son diez en
     * total —una por matriz validable—, haya una zona o cincuenta.
     *
     * Devuelve el reparto y no solo el numerador: un «3 / 10» mete en el mismo
     * saco las siete que nadie ha abierto y las siete en borrador esperando
     * validación, que piden cosas distintas.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Zona>  $zonas
     * @return array<int, array{hechas: int, borradores: int, sin_empezar: int, total: int}>  indexado por zona_id
     */
    public static function progresoDe(Collection $zonas): array
    {
        $ids   = $zonas->pluck('id');

        // Dos consultas, haya las zonas que haya.
        (new EloquentCollection($zonas))->loadMissing('organizacion.licencia');
        $incluidas = $zonas->mapWithKeys(fn (Zona $z) => [$z->id => array_filter(array_keys(Registro::matrices()), $z->incluye(...))])->all();

        // Arrancan en 0 para que toda zona pedida aparezca en el resultado,
        // incluidas las que no tengan ninguna evaluación todavía.
        $hechasPorZona     = $ids->mapWithKeys(fn(int $id) => [$id => 0])->all();
        $borradoresPorZona = $ids->mapWithKeys(fn(int $id) => [$id => 0])->all();

        foreach (Registro::matrices() as $clave => $entrada) {
            $modelo = $entrada['modelo'];

            // Pedir estado además de zona_id no añade una consulta: es la
            // misma de antes trayendo una columna más. `zona_id` es único en
            // las diez tablas -lo garantiza la migración
            // 2026_08_06_000001_add_unique_zona_id_to_evaluaciones-, así que
            // indexar por él no pierde filas.
            $estados = $modelo::whereIn('zona_id', $ids)->pluck('estado', 'zona_id');

            foreach ($estados as $zonaId => $estado) {
                if (! in_array($clave, $incluidas[$zonaId], true)) {
                    continue;
                }
                if ($estado === 'confirmado') {
                    $hechasPorZona[$zonaId]++;
                } else {
                    $borradoresPorZona[$zonaId]++;
                }
            }

            // Las dos listas con filas hijas se pueden empezar sin crear su
            // configuración; sin esto el dashboard contaría «sin empezar» una
            // lista que su propia fila pinta de borrador, y daría una cifra
            // distinta de la que desglose() da para la misma zona. Ver
            // LISTAS_CON_FILAS_HIJAS.
            //
            // Una consulta agrupada más por lista, no una por zona: el coste
            // sigue siendo fijo, que es la razón de ser de este método. Las
            // zonas que ya tienen configuración quedan fuera con
            // whereNotIn, así que ninguna se cuenta dos veces.
            $modeloHijo = self::LISTAS_CON_FILAS_HIJAS[$clave] ?? null;

            if ($modeloHijo === null) {
                continue;
            }

            $conFilasHijas = $modeloHijo::whereIn('zona_id', $ids)
                ->whereNotIn('zona_id', $estados->keys())
                ->distinct()
                ->pluck('zona_id');

            foreach ($conFilasHijas as $zonaId) {
                $borradoresPorZona[$zonaId] += (int) in_array($clave, $incluidas[$zonaId], true);
            }
        }

        return $ids->mapWithKeys(fn(int $id) => [$id => [
            'hechas'     => $hechasPorZona[$id],
            'borradores' => $borradoresPorZona[$id],
            // Sin fila no hay estado: lo que no está validado ni en borrador
            // es lo que nadie ha abierto. Se deriva en vez de preguntarlo,
            // que serían diez consultas más para contar ausencias.
            'sin_empezar' => count($incluidas[$id]) - $hechasPorZona[$id] - $borradoresPorZona[$id],
            'total'       => count($incluidas[$id]),
        ]])->all();
    }

    /** @return array<string, array{titulo: string, filas: list<FilaMatriz>}> */
    public function grupos(): array
    {
        $grupos = [];

        foreach (Registro::GRUPOS as $clave => $grupo) {
            $entradas = Registro::deGrupo($clave);

            if ($entradas === []) {
                continue;
            }

            $grupos[$clave] = [
                'titulo' => $grupo['titulo'],
                'filas'  => array_values(array_map(
                    fn($entradaClave) => $this->fila($entradaClave),
                    array_keys($entradas)
                )),
            ];
        }

        return $grupos;
    }

    /**
     * Una sola fila, por clave. grupos() ya resuelve todas para pintar la
     * página de zona entera; esto es la misma resolución cuando solo hace
     * falta una -el caso de proximoPaso(), que no necesita el resto-.
     */
    public function filaDeClave(string $clave): FilaMatriz
    {
        return $this->fila($clave);
    }

    /**
     * «Lo siguiente que toca hacer»: la matriz que el usuario tocó por
     * última vez y la primera que todavía no ha terminado, cada una en su
     * zona. Alimenta el panel de arriba del dashboard operativo.
     *
     * Dos preguntas distintas -"¿por dónde sigo?" y "¿qué no he ni
     * empezado?"- que casi siempre señalan a matrices distintas. Cuando
     * coinciden -lo normal si se trabaja en el orden del registro- se
     * fusionan en una sola entrada para no repetir la misma tarjeta dos
     * veces.
     *
     * $progreso se recibe ya calculado -progresoDe($zonas)- en vez de
     * volver a pedirlo aquí: el dashboard ya lo necesita para las tarjetas
     * de zona de más abajo, y pedirlo dos veces duplicaría sus consultas
     * sin ganar nada.
     *
     * Coste fijo, no por zona: como mucho una consulta por cada uno de los
     * diez modelos validables para "última tocada", y como mucho dos
     * instancias de EstadoZona -coste fijo cada una, ver su constructor-
     * para resolver la fila completa de "última" y de "siguiente". El
     * número de zonas no multiplica el número de consultas, mismo
     * principio que progresoDe().
     *
     * @param  Collection<int, Zona>  $zonas
     * @param  array<int, array{hechas: int, total: int}>  $progreso  de progresoDe($zonas)
     * @param  ?array<int, array{hechas: int, total: int}>  $producto  de EstadoProducto::progresoDe($zonas); con él, el
     *         consejo cuenta también Producto, que se propone cuando ya no queda nada de Diagnóstico
     * @return array{ultima: ?array{zona: Zona, fila: FilaMatriz}, siguiente: ?array{zona: Zona, fila: FilaMatriz}, fusionado: bool}
     */
    public static function proximoPaso(User $usuario, Collection $zonas, array $progreso, ?array $producto = null): array
    {
        if ($zonas->isEmpty()) {
            return ['ultima' => null, 'siguiente' => null, 'fusionado' => false];
        }

        $ultima    = self::ultimaTocadaPor($usuario, $zonas, conProducto: $producto !== null);
        $siguiente = self::siguientePendiente($usuario, $zonas, $progreso);

        if ($siguiente === null && $producto !== null) {
            $siguiente = EstadoProducto::siguientePendiente($usuario, $zonas, $producto);
        }

        $fusionado = $ultima !== null
            && $siguiente !== null
            && $ultima['zona']->id === $siguiente['zona']->id
            && $ultima['fila']->clave === $siguiente['fila']->clave;

        return [
            'ultima'    => $ultima,
            'siguiente' => $fusionado ? null : $siguiente,
            'fusionado' => $fusionado,
        ];
    }

    /**
     * La matriz validable con el updated_at más reciente entre las que este
     * usuario guardó él mismo (user_id), dentro de sus zonas.
     *
     * Fiable para las ocho matrices de tipo 'matriz': EvaluacionZonaController
     * ::update() fija user_id y toca updated_at en cada guardado, borrador o
     * confirmado, sin excepción -ver su Step 96-. NO es igual de fiable para
     * 'actores' e 'sitios': sus tablas de configuración solo fijan user_id
     * al validar, reabrir, o -en Frecuentación- guardar la Superficie
     * Territorial, nunca por el simple alta/edición/borrado de una fila
     * mientras la lista sigue en borrador sin validar nunca; y las filas de
     * detalle (Involucrado, SitioFrecuentacion) no tienen columna user_id en
     * absoluto. Es una limitación conocida -documentada en el plan, no un
     * bug- y no la ensancha ninguna consulta de más: si no hay user_id que
     * mirar, esa matriz simplemente no compite por "última tocada".
     */
    private static function ultimaTocadaPor(User $usuario, Collection $zonas, bool $conProducto): ?array
    {
        $idsZonas   = $zonas->pluck('id');
        $zonasPorId = $zonas->keyBy('id');

        $mejorClave = null;
        $mejorZona  = null;
        $mejorFecha = null;

        foreach (Registro::matrices() as $clave => $entrada) {
            if (! ($usuario->organizacion?->incluye($clave) ?? true)) {
                continue;
            }
            $modelo = $entrada['modelo'];

            $fila = $modelo::where('user_id', $usuario->id)
                ->whereIn('zona_id', $idsZonas)
                ->whereNotNull('updated_at')
                ->orderByDesc('updated_at')
                ->first(['zona_id', 'updated_at']);

            if ($fila === null) {
                continue;
            }

            if ($mejorFecha === null || $fila->updated_at->gt($mejorFecha)) {
                $mejorClave = $clave;
                $mejorZona  = $zonasPorId[$fila->zona_id];
                $mejorFecha = $fila->updated_at;
            }
        }

        $deProducto = $conProducto ? EstadoProducto::ultimaTocadaPor($usuario, $zonas) : null;

        if ($deProducto !== null && ($mejorFecha === null || $deProducto->updated_at->gt($mejorFecha))) {
            $zona = $zonasPorId[$deProducto->zona_id];

            return ['zona' => $zona, 'fila' => (new EstadoProducto($zona, $usuario))->fila($deProducto->matriz)];
        }

        if ($mejorClave === null) {
            return null;
        }

        $estado = new self($mejorZona, $usuario);

        return ['zona' => $mejorZona, 'fila' => $estado->filaDeClave($mejorClave)];
    }

    /**
     * La primera matriz validable, en el orden de declaración del registro,
     * que no está validada -explorando las zonas en el orden recibido y
     * deteniéndose en la primera que tenga algo pendiente-.
     *
     * $progreso -de coste fijo, ya calculado por el dashboard- decide SOLO
     * por qué zona empezar; resolver la fila en sí -con su nombre, su
     * detalle y su enlace- solo cuesta una instancia de EstadoZona, y como
     * mucho una, no una por zona.
     */
    private static function siguientePendiente(User $usuario, Collection $zonas, array $progreso): ?array
    {
        foreach ($zonas as $zona) {
            $p = $progreso[$zona->id] ?? null;

            if ($p === null || $p['hechas'] >= $p['total']) {
                continue;
            }

            $estado = new self($zona, $usuario);

            foreach (Registro::matrices() as $clave => $entrada) {
                $fila = $estado->filaDeClave($clave);

                if (! in_array($fila->estado, ['validada', 'no_incluida'], true)) {
                    return ['zona' => $zona, 'fila' => $fila];
                }
            }
        }

        return null;
    }

    private function fila(string $clave): FilaMatriz
    {
        $entrada = Registro::ENTRADAS[$clave];

        if (! $this->zona->incluye($clave)) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'no_incluida',
                detalle: $entrada['sirve'],
                url:     null,
                accion:  null,
            );
        }

        return match ($entrada['tipo']) {
            'inventario' => $this->filaInventario($clave, $entrada),
            'resultado'  => $this->filaResultado($clave, $entrada),
            'actores'    => $this->filaActores($clave, $entrada),
            'sitios'     => $this->filaSitios($clave, $entrada),
            default      => $this->filaMatriz($clave, $entrada),
        };
    }

    private function filaInventario(string $clave, array $entrada): FilaMatriz
    {
        $cuantos = $this->zona->inventarios()->count();

        // El admin gestiona el inventario como uno más -crea, edita y borra
        // recursos- desde que PerteneceAZona dejó de restringirlo a métodos
        // seguros: 'Abrir' es cierto para los tres roles.
        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'sin_estado',
            detalle: $cuantos === 1 ? '1 recurso registrado' : "{$cuantos} recursos registrados",
            url:     route($entrada['rutas']['editar'], $this->zona->id),
            accion:  'Abrir',
        );
    }

    /**
     * Un resultado derivado no se rellena: o está disponible porque sus
     * dependencias están validadas, o está bloqueado y dice cuáles faltan.
     */
    private function filaResultado(string $clave, array $entrada): FilaMatriz
    {
        $faltan = array_filter(
            $entrada['depende_de'],
            fn(string $dep) => ($this->evaluaciones[$dep] ?? null)?->estado !== 'confirmado'
        );

        if ($faltan !== []) {
            $nombres = array_map(
                fn(string $dep) => Registro::ENTRADAS[$dep]['nombre'],
                $faltan
            );

            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'bloqueada',
                detalle: 'Se desbloquea al validar: ' . implode(' y ', $nombres),
                url:     null,
                accion:  null,
            );
        }

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'validada',
            detalle: 'Disponible',
            url:     route($entrada['rutas']['ver'], $this->zona->id),
            accion:  'Ver',
        );
    }

    private function filaMatriz(string $clave, array $entrada): FilaMatriz
    {
        $evaluacion = $this->evaluaciones[$clave];

        if ($evaluacion === null) {
            // El admin rellena formularios como el equipo desde que el
            // middleware dejó de restringirlo (Tarea 1): la misma acción de
            // "Empezar" para los tres roles.
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'sin_empezar',
                detalle: "{$entrada['criterios']} criterios · sin empezar",
                url:     route($entrada['rutas']['editar'], $this->zona->id),
                accion:  'Empezar',
            );
        }

        $validada = $evaluacion->estado === 'confirmado';
        $firma    = self::firma($evaluacion);

        if ($validada) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'validada',
                detalle: 'Validada' . $firma,
                url:     route($entrada['rutas']['ver'], $this->zona->id),
                accion:  'Ver',
            );
        }

        $avance      = self::avanceDe($clave, $evaluacion);

        // Validar exige la matriz entera: confirmarla a medias la rechaza la
        // validación del controlador. Antes del guardado parcial un borrador
        // siempre estaba completo y no había diferencia; ahora ofrecer «lista
        // para validar» sobre 3 de 34 manda al jefe a un formulario que le
        // devolverá errores.
        $completa = self::completa($avance);

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'borrador',
            detalle: "Borrador · {$avance['respondidos']} de {$avance['total']} respondidos" . $firma,
            // El admin sigue editando un borrador aunque esté completo -antes
            // se le mandaba a 'ver' como si ya no pudiera tocarlo, que era
            // falso: solo una matriz VALIDADA le queda cerrada, y esa rama
            // vive arriba-.
            url:     route($entrada['rutas']['editar'], $this->zona->id),
            accion:  'Continuar',
            puedeValidar:    $completa && $this->usuario->esJefe(),
            avisoValidacion: $this->avisoValidacion($clave, $completa),
        );
    }

    private function avisoValidacion(string $clave, bool $completa): ?string
    {
        $solicitud = $this->solicitudes->get($clave);

        return self::textoDeSolicitud($this->usuario, $solicitud !== null, $solicitud?->user?->name)
            ?? ($completa && $this->usuario->esEquipo() ? self::PIDE_VALIDAR : null);
    }

    /** Lo que dice una fila cuando ya hay una solicitud abierta. */
    public static function textoDeSolicitud(User $usuario, bool $abierta, ?string $quien): ?string
    {
        return match (true) {
            ! $abierta          => null,
            $usuario->esJefe()  => ($quien ?? 'El equipo') . ' pide que la valides',
            default             => 'Validación pedida',
        };
    }

    /**
     * Una lista de actores no tiene denominador fijo: son «cinco actores, dos a
     * medias», no «21 de 34 respondidos». Por eso no reutiliza filaMatriz().
     *
     * El modelo de la entrada es la configuración por zona —la que lleva el
     * estado—, no la de cada actor.
     */
    private function filaActores(string $clave, array $entrada): FilaMatriz
    {
        $config  = $this->evaluaciones[$clave];

        $cuantos  = $this->zona->involucrados()->count();
        $validada = $config?->estado === 'confirmado';
        $firma    = $config ? self::firma($config) : '';

        // El estado de la configuración manda sobre el recuento de actores,
        // igual que en las hermanas: filaMatriz() decide por $evaluacion, no
        // por cuántas respuestas tiene. Comprobar 'sin actores' antes que
        // 'validada' dejaba una fila «sin empezar» mientras validadas() y
        // progresoDe() ya la contaban como hecha, con cabecera y fila en
        // contradicción. Una configuración confirmada con cero actores no
        // debería poder existir —la validación de la tarea 3 va a exigir al
        // menos un actor—, así que si este caso aparece aquí es una
        // inconsistencia de datos, no un estado normal que haya que diseñar.
        if ($validada) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'validada',
                detalle: "Validada · {$cuantos} actores" . $firma,
                url:     route($entrada['rutas']['ver'], $this->zona->id),
                accion:  'Ver',
            );
        }

        // Sin configuración Y sin actores no la ha tocado nadie. Con
        // configuración, aunque no haya ni un actor, es un borrador: es lo
        // que cuentan desglose() y progresoDe(), que deciden por la fila de
        // configuración y no por el recuento. Comprobar 'sin actores' antes
        // que la existencia de la configuración dejaba la fila en «sin
        // empezar» mientras el panel lateral ya decía «1 en borrador» —el
        // mismo desajuste que el bloque de arriba arregla para 'validada',
        // razonado entonces solo para el caso confirmado—.
        if ($cuantos === 0 && $config === null) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'sin_empezar',
                detalle: 'Todavía sin actores registrados',
                url:     route($entrada['rutas']['editar'], $this->zona->id),
                accion:  'Empezar',
            );
        }

        $incompletos = $this->zona->involucrados()->incompletos()->count();

        // Una lista vacía no está «completa», está vacía. Sin este caso,
        // $incompletos === 0 se cumple por vacuidad: la fila diría «0
        // actores, todos completos» y además ofrecería validar, que
        // InvolucradosController::validar() rechaza sin al menos un actor.
        // Es el desajuste entre lo que se ofrece y lo que el controlador
        // acepta que filaMatriz() ya documenta evitar.
        $lista = $cuantos > 0 && $incompletos === 0;

        $detalle = match (true) {
            $cuantos === 0     => 'Borrador · todavía sin actores registrados',
            $incompletos === 0 => "Borrador · {$cuantos} actores, todos completos",
            default            => "Borrador · {$cuantos} actores, {$incompletos} sin completar",
        };

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'borrador',
            detalle: $detalle . $firma,
            // Mismo trato que filaMatriz(): el admin edita un borrador de
            // actores como el equipo, esté completo o no.
            url:     route($entrada['rutas']['editar'], $this->zona->id),
            accion:  'Continuar',
            puedeValidar:    $lista && $this->usuario->esJefe(),
            avisoValidacion: $this->avisoValidacion($clave, $lista),
        );
    }

    /**
     * Una lista de sitios no tiene denominador fijo, igual que la de
     * actores, pero con una condición de más: la Superficie Territorial (ST)
     * es un escalar de la ZONA, no de cada sitio, y sin ella ningún ÍETP
     * existe aunque todos los sitios tengan su DET respondido. Por eso no
     * reutiliza filaActores(): esa rama no sabe nada de un segundo dato de
     * completitud aparte de la lista.
     *
     * El modelo de la entrada es FrecuentacionConfig -la configuración por
     * zona, que lleva el estado Y la ST-, no el de cada sitio.
     *
     * El estado de la configuración manda sobre el recuento de sitios, igual
     * que en filaActores(): comprobar "sin sitios" antes que "validada"
     * dejaría una fila «sin empezar» mientras validadas() y progresoDe() ya
     * la cuentan como hecha, con cabecera y fila en contradicción -mismo
     * motivo, documentado en el docblock de filaActores()-.
     */
    private function filaSitios(string $clave, array $entrada): FilaMatriz
    {
        $config = $this->evaluaciones[$clave];

        $cuantos  = $this->zona->frecuentacionSitios()->count();
        $validada = $config?->estado === 'confirmado';
        $firma    = $config ? self::firma($config) : '';

        if ($validada) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'validada',
                detalle: "Validada · {$cuantos} sitios" . $firma,
                url:     route($entrada['rutas']['ver'], $this->zona->id),
                accion:  'Ver',
            );
        }

        // Mismo orden que en filaActores(): sin configuración Y sin sitios no
        // la ha tocado nadie; con configuración, aunque no haya ni un sitio,
        // es un borrador. Guardar la Superficie Territorial antes de dar de
        // alta ningún sitio crea justo esa fila -guardarSt() hace un
        // updateOrCreate sin fijar `estado`, que la migración deja en
        // 'borrador'-, y con el orden viejo el panel lateral decía «1 en
        // borrador» mientras esta fila, al lado, se pintaba de «sin empezar».
        if ($cuantos === 0 && $config === null) {
            return new FilaMatriz(
                clave:   $clave,
                nombre:  $entrada['nombre'],
                icono:   $entrada['icono'],
                estado:  'sin_empezar',
                detalle: 'Todavía sin sitios registrados',
                url:     route($entrada['rutas']['editar'], $this->zona->id),
                accion:  'Empezar',
            );
        }

        $incompletos = $this->zona->frecuentacionSitios()->incompletos()->count();
        $stDefinida  = ($config?->st ?? null) !== null && $config->st > 0;

        // Dos motivos de bloqueo, no uno: sitios sin DET, y una ST sin
        // definir o en cero. Son causas distintas -una es "faltan datos de
        // sitio", la otra "falta un dato de la zona"- y conviene que el
        // detalle las distinga en vez de fundirlas en una frase que no dice
        // cuál de las dos hace falta resolver.
        //
        // La lista vacía va primero: con cero sitios, $incompletos === 0 se
        // cumple por vacuidad, así que sin esta rama la fila diría «0 sitios
        // completos» y, con la ST ya guardada, ofrecería validar —que
        // FrecuentacionController::validar() rechaza sin al menos un sitio—.
        $detalle = match (true) {
            $cuantos === 0                   => 'Borrador · todavía sin sitios registrados',
            $incompletos > 0 && ! $stDefinida => "Borrador · {$cuantos} sitios, {$incompletos} sin DET, falta la Superficie Territorial",
            $incompletos > 0                  => "Borrador · {$cuantos} sitios, {$incompletos} sin DET",
            ! $stDefinida                      => "Borrador · {$cuantos} sitios completos, falta la Superficie Territorial",
            default                            => "Borrador · {$cuantos} sitios, todos completos",
        };

        $listaCompleta = $cuantos > 0 && $incompletos === 0 && $stDefinida;

        return new FilaMatriz(
            clave:   $clave,
            nombre:  $entrada['nombre'],
            icono:   $entrada['icono'],
            estado:  'borrador',
            detalle: $detalle . $firma,
            url:     route($entrada['rutas']['editar'], $this->zona->id),
            accion:  'Continuar',
            puedeValidar:    $listaCompleta && $this->usuario->esJefe(),
            avisoValidacion: $this->avisoValidacion($clave, $listaCompleta),
        );
    }

    /**
     * Criterios respondidos de una evaluación.
     *
     * Cuenta las columnas de criterio que no están en null, filtrando
     * getAttributes() en vez de mantener una lista de campos propia: el
     * registro sabe cuántos criterios tiene cada matriz, pero no cuáles, y
     * repetir esa lista aquí sería una segunda fuente de verdad que se
     * desincroniza sola.
     *
     * Pública y estática porque la usan dos consumidores que no comparten
     * instancia: la ficha de la zona y las pestañas de cada matriz. Si cada
     * uno contara por su cuenta, habría dos respuestas a la misma pregunta y
     * el «21 de 34» de un sitio no coincidiría con el del otro.
     */
    public static function criteriosRespondidos(Model $evaluacion): int
    {
        return count(array_filter(
            $evaluacion->getAttributes(),
            fn($valor, string $columna) => $valor !== null && self::esColumnaDeCriterio($columna),
            ARRAY_FILTER_USE_BOTH
        ));
    }

    /**
     * Potencialidad solo cuenta los campos que el jefe dejó activos; las demás,
     * todos sus criterios.
     *
     * @return array{respondidos: int, total: int}
     */
    public static function avanceDe(string $clave, Model $evaluacion): array
    {
        $activos = $clave === 'potencialidad'
            ? PotencialidadCamposActivos::where('zona_id', $evaluacion->zona_id)->first()?->campos_activos
            : null;

        return $activos === null
            ? ['respondidos' => self::criteriosRespondidos($evaluacion), 'total' => Registro::ENTRADAS[$clave]['criterios']]
            : ['respondidos' => self::criteriosRespondidosDe($evaluacion, $activos), 'total' => count($activos)];
    }

    /** @param array{respondidos: int, total: int} $avance */
    public static function completa(array $avance): bool
    {
        return $avance['total'] > 0 && $avance['respondidos'] === $avance['total'];
    }

    /**
     * Cuántos de los campos dados están respondidos en esta evaluación.
     *
     * Mismo criterio que criteriosRespondidos(), pero sobre un subconjunto
     * de columnas que YA se conoce de antemano -los campos de un bloque, no
     * toda la matriz-, así que no hace falta inferirlo por nombre con
     * esColumnaDeCriterio(). Existe para no repetir el mismo array_filter en
     * cada una de las vistas que pintan <x-barra-lateral-formulario>.
     *
     * @param  list<string>  $campos
     */
    public static function criteriosRespondidosDe(Model $evaluacion, array $campos): int
    {
        return count(array_filter(
            $campos,
            fn(string $campo) => $evaluacion->$campo !== null
        ));
    }

    /**
     * ¿Es esta columna un criterio del instrumento, y no control ni cálculo?
     *
     * Es una heurística por nombre, y los nombres no siguen un patrón único
     * entre matrices: FIT guarda `fit_rtt`, `media_rtt` y `fit`; Percepción
     * guarda `pond_ds`; Potencialidad guarda `val_afluencia`. Un criterio de
     * verdad excluido, o una columna calculada colada, cambian el «21 de 34»
     * sin romper nada visible.
     *
     * Por eso es pública: EstadoZonaTest la recorre contra el esquema real de
     * las seis tablas y exige que el número de columnas que sobreviven sea
     * exactamente el que declara el registro. Sin esa comprobación, esta lista
     * sería una suposición —y en esta misma rama ya hubo un filtro por prefijo
     * que capturaba 0 de 16 columnas sin que nada lo detectara.
     */
    public static function esColumnaDeCriterio(string $columna): bool
    {
        $control = ['id', 'zona_id', 'user_id', 'estado', 'created_at', 'updated_at'];

        if (in_array($columna, $control, true)) {
            return false;
        }

        // Los totales de FIT y FET se llaman como la propia matriz.
        if ($columna === 'fit' || $columna === 'fet') {
            return false;
        }

        // Medias, ponderados y totales, con los nombres que usa cada matriz.
        foreach (['media_', 'pond_', 'val_', 'fit_', 'fet_'] as $prefijo) {
            if (str_starts_with($columna, $prefijo)) {
                return false;
            }
        }

        foreach (['_promedio', '_total'] as $sufijo) {
            if (str_ends_with($columna, $sufijo)) {
                return false;
            }
        }

        // Percepción guarda además un campo de texto libre que no se puntúa.
        return $columna !== 'acciones_mejora';
    }

    /** «— Ana Pérez, hace 2 días». Se guarda desde siempre y no se enseñaba. */
    public static function firma(Model $evaluacion): string
    {
        $quien   = $evaluacion->user?->name;
        $cuando  = $evaluacion->updated_at?->diffForHumans();

        return match (true) {
            $quien !== null && $cuando !== null => " — {$quien}, {$cuando}",
            $cuando !== null                    => " — {$cuando}",
            default                             => '',
        };
    }
}
