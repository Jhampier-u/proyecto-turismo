<?php

namespace App\Matrices;

/**
 * Criterios de la Matriz de Factores Intrínsecos Territoriales (FIT).
 *
 * Antes de esta migración, los 18 criterios solo existían como
 * dimensión => [campos] en EvaluacionFitController::criterios(), sin ningún
 * texto: los nombres que ve el evaluador -«Culturales», «Señalética»...-
 * eran literales sueltos en evaluacion_fit/form.blade.php, tecleados a mano.
 * Eso dejó a FIT sin etiqueta en sus mensajes de validación -a diferencia de
 * las otras matrices ponderadas- porque no había ninguna clase PHP de la que
 * derivarla sin copiarla. Ver docs/ESTADO-PROYECTO.md, rama
 * mensajes-validacion.
 *
 * Los 4 niveles se LLAMAN igual en los 18 criterios -Nulo/Bajo/Medio/Alto-,
 * pero cada criterio describe los suyos: la hoja «Escala Valorativa (FIT)»
 * del instrumento trae cuatro frases y una fuente del dato por criterio.
 * (Este docblock afirmaba antes que no existían.) Los textos son literales,
 * volcados de la hoja por un script; las únicas correcciones son erratas de
 * tecleo, listadas en
 * docs/superpowers/plans/2026-12-24-ayuda-al-llenar.md. Que Atractivos diga
 * «categoría uno y dos» en un nivel y «jerarquía tres» en el siguiente no es
 * una errata nuestra: así está en el instrumento.
 */
class Fit
{
    public const ESCALA_MIN = 0;
    public const ESCALA_MAX = 3;

    /** Etiquetas de los 4 niveles, iguales para los 18 criterios. */
    public const NIVELES = [
        0 => 'Nulo',
        1 => 'Bajo',
        2 => 'Medio',
        3 => 'Alto',
    ];

    /**
     * Bloque => nombre, peso y criterios. El peso vive aquí y no en una
     * constante aparte del controlador: es la misma razón que llevó a
     * App\Matrices\Paisaje a guardar 'peso' junto a cada categoría, en vez
     * de una segunda lista que se puede desincronizar de la primera.
     *
     * @var array<string, array>
     */
    public const BLOQUES = [
        'rtt' => [
            'nombre' => 'Recursos Turísticos Territoriales',
            'peso'   => 0.30,
            'criterios' => [
                'recursos_culturales' => [
                    'nombre'        => 'Culturales',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Carencia de recursos turísticos culturales tangibles e intangibles en el sitio.',
                        1 => 'Presencia de recursos turísticos culturales poco diferenciados, sin reconocimiento de la comunidad local.',
                        2 => 'Presencia de recursos turísticos culturales poco diferenciados, que genera un leve interés por parte del sector público y/o comunitario.',
                        3 => 'Presencia de recursos turísticos culturales tangibles e intangibles característicos e identitarios del lugar.',
                    ],
                    'fuente'        => 'Fichas de identificación de recursos turísticos territoriales, entrevistas a gestores públicos y fuentes secundarias.',
                ],
                'recursos_naturales' => [
                    'nombre'        => 'Naturales',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Carencia de recursos turísticos naturales tangibles e intangibles en el sitio.',
                        1 => 'Presencia de recursos turísticos naturales poco diferenciados, sin reconocimiento de la comunidad local.',
                        2 => 'Presencia de recursos turísticos naturales poco diferenciados, que genera un leve interés por parte del sector público.',
                        3 => 'Presencia de recursos turísticos naturales tangibles e intangibles característicos e identitarios del lugar.',
                    ],
                    'fuente'        => 'Fichas de identificación de recursos turísticos territoriales, entrevistas a gestores públicos y fuentes secundarias.',
                ],
            ],
        ],
        'at' => [
            'nombre' => 'Atractivos Turísticos',
            'peso'   => 0.05,
            'criterios' => [
                'atractivos_manifestaciones' => [
                    'nombre'        => 'Manifestaciones Culturales',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Carencia de atractivos turísticos culturales inventariados en el lugar a la fecha.',
                        1 => 'Atractivos turísticos culturales con categoría uno y dos en el sitio.',
                        2 => 'Atractivos turísticos culturales con jerarquía tres en el lugar.',
                        3 => 'Atractivos turísticos culturales con jerarquía cuatro en el sitio.',
                    ],
                    'fuente'        => 'Inventario de atractivos turísticos nacionales, regionales y/o locales, entrevistas con los gestores públicos de turismo del lugar.',
                ],
                'atractivos_sitios' => [
                    'nombre'        => 'Sitios Naturales',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Carencia de atractivos turísticos naturales inventariados en el lugar a la fecha.',
                        1 => 'Atractivos turísticos naturales con categoría uno y dos en el sitio.',
                        2 => 'Atractivos turísticos naturales con jerarquía tres en el lugar.',
                        3 => 'Atractivos turísticos naturales con jerarquía cuatro en el sitio.',
                    ],
                    'fuente'        => 'Inventario de atractivos turísticos nacionales, regionales y/o locales, entrevistas con los gestores públicos de turismo del lugar.',
                ],
            ],
        ],
        'pst' => [
            'nombre' => 'Prestadores de Servicios',
            'peso'   => 0.20,
            'criterios' => [
                'prestadores_alojamiento' => [
                    'nombre'        => 'Alojamiento',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de prestadores de servicios turísticos de alojamiento comunitario en el lugar.',
                        1 => 'Prestadores de servicios de alojamiento, principalmente familiares no permanentes.',
                        2 => 'Presencia de servicios de alojamiento, principalmente comunales o comunitarios permanentes.',
                        3 => 'Presencia de servicios de alojamiento comunitario permanente orientado a la recepción habitual de visitantes y manejado por la comunidad.',
                    ],
                    'fuente'        => 'Catastro de prestadores de servicios turísticos nacional, regional y/o local, observación directa y fuentes secundarias.',
                ],
                'prestadores_restauracion' => [
                    'nombre'        => 'Restauración',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de prestadores de servicios de restauración en el lugar.',
                        1 => 'Prestadores de servicios de restauración, principalmente familiares no permanentes.',
                        2 => 'Presencia de servicios de restauración, principalmente comunales o comunitarios permanentes.',
                        3 => 'Presencia de servicios de restauración permanente orientado a la recepción habitual de visitantes y manejado por la comunidad.',
                    ],
                    'fuente'        => 'Catastro de prestadores de servicios turísticos nacional, regional y/o local, observación directa y fuentes secundarias.',
                ],
                'prestadores_guianza' => [
                    'nombre'        => 'Guianza',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de prestadores de servicios turísticos de guianza e interpretación en el lugar.',
                        1 => 'Presencia de guías locales no registrados ni con preparación.',
                        2 => 'Presencia de guías locales con preparación y/o formación, pero no registrados.',
                        3 => 'Presencia de guías e intérpretes turísticos con formación y acreditación.',
                    ],
                    'fuente'        => 'Catastro de prestadores de servicios turísticos nacional, regional y/o local, observación directa y fuentes secundarias.',
                ],
            ],
        ],
        'ptt' => [
            'nombre' => 'Producto Turístico',
            'peso'   => 0.05,
            'criterios' => [
                'productos_territoriales' => [
                    'nombre'        => 'Productos Turísticos Territoriales',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de productos turísticos territoriales potenciales en el sitio.',
                        1 => 'Potencialidad para el desarrollo de un monoproducto turístico territorial.',
                        2 => 'Potencialidad para el desarrollo de multiproductos turísticos territoriales.',
                        3 => 'Productos turísticos territoriales que se comercializan en el sitio.',
                    ],
                    'fuente'        => 'Observación directa, análisis de los recursos y atractivos turísticos del lugar, entrevistas con los gestores públicos.',
                ],
            ],
        ],
        'i' => [
            'nombre' => 'Infraestructura',
            'peso'   => 0.20,
            'criterios' => [
                'infraestructura_basica' => [
                    'nombre'        => 'Infraestructura Básica',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de servicios básicos funcionales en el territorio.',
                        1 => 'Presencia de servicios de energía eléctrica, agua potable y telecomunicaciones adecuada en el lugar.',
                        2 => 'Adicional a lo anterior, se evidencia la presencia de servicios de salud (clínicas, hospitales, centros de salud).',
                        3 => 'Adicional a lo anterior, se evidencia la presencia de servicios de tratamiento de aguas residuales, recolección, alcantarillado y tratamiento de basura.',
                    ],
                    'fuente'        => 'Datos referenciales con los servicios indicadores ubicados en documentos oficiales, planes de desarrollo y ordenamiento territorial, informes públicos y/o cifras oficiales.',
                ],
                'infraestructura_apoyo' => [
                    'nombre'        => 'Infraestructura de Apoyo',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de elementos clave para el desarrollo de la actividad turística en el lugar.',
                        1 => 'Presencia de redes viales (carreteras de segundo y tercer orden) y conectividad en transportación irregular hacia el lugar.',
                        2 => 'Presencia de redes viales (carreteras de primer orden), terminales terrestres y conectividad en transportación regular hacia el lugar.',
                        3 => 'Presencia de terminales terrestres, puertos, aeropuertos, conectividad regular y adecuada, señalización vial y con una red vial en buen estado.',
                    ],
                    'fuente'        => 'Datos referenciales con los servicios indicadores ubicados en documentos oficiales, planes de desarrollo y ordenamiento territorial, informes públicos y/o cifras oficiales.',
                ],
            ],
        ],
        'ft' => [
            'nombre' => 'Facilidades Turísticas',
            'peso'   => 0.20,
            'criterios' => [
                'facilidades_senaletica' => [
                    'nombre'        => 'Señalética',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de señalética turística en el lugar.',
                        1 => 'Presencia de señalética turística en mal estado y desactualizada.',
                        2 => 'Presencia de señalética turística en buen estado pero desactualizada.',
                        3 => 'Presencia de señalética turística en buen estado y actualizada.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_recepcion' => [
                    'nombre'        => 'Recepción Visitantes',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de centros de recepción de visitantes y/o puntos de información en el lugar.',
                        1 => 'Presencia de espacios utilizados como centros de recepción de visitantes y/o puntos de información pero no dedicados a ello particularmente.',
                        2 => 'Presencia de centros de recepción de visitantes y/o puntos de información en mal estado o desatendidos.',
                        3 => 'Presencia de centros de recepción de visitantes y/o puntos de información adecuados, en buen estado y abiertos.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_interpretacion' => [
                    'nombre'        => 'Centros Interpretación',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de centros de interpretación en el lugar.',
                        1 => 'Presencia de espacios utilizados como centros de interpretación pero no dedicados a ello particularmente.',
                        2 => 'Presencia de centros de interpretación en mal estado o desatendidos.',
                        3 => 'Presencia de centros de interpretación adecuados, en buen estado y abiertos.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_senderos' => [
                    'nombre'        => 'Senderos',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de senderos en el lugar.',
                        1 => 'Presencia de senderos comunitarios deteriorados y en mal estado.',
                        2 => 'Presencia de senderos comunitarios adecuadamente mantenidos.',
                        3 => 'Presencia de senderos comunitarios que demuestran utilización turística.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_estacionamientos' => [
                    'nombre'        => 'Estacionamientos',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de lugares de estacionamiento en el lugar.',
                        1 => 'Limitado espacio para el estacionamiento de vehículos pequeños en el lugar.',
                        2 => 'Limitado espacio para el estacionamiento de vehículos pequeños y medianos en el lugar.',
                        3 => 'Existencia de espacios adecuados para el estacionamiento de vehículos pequeños, medianos y/o grandes en el lugar.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_campamentos' => [
                    'nombre'        => 'Campamentos',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de espacios para acampar en el lugar.',
                        1 => 'Existencia de espacios naturales para acampar alejados, deteriorados y sin servicios básicos adecuados.',
                        2 => 'Existencia de espacios naturales para acampar cercanos y/o lejanos mantenidos adecuadamente pero sin servicios básicos adecuados.',
                        3 => 'Existencia de espacios naturales y/o abiertos adecuados para acampar, cercanos y/o lejanos con un mantenimiento adecuado y servicios básicos funcionales.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_miradores' => [
                    'nombre'        => 'Miradores',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de miradores en el lugar.',
                        1 => 'Presencia de espacios naturales con potencialidad visual pero sin equipamiento para visita.',
                        2 => 'Presencia de espacios naturales y/o artificiales con potencialidad visual con un equipamiento básico para visita.',
                        3 => 'Presencia de espacios naturales y/o artificiales con potencialidad visual con un equipamiento adecuado para visita y mantenimiento de instalaciones.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
                'facilidades_sanitarios' => [
                    'nombre'        => 'Baterías Sanitarias',
                    'niveles'       => self::NIVELES,
                    'descripciones' => [
                        0 => 'Ausencia de baterías sanitarias públicas en el lugar.',
                        1 => 'Presencia de baterías sanitarias públicas en mal estado y cerradas para su uso en el lugar.',
                        2 => 'Presencia de baterías sanitarias públicas en buen estado pero con atención intermitente en el lugar.',
                        3 => 'Presencia de baterías sanitarias públicas en buen estado, mantenimiento adecuado, limpieza evidenciada y abierto al público durante los horarios establecidos.',
                    ],
                    'fuente'        => 'Observación directa, documentos oficiales, planes de desarrollo y ordenamiento territorial e informes públicos.',
                ],
            ],
        ],
    ];

    /** @return array<string, array> los 18 criterios, aplanados */
    public static function todos(): array
    {
        $criterios = [];

        foreach (self::BLOQUES as $bloque) {
            $criterios += $bloque['criterios'];
        }

        return $criterios;
    }
}
