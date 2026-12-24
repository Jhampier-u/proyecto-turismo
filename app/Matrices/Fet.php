<?php

namespace App\Matrices;

/**
 * Criterios de la Matriz de Factores Extrínsecos Territoriales (FET).
 *
 * Misma situación que App\Matrices\Fit -ver su docblock-: los 9 criterios
 * solo existían como dimensión => [campos] en
 * EvaluacionFetController::criterios(), sin ningún texto, y los nombres que
 * ve el evaluador eran literales sueltos en evaluacion_fet/form.blade.php.
 *
 * Mismos 4 nombres de nivel que FIT -Nulo/Bajo/Medio/Alto-, y como en FIT
 * cada criterio describe los suyos: textos literales de la hoja «Escala
 * Valorativa (FET)». Ver el docblock de App\Matrices\Fit.
 */
class Fet
{
    public const ESCALA_MIN = 0;
    public const ESCALA_MAX = 3;

    /** Etiquetas de los 4 niveles, iguales para los 9 criterios. */
    public const NIVELES = [
        0 => 'Nulo',
        1 => 'Bajo',
        2 => 'Medio',
        3 => 'Alto',
    ];

    /**
     * Bloque => nombre, peso y criterios. Ver App\Matrices\Fit::BLOQUES
     * sobre por qué el peso vive aquí y no en una constante aparte.
     *
     * @var array<string, array>
     */
    public const BLOQUES = [
        'demanda' => [
            'nombre' => 'Demanda Turística',
            'peso'   => 0.20,
            'criterios' => [
                'demanda_flujos' => [
                    'nombre'        => 'Flujos Turísticos',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de visitación turística evidenciable en el sitio.',
                        1 => 'Presencia de flujos turísticos mayoritariamente locales en el lugar.',
                        2 => 'Presencia de flujos turísticos mayoritariamente regionales y/o nacionales en el lugar.',
                        3 => 'Presencia de flujos turísticos mayoritariamente internacionales en el lugar.',
                    ],
                    'fuente'        => 'Boletines estadísticos nacionales, regionales y/o locales, investigación de mercados primaria o fuentes secundarias',
                ],
                'demanda_estadia' => [
                    'nombre'        => 'Estadía Promedio',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'El sitio de visita no presenta una estadía en el lugar, mayoritariamente es un sitio de excursión.',
                        1 => 'El territorio presenta una estadía promedio superior a las 24 horas.',
                        2 => 'El territorio presenta un periodo de permanencia que va desde las 48 hasta las 72 horas.',
                        3 => 'El territorio presenta un periodo de estadía superior a las 73 horas.',
                    ],
                    'fuente'        => 'Boletines nacionales, regionales y/o locales, investigación primaria o fuentes secundarias',
                ],
            ],
        ],
        'super' => [
            'nombre' => 'Superestructura',
            'peso'   => 0.40,
            'criterios' => [
                'super_institucionalidad' => [
                    'nombre'        => 'Institucionalidad Turística',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'No existe una organización pública encargada de la actividad turística del lugar.',
                        1 => 'Existencia de un departamento, jefatura y/o comité vinculado con el turismo y otras áreas en el lugar, con formación profesional no relacionada con el área.',
                        2 => 'Existencia de un departamento, jefatura y/o comité encargado del desarrollo turístico del lugar, sin formación profesional en el área.',
                        3 => 'Existencia de un departamento, jefatura y/o comité encargado del desarrollo turístico del lugar, con formación profesional en el área.',
                    ],
                    'fuente'        => 'Documentos legales públicos, organigramas institucionales y/o documentos de constitución',
                ],
                'super_organizacion' => [
                    'nombre'        => 'Organización Comunitaria en Turismo',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Inexistencia de una organización comunitaria en el territorio.',
                        1 => 'Existencia de representantes comunitarios o comunales que trabajan de manera individual.',
                        2 => 'Existencia de una organización comunitaria conjunta en el territorio, pero sin un enfoque turístico.',
                        3 => 'Existencia de una organización comunitaria conjunta orientada a fomentar el desarrollo de la actividad turística en el territorio.',
                    ],
                    'fuente'        => 'Documentos oficiales nacionales, regionales y/o locales',
                ],
                'super_planificacion' => [
                    'nombre'        => 'Planificación Turística',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Inexistencia de un proceso de planificación turística del lugar.',
                        1 => 'El lugar cuenta con un plan de desarrollo y ordenamiento territorial en el que se aborda el área turística.',
                        2 => 'El lugar cuenta con un plan turístico genérico y poco relacionado con el contexto turístico en el sitio.',
                        3 => 'El lugar cuenta con un plan turístico con un enfoque, modelo y metodología adecuada y relacionada con la realidad territorial.',
                    ],
                    'fuente'        => 'Documentos oficiales publicados, tanto nacionales, regionales y/o internacionales',
                ],
            ],
        ],
        'imagen' => [
            'nombre' => 'Imagen del Sitio',
            'peso'   => 0.40,
            'criterios' => [
                'imagen_apertura' => [
                    'nombre'        => 'Grado de Apertura de la Comunidad Local',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'La comunidad local no se encuentra abierta para desarrollar actividades turísticas en el territorio.',
                        1 => 'La comunidad local tiene una percepción negativa de la actividad turística y sus efectos en el territorio.',
                        2 => 'La comunidad receptora reconoce y percibe a su territorio como un lugar turístico.',
                        3 => 'Las personas presentan un entusiasmo por desarrollar actividades turísticas en el lugar.',
                    ],
                    'fuente'        => 'Entrevistas, encuestas, grupos focales y/o fuentes secundarias',
                ],
                // El instrumento se contradice a sí mismo en este criterio: la
                // hoja de criterios (Factores Extrínsecos Territorio!C12) dice
                // la forma corta, y la Escala Valorativa (B30) y la Ponderación
                // (B12) dicen «...o Sitio de Visita». Manda la mayoría, que es
                // además donde la aclaración hace falta: la Escala Valorativa
                // es la hoja que consulta quien puntúa, y «o Sitio de Visita»
                // le dice que el criterio cubre también el sitio concreto que
                // se visita, no solo el destino entero.
                'imagen_seguridad' => [
                    'nombre'        => 'Seguridad del Destino o Sitio de Visita',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'El territorio es considerado muy inseguro, con alta incidencia de delitos e inexistencia de fuerzas de seguridad.',
                        1 => 'El territorio es considerado inseguro con una incidencia moderada de delitos y presencia limitada de fuerzas de seguridad.',
                        2 => 'El territorio es considerado moderadamente seguro con baja incidencia de delitos y una presencia adecuada de fuerzas de seguridad.',
                        3 => 'El territorio es considerado muy seguro con bajas o inexistentes incidencias de delitos y una presencia alta y visible de fuerzas de seguridad bien coordinadas y servicios de emergencia óptimos.',
                    ],
                    'fuente'        => 'Entrevistas, encuestas, grupos focales, observación no participante y/o fuentes secundarias',
                ],
                'imagen_percibida' => [
                    'nombre'        => 'Imagen Percibida del Visitante',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Los visitantes no tienen conocimiento ni reconocimiento del territorio.',
                        1 => 'Los visitantes presentan una imagen percibida negativa con respecto a la actividad turística en el territorio.',
                        2 => 'Los visitantes presentan un nivel de conocimiento y reconocimiento básico del territorio previo a su viaje.',
                        3 => 'Los visitantes identifican de forma clara los principales rasgos identitarios y turísticos del lugar previo a su viaje.',
                    ],
                    'fuente'        => 'Entrevistas, encuestas, grupos focales y/o fuentes secundarias',
                ],
                'imagen_marketing' => [
                    'nombre'        => 'Marketing Turístico',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'El lugar no cuenta con ninguna modalidad de marketing turístico.',
                        1 => 'El territorio forma parte de la promoción turística del cantón o la provincia.',
                        2 => 'El territorio cuenta con una investigación de mercados centralizada en los flujos de visita.',
                        3 => 'El territorio cuenta con un plan de marketing turístico contextualizado al territorio.',
                    ],
                    'fuente'        => 'Documentos oficiales publicados, tanto nacionales, regionales y/o internacionales, material publicitario, publicidad en redes sociales, entre otros',
                ],
            ],
        ],
    ];

    /** @return array<string, array> los 9 criterios, aplanados */
    public static function todos(): array
    {
        $criterios = [];

        foreach (self::BLOQUES as $bloque) {
            $criterios += $bloque['criterios'];
        }

        return $criterios;
    }
}
