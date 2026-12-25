<?php

namespace App\Matrices\Producto;

use App\Servicios\Veredicto;

final class Segmentacion extends Formulario
{
    /** Los ocho descriptores: nombre, definición y variables de ejemplo. */
    public const DESCRIPTORES = [
        'geografico'     => ['Geográfico', 'Ubicación física de los consumidores.', 'País, región, ciudad, zona urbana o rural, clima, altitud, densidad, accesibilidad, tipo de destino.'],
        'demografico'    => ['Demográfico', 'Características poblacionales objetivas y medibles.', 'Edad, género, tamaño del hogar, nivel educativo, ocupación, estado civil, nacionalidad.'],
        'psicografico'   => ['Psicográfico', 'Estilos de vida, valores, personalidad e intereses.', 'Estilo de vida, personalidad, valores, actitudes, intereses, opiniones, percepción del riesgo.'],
        'conductual'     => ['Conductual', 'Comportamiento frente al producto o servicio.', 'Frecuencia e intensidad de uso, lealtad, beneficio buscado, canal de compra, estacionalidad, duración de la estancia, anticipación.'],
        'socioeconomica' => ['Socioeconómica', 'Nivel económico y posición social.', 'Ingresos, clase social, poder adquisitivo, nivel de gasto, sensibilidad al precio.'],
        'tecnologico'    => ['Tecnológico', 'Uso, acceso y adopción de tecnologías digitales.', 'Uso de internet, redes y apps de viaje, alfabetización digital, dispositivos, confianza en la tecnología.'],
        'sostenible'     => ['Sostenible', 'Conciencia y comportamiento ambiental y social.', 'Conciencia ambiental, comportamiento responsable, preferencia por turismo sostenible, disposición a pagar.'],
        'especifica'     => ['Específica', 'Segmentación propia del sector turístico.', 'Tipo de turista, motivación, alojamiento, transporte, actividades, planificación, experiencia previa, modalidad de turismo.'],
    ];

    public function tamano(): string
    {
        return 'Hasta 10 variables';
    }

    public function secciones(): array
    {
        return [
            'variables' => [
                'tipo'     => 'tabla',
                'titulo'   => 'Descriptores de segmentación',
                'ayuda'    => 'Qué se le pregunta al visitante para poder agruparlo, y con qué opciones.',
                'glosario' => array_map(fn(array $d) => ['nombre' => $d[0], 'texto' => "{$d[1]} {$d[2]}"], self::DESCRIPTORES),
                'fila'     => 'Variable',
                'maximo'   => 10,
                'campos'   => [
                    'descriptor' => ['etiqueta' => 'Descriptor', 'tipo' => 'opcion', 'opciones' => array_map(fn(array $d) => $d[0], self::DESCRIPTORES)],
                    'variable'   => ['etiqueta' => 'Variable', 'tipo' => 'texto'],
                    'pregunta'   => ['etiqueta' => 'Pregunta', 'tipo' => 'parrafo'],
                    'opciones'   => ['etiqueta' => 'Opciones', 'tipo' => 'parrafo'],
                ],
            ],
            'analisis' => ['tipo' => 'campos', 'titulo' => 'Análisis de los datos', 'campos' => [
                'tratamiento'  => ['etiqueta' => 'Tratamiento de la información', 'tipo' => 'parrafo', 'opcional' => true, 'ayuda' => 'Cómo se recogieron y ordenaron las respuestas.'],
                'frecuencias'  => ['etiqueta' => 'Distribución de frecuencias', 'tipo' => 'parrafo', 'opcional' => true, 'ayuda' => 'Qué respuestas se repiten más en cada variable.'],
                'cruce'        => ['etiqueta' => 'Cruce de descriptores o variables', 'tipo' => 'parrafo', 'opcional' => true, 'ayuda' => 'Qué grupos aparecen al combinar dos o más variables.'],
            ]],
        ];
    }

    protected function calcular(array $respuestas): array
    {
        $variables = $respuestas['variables'];
        $cuantas   = array_count_values(array_column($variables, 'descriptor'));
        $n         = count($variables);
        $usados    = count($cuantas);

        $bloques = [new Bloque(
            titulo:    'Descriptores',
            veredicto: new Veredicto(
                $n . ($n === 1 ? ' variable' : ' variables'),
                $usados . ($usados === 1 ? ' descriptor' : ' descriptores') . ' de ' . count(self::DESCRIPTORES),
                'neutro'
            ),
            columnas:  ['Descriptor', 'Variable', 'Pregunta', 'Opciones'],
            filas:     array_map(
                fn(array $v) => [self::DESCRIPTORES[$v['descriptor']][0], $v['variable'], $v['pregunta'], $v['opciones']],
                $variables
            ),
            barras:    array_values(array_map(fn(array $d, string $clave) => [
                'nombre' => $d[0], 'proporcion' => ($cuantas[$clave] ?? 0) / $n, 'texto' => (string) ($cuantas[$clave] ?? 0),
            ], self::DESCRIPTORES, array_keys(self::DESCRIPTORES))),
        )];

        $analisis = $this->tablaDeTexto($this->secciones()['analisis']['campos'], $respuestas['analisis']);
        if ($analisis !== []) {
            $bloques[] = new Bloque(
                titulo:    'Análisis de los datos',
                veredicto: new Veredicto(count($analisis) . ' de 3 pasos', null, 'neutro'),
                columnas:  ['Paso', 'Contenido'],
                filas:     $analisis,
            );
        }

        return $bloques;
    }
}
