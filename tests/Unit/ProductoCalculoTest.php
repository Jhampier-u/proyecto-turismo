<?php

namespace Tests\Unit;

use App\Matrices\Producto\Bcg;
use App\Matrices\Producto\Catalogo;
use App\Matrices\Producto\Escala;
use App\Matrices\Producto\Oportunidades;
use App\Matrices\Producto\Pronostico;
use App\Matrices\Producto\Resultado;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los cálculos de Producto contra las cifras que dan los Excel originales
 * (Documentación/Producto) con sus propias respuestas de ejemplo.
 */
class ProductoCalculoTest extends TestCase
{
    /** Las respuestas en el orden en que aparecen los criterios. */
    private function puntuar(string $clave, array $respuestas): Resultado
    {
        $instrumento = Catalogo::instrumento($clave);
        $campos      = array_keys($instrumento->items());
        $this->assertCount(count($campos), $respuestas, "{$clave}: el ejemplo no tiene tantas respuestas como criterios.");

        return $instrumento->resultado(array_combine($campos, $respuestas));
    }

    /** Todos los criterios de cada categoría con el mismo valor. */
    private function porCategoria(string $clave, array $valores): Resultado
    {
        $respuestas = [];
        foreach (array_values(Catalogo::instrumento($clave)->categorias()) as $i => $categoria) {
            array_push($respuestas, ...array_fill(0, count($categoria['items']), $valores[$i]));
        }

        return $this->puntuar($clave, $respuestas);
    }

    private function cifras(Resultado $resultado): array
    {
        return array_map(fn($bloque) => $bloque->veredicto->cifra, $resultado->bloques);
    }

    public function test_autenticidad_satisfaccion_y_lealtad(): void
    {
        $r = $this->puntuar('autenticidad', [
            1, 1, 3, 2, 1, 3, 2, 1,
            2, 1, 2, 3, 1, 2, 3, 3, 2, 1, 2, 3, 3,
            3, 2, 3, 1, 2, 2,
        ]);

        $this->assertSame(['58.7 %', '75.6 %', '72.2 %'], $this->cifras($r));
        $this->assertSame('Cumplimiento medio', $r->bloques[0]->veredicto->lectura);
        $this->assertSame('Cumplimiento alto', $r->bloques[1]->veredicto->lectura);
        // Sin nota conjunta: el instrumento no la define.
        $this->assertNull($r->resumen()->lectura);
        $this->assertSame('neutro', $r->resumen()->tono);
    }

    public function test_experiencia(): void
    {
        $r = $this->puntuar('experiencia', [1, 3, 2, 3, 1, 1, 3, 3, 2, 3, 1, 2, 1, 1, 2, 1, 1, 1, 1, 2, 1, 2, 3, 3]);

        $this->assertEqualsWithDelta(1.8375 / 3 * 100, (float) $this->cifras($r)[0], 0.06);
    }

    /** El Excel saca la media de la categoría N con una respuesta equivocada: 1.75 de cifra propia, 1.25 real. */
    public function test_gestion_publica(): void
    {
        $r = $this->puntuar('gestion_publica', [3, 1, 2, 1, 3, 2, 2, 2, 1, 2, 1, 2, 2, 3, 1, 1, 1, 2, 1, 1, 3, 1, 2, 2]);

        $esperado = (1.75 * .15 + 7 / 3 * .15 + 1.75 * .2 + 1.25 * .2 + 1.8 * .3) / 3 * 100;
        $this->assertEqualsWithDelta($esperado, (float) $this->cifras($r)[0], 0.06);
    }

    public function test_economia_social(): void
    {
        $r = $this->puntuar('economia_social', [
            1, 2, 1, 2, 3, 1, 2, 1, 1, 2, 1, 2, 1, 3, 1, 2, 1, 1, 2, 1, 2, 1,
            2, 3, 3, 2, 2, 1, 3, 2, 2, 1, 2, 2, 2, 1, 3, 2, 2, 3, 1, 2, 1, 2, 2,
        ]);

        $this->assertSame(['51.6 %', '67.3 %'], $this->cifras($r));
    }

    public function test_indicadores_de_sostenibilidad(): void
    {
        $fase1 = [1, 1, 4, 1, 1, 3, 1, 4, 5, 1, 1, 3, 3];
        $fase2 = [
            4, 3, 3, 4, 5, 2, 4, 2, 1, 4, 3, 4, 5, 1, 4,
            2, 4, 2, 5, 2, 3, 2, 1, 2, 1, 2, 1, 2, 5, 2,
            1, 2, 3, 1, 5, 1, 2, 1, 1, 1, 4, 1,
        ];
        $r = $this->puntuar('indicadores', [...$fase1, ...$fase2]);

        $this->assertSame(['47 %', '50.8 %'], $this->cifras($r));
        $this->assertSame('No alcanza el mínimo del 50 %', $r->bloques[0]->veredicto->lectura);
        $this->assertNotNull($r->bloques[0]->explicacion, 'Con la fase uno sin superar hay que decirlo.');
        $this->assertSame('Alcanza el mínimo del 50 %', $r->bloques[1]->veredicto->lectura);
    }

    #[DataProvider('todasLasEscalas')]
    public function test_todo_al_maximo_da_el_maximo_y_todo_al_minimo_el_minimo(string $clave): void
    {
        $instrumento = Catalogo::instrumento($clave);
        $n           = count($instrumento->items());

        $this->assertEqualsWithDelta(count($instrumento->partes), array_sum(array_column($instrumento->categorias(), 'peso')), 0.0001, 'Los pesos de cada hoja suman 1.');

        foreach ($this->puntuar($clave, array_fill(0, $n, $instrumento->maximo()))->bloques as $bloque) {
            foreach ($bloque->barras as $barra) {
                $this->assertEqualsWithDelta(1.0, $barra['proporcion'], 0.0001);
            }
            $this->assertCount(count($bloque->barras), $bloque->filas, 'Se enseñan todas las categorías.');
        }

        $this->assertNotEmpty($this->puntuar($clave, array_fill(0, $n, min(array_keys($instrumento->niveles))))->bloques);
    }

    public static function todasLasEscalas(): array
    {
        return collect(array_keys(Catalogo::ENTRADAS))
            ->filter(fn($clave) => Catalogo::instrumento($clave) instanceof Escala)
            ->mapWithKeys(fn($clave) => [$clave => [$clave]])->all();
    }

    #[DataProvider('rangosMier')]
    public function test_mier_t_cinco_es_muy_alto(int $nivel, string $lectura, string $tono): void
    {
        $n = count(Catalogo::instrumento('mier_t')->items());
        $v = $this->puntuar('mier_t', array_fill(0, $n, $nivel))->resumen();

        $this->assertSame([$lectura, $tono], [$v->lectura, $v->tono]);
    }

    public static function rangosMier(): array
    {
        return [
            [5, 'Recurso consolidado', 'bueno'],
            [4, 'Recurso competitivo', 'bueno'],
            [3, 'Recurso en desarrollo', 'medio'],
            [2, 'Recurso con limitaciones significativas', 'bajo'],
            [1, 'Recurso no apto para turismo', 'bajo'],
        ];
    }

    #[DataProvider('rangosCompetitividad')]
    public function test_competitividad_corta_donde_la_formula(int $nivel, string $lectura): void
    {
        $n = count(Catalogo::instrumento('competitividad')->items());
        $this->assertSame($lectura, $this->puntuar('competitividad', array_fill(0, $n, $nivel))->resumen()->lectura);
    }

    public static function rangosCompetitividad(): array
    {
        return [
            [5, 'Destino competitivo óptimo'],
            [4, 'Destino altamente competitivo'],
            [3, 'Competitividad moderada'],
            [2, 'Baja competitividad'],
            [1, 'Baja competitividad'],
            [0, 'Destino no competitivo'],
        ];
    }

    public function test_porter_mas_presion_es_peor(): void
    {
        $lecturas = fn(array $v) => [$this->porCategoria('porter', $v)->resumen()->cifra, $this->porCategoria('porter', $v)->resumen()->tono];

        $this->assertSame(['2.00 / 5', 'bueno'], $lecturas([2, 2, 2, 2, 2]));
        $this->assertSame(['3.40 / 5', 'medio'], $lecturas([5, 4, 3, 3, 2]));
        $this->assertSame(['3.60 / 5', 'bajo'], $lecturas([5, 4, 3, 3, 3]));
    }

    public function test_ciclo_de_vida_gana_la_etapa_mas_alta(): void
    {
        $r = $this->porCategoria('ciclo_vida', [1, 2, 3, 4, 3, 2, 1]);
        $this->assertSame('Consolidación · 4.00 / 5', $r->resumen()->cifra);
        $this->assertSame('Destino consolidado', $r->resumen()->lectura);
        $this->assertNull($r->bloques[0]->explicacion);

        // La que la fórmula del Excel no contemplaba.
        $this->assertSame('Destino en declive', $this->porCategoria('ciclo_vida', [1, 1, 1, 1, 1, 1, 5])->resumen()->lectura);

        $empate = $this->porCategoria('ciclo_vida', [1, 4, 4, 1, 1, 1, 1]);
        $this->assertSame('Destino en desarrollo inicial', $empate->resumen()->lectura);
        $this->assertStringContainsString('Implicación y Desarrollo', $empate->bloques[0]->explicacion);
    }

    public function test_recorrido_clasifica_cada_etapa(): void
    {
        $r = $this->porCategoria('recorrido_cliente', [1, 2, 3, 4, 5, 5]);

        $this->assertSame(['Baja', 'Baja', 'Media', 'Media', 'Alta', 'Alta'], array_column($r->bloques[0]->filas, 2));
        $this->assertSame(['Alta', 'Alta', 'Media', 'Media', 'Baja', 'Baja'], array_column($r->bloques[0]->filas, 3));
        $this->assertStringContainsString('Descubrimiento', $r->bloques[0]->explicacion);
    }

    public function test_bcg(): void
    {
        $this->assertSame('Estrella', Bcg::clasificar(0.11, 1.1));
        $this->assertSame('Enigma', Bcg::clasificar(0.11, 1.0));
        $this->assertSame('Vaca', Bcg::clasificar(0.10, 1.1));
        $this->assertSame('Perro', Bcg::clasificar(-0.2, 0.3));

        $r = Catalogo::instrumento('bcg')->resultado(['productos' => [
            ['nombre' => 'Hospedaje', 'propias' => '300', 'lider' => '200', 'sector_actual' => '1200', 'sector_anterior' => '1000'],
            ['nombre' => 'Restaurante', 'propias' => '100', 'lider' => '200', 'sector_actual' => '1050', 'sector_anterior' => '1000'],
        ]]);

        $this->assertSame(['Hospedaje', '75.0 %', '20.0 %', '1.50', 'Estrella', 'Invertir o crecer'], $r->bloques[0]->filas[0]);
        $this->assertSame('2 productos · 1 estrella, 1 perro', $r->resumen()->texto());
    }

    /** Con todas las ventas a cero no hay reparto que calcular, pero tampoco un error. */
    public function test_bcg_sin_ventas(): void
    {
        $r = Catalogo::instrumento('bcg')->resultado(['productos' => [
            ['nombre' => 'Nuevo', 'propias' => '0', 'lider' => '200', 'sector_actual' => '0', 'sector_anterior' => '1000'],
        ]]);

        $this->assertSame('—', $r->bloques[0]->filas[0][1]);
    }

    public function test_ansoff(): void
    {
        $fila = fn($m, $p) => ['nombre' => 'X', 'expectativa' => 'fuerte', 'mercado' => $m, 'producto' => $p];
        $r    = Catalogo::instrumento('ansoff')->resultado(['productos' => [
            $fila('existente', 'existente'), $fila('nuevo', 'existente'), $fila('existente', 'nuevo'), $fila('nuevo', 'nuevo'), $fila('nuevo', 'nuevo'),
        ]]);

        $this->assertSame(
            ['Penetración de mercado', 'Desarrollo de mercado', 'Desarrollo de producto', 'Diversificación', 'Diversificación'],
            array_column($r->bloques[0]->filas, 4)
        );
        $this->assertSame('Predomina diversificación', $r->resumen()->lectura);
    }

    public function test_oportunidades_ordena_por_prioridad(): void
    {
        $fila = fn($n, $i, $p) => ['nombre' => $n, 'descripcion' => 'd', 'impacto' => (string) $i, 'probabilidad' => (string) $p, 'observacion' => null];
        $r    = Catalogo::instrumento('oportunidades')->resultado(['oportunidades' => [$fila('A', 1, 3), $fila('B', 3, 3), $fila('C', 3, 1)]]);

        $this->assertSame(['B', 'A', 'C'], array_column($r->bloques[0]->filas, 0));
        $this->assertSame(['Oportunidad prioritaria', 'Oportunidad menor', 'Oportunidad latente'], array_column($r->bloques[0]->filas, 5));
        $this->assertSame('1 prioritaria', $r->resumen()->lectura);
        $this->assertCount(3, Oportunidades::RESULTADOS);
    }

    private const LICTUR = [
        'ene' => [1953, 1627, 2092, 2139, 2340], 'feb' => [2604, 2730, 2772, 2562, 3214], 'mar' => [2558, 2412, 2744, 2372, 3222],
        'abr' => [3465, 3240, 3105, 3280, 3788], 'may' => [3162, 3504, 3355, 3656, 3788], 'jun' => [2804, 2847, 3144, 3244, 2888],
        'jul' => [4092, 3348, 4169, 3441, 4232], 'ago' => [3079, 3247, 3502, 3446, 3248], 'sep' => [3703, 3501, 3594, 3785, 3838],
        'oct' => [3982, 3917, 4168, 3997, 4024], 'nov' => [3538, 3496, 3584, 3435, 3498], 'dic' => [1628, 1953, 1767, 2139, 2543],
    ];

    private function historico(array $datos): array
    {
        return array_map(fn(array $fila) => array_combine(['a1', 'a2', 'a3', 'a4', 'a5'], $fila), $datos);
    }

    public function test_pronostico_con_el_ejemplo_del_hotel(): void
    {
        $p = Pronostico::proyectar($this->historico(self::LICTUR));

        $this->assertEqualsWithDelta(36568 / 12, $p['medias']['a1'], 0.001);
        $this->assertEqualsWithDelta(12.0, array_sum($p['indices']), 0.0001, 'Los índices de un año suman doce meses.');
        // La serie sube de 36 568 a 40 623: algo más del 2 % al año.
        $this->assertGreaterThan(0.02, $p['tasa']);
        $this->assertLessThan(0.035, $p['tasa']);
        $this->assertEqualsWithDelta($p['ajustadas']['a5'] * (1 + $p['tasa']), $p['siguiente'], 0.0001);

        $r = Catalogo::instrumento('pronostico')->resultado([
            'datos'     => ['nombre' => 'Hotel', 'primer_ano' => '2017', 'capacidad' => '150', 'objetivo' => '75'],
            'historico' => $this->historico(self::LICTUR),
        ]);
        $this->assertSame('Pronóstico 2022', $r->bloques[0]->titulo);
        // 150 × 365 / 12 × 75 %
        $this->assertSame("3\u{00A0}421.9", $r->bloques[0]->filas[2][1]);
        $this->assertSame('75.0 %', $r->bloques[0]->filas[2][2]);
        $this->assertSame(['2017', '2018', '2019', '2020', '2021'], array_column($r->bloques[1]->filas, 0));
    }

    public function test_pronostico_exacto_con_un_crecimiento_conocido(): void
    {
        // Doce meses iguales que crecen un 10 % cada año.
        $p = Pronostico::proyectar($this->historico(array_fill_keys(array_keys(Pronostico::MESES), [100, 110, 121, 133.1, 146.41])));

        $this->assertEqualsWithDelta(0.10, $p['tasa'], 0.00001);
        $this->assertEqualsWithDelta(161.051, $p['siguiente'], 0.001);
    }

    public function test_pronostico_con_meses_y_anios_a_cero(): void
    {
        $datos        = self::LICTUR;
        $datos['ene'] = [0, 0, 0, 0, 0];
        $this->assertSame(0.0, Pronostico::proyectar($this->historico($datos))['indices']['ene']);

        $sinPrimero = array_map(fn($fila) => [0, ...array_slice($fila, 1)], self::LICTUR);
        $this->assertNull(Pronostico::proyectar($this->historico($sinPrimero))['tasa']);

        $todoCero = $this->historico(array_map(fn() => [0, 0, 0, 0, 0], self::LICTUR));
        $r        = Catalogo::instrumento('pronostico')->resultado([
            'datos' => ['nombre' => 'H', 'primer_ano' => 2017, 'capacidad' => 1, 'objetivo' => 50], 'historico' => $todoCero,
        ]);
        $this->assertSame('Sin tendencia', $r->resumen()->cifra);
        $this->assertNotNull($r->bloques[0]->explicacion);
    }
}
