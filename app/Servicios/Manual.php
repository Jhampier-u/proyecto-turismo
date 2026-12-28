<?php

namespace App\Servicios;

use App\Matrices\Concentracion;
use App\Matrices\Fet;
use App\Matrices\Fit;
use App\Matrices\Glosario;
use App\Matrices\Involucrados;
use App\Matrices\Irritacion;
use App\Matrices\Paisaje;
use App\Matrices\Percepcion;
use App\Matrices\Potencialidad;
use App\Matrices\Registro;
use App\Matrices\ValoracionTerritorial;
use App\Models\EvaluacionValoracionTerritorial;
use App\Models\VocacionTuristicaTerritorio;

/**
 * El manual y la ficha de campo de cada matriz.
 *
 * Criterios, pesos y cortes salen de App\Matrices, que es con lo que se
 * calcula. Aquí solo se redacta cómo se responde y cómo se lee.
 */
final class Manual
{
    /** Quien firma cada instrumento en su hoja original. El inventario no lleva autoría. */
    private const AUTORES = 'Instrumento de Numa Sebastián Calle Lituma y Ronal Edison Chaca Espinoza';

    /** Las obras en las que dicen basarse. */
    private const BASADO_EN = [
        'potencialidad' => 'Antón (2016) y Vera Rebollo (2017)',
        'paisaje'       => 'Muñoz (2012) y Bertinni (2019)',
        'involucrados'  => 'Mitchell, Agle y Wood (1997)',
        'concentracion' => 'Illingworth (2011)',
        'frecuentacion' => 'Gunn (1995)',
    ];

    /** @return array<string, array> las que tienen manual: todo Diagnóstico menos el resultado derivado */
    public static function matrices(): array
    {
        return array_filter(Registro::ENTRADAS, fn (array $e) => $e['tipo'] !== 'resultado');
    }

    /**
     * @return array{clave: string, nombre: string, sirve: string, autoria: ?string, responder: list<string>, escala: array<int, string>,
     *     bloques: list<array{nombre: string, peso: ?string, criterios: list<array{nombre: string, peso: ?string, niveles: array<int, string>, fuente: ?string}>}>,
     *     calculo: list<string>, lectura: array<string, string>, terminos: array<string, string>}
     */
    public static function de(string $clave): array
    {
        $entrada = self::matrices()[$clave];

        return array_merge([
            'clave' => $clave, 'nombre' => $entrada['nombre'], 'sirve' => $entrada['sirve'],
            'autoria' => $clave === 'inventario' ? null : self::AUTORES . (isset(self::BASADO_EN[$clave]) ? ', basado en ' . self::BASADO_EN[$clave] : '') . '.',
            'responder' => [], 'escala' => [], 'bloques' => [], 'calculo' => [], 'lectura' => [], 'terminos' => [],
        ], self::{lcfirst(str_replace('_', '', ucwords($clave, '_')))}());
    }

    private static function pct(float $peso): string
    {
        return round($peso * 100, 1) . ' %';
    }

    /** @param list<string> $claves */
    private static function terminos(string ...$claves): array
    {
        return array_combine($claves, array_map(Glosario::explica(...), $claves));
    }

    private static function criterio(string $nombre, ?float $peso = null, array $niveles = [], ?string $fuente = null): array
    {
        return ['nombre' => $nombre, 'peso' => $peso === null ? null : self::pct($peso), 'niveles' => $niveles, 'fuente' => $fuente];
    }

    private static function bloque(string $nombre, array $criterios, ?float $peso = null): array
    {
        return ['nombre' => $nombre, 'peso' => $peso === null ? null : self::pct($peso), 'criterios' => array_values($criterios)];
    }

    private static function inventario(): array
    {
        return [
            'responder' => [
                'Registra un recurso por ficha: un atractivo, un servicio o un espacio de la zona.',
                'Describe lo que se ve en el sitio y anota cómo se llega. Haz fotos: caben 15 por recurso.',
            ],
            'bloques' => [self::bloque('Datos del recurso', array_map(fn (string $n) => self::criterio($n), [
                'Nombre del recurso', 'Tipo y subtipo', 'Propietario', 'Estado de conservación (bueno, regular o malo)',
                'Ubicación detallada', 'Descripción general', 'Accesibilidad', 'Equipamiento y servicios',
            ]))],
        ];
    }

    private static function factores(array $bloques, array $escala, string $sigla): array
    {
        $rangos = VocacionTuristicaTerritorio::rangos();

        return [
            'responder' => ['Para cada criterio elige la frase que mejor describe la zona hoy, no la que se espera alcanzar.', 'Apóyate en la fuente que indica cada criterio.'],
            'escala'    => $escala,
            'bloques'   => array_values(array_map(fn (array $b) => self::bloque($b['nombre'], array_map(
                fn (array $c) => self::criterio($c['nombre'], niveles: $c['descripciones'], fuente: $c['fuente'] ?? null), $b['criterios']
            ), $b['peso']), $bloques)),
            'calculo'   => [
                'Se promedian los criterios de cada variable.',
                "Cada promedio se multiplica por el peso de su variable. La suma es el {$sigla}, de 0 a 3.",
                'Vocación del territorio = FIT × ' . self::pct(VocacionTuristicaTerritorio::PESO_FIT) . ' + FET × ' . self::pct(VocacionTuristicaTerritorio::PESO_FET) . '.',
            ],
            'lectura'   => [
                "Vocación: {$rangos['alta']}"    => 'Alta Vocación Turística',
                "Vocación: {$rangos['mediana']}" => 'Mediana Vocación Turística',
                "Vocación: {$rangos['baja']}"    => 'Baja Vocación Turística',
            ],
        ];
    }

    private static function fit(): array
    {
        return self::factores(Fit::BLOQUES, Fit::NIVELES, 'FIT');
    }

    private static function fet(): array
    {
        return self::factores(Fet::BLOQUES, Fet::NIVELES, 'FET');
    }

    private static function potencialidad(): array
    {
        $fn = array_map(self::pct(...), Potencialidad::PESOS_FN);
        $fx = array_map(self::pct(...), Potencialidad::PESOS_FX);
        $u  = Potencialidad::UMBRAL_CUADRANTE;

        return [
            'responder' => [
                'Antes de empezar, quien dirige la zona desactiva los criterios que no existen en el territorio, por ejemplo las playas en una zona de montaña.',
                'Ausencia: no existe. Fragilidad: existe, pero está deteriorado o tiene carencias. Aprovechable: está en buen estado y listo para recibir visitantes.',
            ],
            'escala'   => Potencialidad::NIVELES,
            'bloques'  => array_map(fn (string $titulo, array $campos) => self::bloque($titulo, array_map(fn (string $n) => self::criterio($n), $campos)),
                array_keys(Potencialidad::SECCIONES), Potencialidad::SECCIONES),
            'calculo'  => [
                'Se promedian los criterios de cada sección y, después, las secciones de cada factor.',
                "FN = recursos turísticos × {$fn['rt']} + planta turística × {$fn['pt']} + tipologías de turismo × {$fn['tt']} + infraestructura × {$fn['i']}.",
                "FX = afluencia × {$fx['at']} + marketing × {$fx['mk']} + superestructura × {$fx['st']}.",
                'Los recursos turísticos son la media de los naturales (RN) y los culturales (RC). El peso de un factor sin criterios activos se reparte entre los demás.',
            ],
            'lectura'  => [
                "FN y FX desde {$u}"            => Potencialidad::CUADRANTES['alto'],
                "FN desde {$u}, FX por debajo"  => Potencialidad::CUADRANTES['endogeno'],
                "FX desde {$u}, FN por debajo"  => Potencialidad::CUADRANTES['exogeno'],
                "FN y FX por debajo de {$u}"    => Potencialidad::CUADRANTES['bajo'],
            ],
            'terminos' => self::terminos('FN', 'FX'),
        ];
    }

    private static function paisaje(): array
    {
        return [
            'responder' => ['Observa el paisaje en el sitio, a ser posible desde más de un punto.', 'Cada criterio tiene tres respuestas, que valen 0, 3 o 5. No hay valores intermedios.'],
            'bloques'   => array_values(array_map(fn (array $c) => self::bloque($c['nombre'], array_map(
                fn (array $x) => self::criterio($x['nombre'], niveles: $x['niveles']), $c['criterios']
            ), $c['peso']), Paisaje::CATEGORIAS)),
            'calculo'   => ['Se promedian los criterios de cada categoría.', 'Cada promedio se multiplica por el peso de su categoría. La suma va de 0 a ' . Paisaje::MAXIMO . '.'],
            'lectura'   => array_combine(array_column(Paisaje::ESCENARIOS, 'rango'), array_map(fn (array $e) => "{$e['nombre']}. {$e['texto']}", Paisaje::ESCENARIOS)),
        ];
    }

    private static function valoracionTerritorial(): array
    {
        $u       = ValoracionTerritorial::UMBRAL;
        $bloque  = fn (string $nombre, array $criterios) => self::bloque($nombre, array_map(fn (array $c) => self::criterio($c['nombre'], $c['peso'], $c['niveles']), $criterios));
        $lectura = EvaluacionValoracionTerritorial::cuadranteDe(...);

        return [
            'responder' => ['Elige la frase que describe el territorio. Casi todos los datos están en el PDOT y en fuentes oficiales; la cultura y la naturaleza se comprueban en el sitio.'],
            'bloques'   => [$bloque('Contenido Territorial (CT)', ValoracionTerritorial::CT), $bloque('Ubicación y Conectividad (UC)', ValoracionTerritorial::UC)],
            'calculo'   => ['Cada respuesta se multiplica por el peso de su criterio.', 'CT y UC son la suma de los suyos, de 0 a ' . ValoracionTerritorial::ESCALA_MAX . '.'],
            'lectura'   => [
                "CT y UC desde {$u}"           => $lectura($u, $u),
                "UC desde {$u}, CT por debajo" => $lectura(0, $u),
                "CT desde {$u}, UC por debajo" => $lectura($u, 0),
                "CT y UC por debajo de {$u}"   => $lectura(0, 0),
            ],
            'terminos'  => self::terminos('CT', 'UC'),
        ];
    }

    private static function percepcion(): array
    {
        [$alta, $media] = [self::pct(Percepcion::UMBRAL_FAVORABLE), self::pct(Percepcion::UMBRAL_MODERADA)];

        return [
            'responder' => [
                'Pregunta a personas distintas de la comunidad y resume lo que opina la mayoría.',
                'Positivo es siempre lo favorable para la localidad. En «Presencia de conflictos», Positivo significa que no los hay o no afectan.',
            ],
            'escala'   => Percepcion::NIVELES,
            'bloques'  => array_values(array_map(fn (array $c) => self::bloque($c['nombre'], array_map(fn (string $n) => self::criterio($n), $c['items']), $c['peso']), Percepcion::$categorias)),
            'calculo'  => ['Se promedian los criterios de cada categoría y se dividen entre ' . Percepcion::ESCALA_MAX . '.', 'Cada resultado se multiplica por el peso de su categoría. La suma es un porcentaje.'],
            'lectura'  => [
                "{$alta} o más"                 => Percepcion::interpretacion(Percepcion::UMBRAL_FAVORABLE),
                "De {$media} a menos de {$alta}" => Percepcion::interpretacion(Percepcion::UMBRAL_MODERADA),
                "Menos de {$media}"             => Percepcion::interpretacion(0),
            ],
        ];
    }

    private static function irritacion(): array
    {
        return [
            'responder' => [
                'Pregunta por separado a visitantes y a residentes.',
                'La escala va de 0 a 10 y es al revés que en las demás matrices: 0 es ninguna molestia y 10, la máxima.',
            ],
            'bloques'  => array_values(array_map(fn (array $b) => self::bloque($b['titulo'], array_map(fn (string $c) => self::criterio(Irritacion::ETIQUETAS[$c]), $b['campos'])), Irritacion::BLOQUES)),
            'calculo'  => ['Cada grupo tiene su promedio. El resultado de la zona es el peor de los dos.'],
            'lectura'  => array_combine(
                array_map(fn (array $t) => ucfirst($t['rango']), Irritacion::TRAMOS),
                array_map(fn (string $t) => "{$t}. " . Irritacion::INTERPRETACIONES['visitantes'][$t] . ' ' . Irritacion::INTERPRETACIONES['residentes'][$t], array_keys(Irritacion::TRAMOS))
            ),
        ];
    }

    private static function concentracion(): array
    {
        $bloques = [];
        foreach (Concentracion::ATRACTIVOS as $categoria => $tipos) {
            foreach ($tipos as $tipo => $campos) {
                $bloques[] = self::bloque("{$categoria}: {$tipo}", array_map(fn (string $n) => self::criterio($n), $campos));
            }
        }
        foreach (Concentracion::PLANTA as $sector => $campos) {
            $bloques[] = self::bloque($sector, array_map(fn (string $n) => self::criterio($n), $campos));
        }

        return [
            'responder' => ['No se puntúa: se cuenta. Anota cuántos hay de cada tipo en la zona, y 0 si no hay ninguno.', 'Cuenta cada atractivo o negocio una sola vez.'],
            'bloques'   => $bloques,
            'calculo'   => ['Los atractivos se reparten en porcentaje dentro de su grupo.', 'De cada sector de la planta turística se calculan Sia, Pi e ICT.'],
            'terminos'  => self::terminos('Sia', 'Pi', 'ICT'),
        ];
    }

    private static function involucrados(): array
    {
        $tipos = [];
        foreach ([[1, 1, 1], [1, 1, 0], [1, 0, 1], [0, 1, 1], [1, 0, 0], [0, 1, 0], [0, 0, 1], [0, 0, 0]] as [$p, $l, $u]) {
            $tiene = array_keys(array_filter(['poder' => $p, 'legitimidad' => $l, 'urgencia' => $u]));
            $tipos[$tiene === [] ? 'Ninguno' : ucfirst(implode(', ', $tiene))] = Involucrados::tipoDe((bool) $p, (bool) $l, (bool) $u);
        }

        return [
            'responder' => [
                'Haz una ficha por actor: una institución, una comunidad, una empresa o un gremio.',
                'Puntúa los once criterios de 0 a ' . Involucrados::ESCALA_MAX . ' y marca si el actor tiene poder, legitimidad y urgencia.',
            ],
            'bloques'   => array_values(array_map(fn (array $a) => self::bloque($a['titulo'], array_map(
                fn (string $campo, string $nombre) => self::criterio($nombre, niveles: Involucrados::etiquetasEscala($campo)), array_keys($a['campos']), $a['campos']
            )), Involucrados::ATRIBUTOS)),
            'calculo'   => ['El grado de cada atributo es la suma de sus criterios, comparada con la de los demás actores.', 'La relevancia es el producto de los tres. Sirve para comparar a los actores de una misma lista.'],
            'lectura'   => $tipos,
            'terminos'  => self::terminos('normalizado', 'tipo de Mitchell'),
        ];
    }

    private static function frecuentacion(): array
    {
        return [
            'responder' => ['Anota una vez la Superficie Territorial de la zona.', 'Después, para cada sitio, su dato de frecuentación. Usa siempre la misma unidad.'],
            'bloques'   => [self::bloque('Datos de la zona', [self::criterio('Superficie Territorial (ST)')]), self::bloque('Datos de cada sitio', [self::criterio('Nombre del sitio'), self::criterio('Dato de frecuentación (DET)')])],
            'calculo'   => ['ÍETP de un sitio = DET ÷ ST.', 'ÍEFT de la zona = suma de los ÍETP.'],
            'terminos'  => self::terminos('DET', 'ST', 'ÍETP', 'ÍEFT'),
        ];
    }
}
