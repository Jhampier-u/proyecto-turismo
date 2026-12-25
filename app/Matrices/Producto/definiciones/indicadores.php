<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'fase1' => [
        'nombre' => 'Fase uno: viabilidad del proyecto',
        'categorias' => [
            'fase1_1' => [
                'nombre' => 'Preguntas de ponderación 1',
                'peso' => 0.3,
                'items' => [
                    'p1' => ['codigo' => 'P1', 'texto' => '¿La estructura del proyecto es adecuada y coherente con las necesidades locales?'],
                    'p2' => ['codigo' => 'P2', 'texto' => '¿Es adecuada la planificación temporal para la consecución de los objetivos planteados?'],
                    'p3' => ['codigo' => 'P3', 'texto' => '¿Qué grado de idoneidad tiene la institución en relación con los trabajos que se han de llevar a cabo?'],
                    'p4' => ['codigo' => 'P4', 'texto' => '¿Qué grado de implicación y contribución de otras instituciones locales se esperan con el desarrollo del proyecto?'],
                    'p5' => ['codigo' => 'P5', 'texto' => '¿Qué grado de demanda turística actual apoya la ejecución del proyecto?'],
                    'p6' => ['codigo' => 'P6', 'texto' => '¿Qué grado de demanda turística futura se prevé para llevar adelante el proyecto?'],
                ],
            ],
            'fase1_2' => [
                'nombre' => 'Preguntas de ponderación 2',
                'peso' => 0.7,
                'items' => [
                    'p7' => ['codigo' => 'P7', 'texto' => '¿La metodología del proyecto es adecuada?'],
                    'p8' => ['codigo' => 'P8', 'texto' => '¿Qué grado de fiabilidad tiene el grupo que propone el proyecto?'],
                    'p9' => ['codigo' => 'P9', 'texto' => '¿Qué grado de capacidad tiene el grupo que propone para llevarlo a cabo por sí solo?'],
                    'p10' => ['codigo' => 'P10', 'texto' => '¿Es adecuado el tipo de proyecto en el espacio donde se debe ubicar?'],
                    'p11' => ['codigo' => 'P11', 'texto' => '¿Qué soportes públicos o privados lo avalan?'],
                    'p12' => ['codigo' => 'P12', 'texto' => '¿Qué grado de adaptación tiene el proyecto a las leyes estatales del ámbito de acción?'],
                    'p13' => ['codigo' => 'P13', 'texto' => '¿Qué grado de adaptación tiene el proyecto a la normativa local del ámbito de acción?'],
                ],
            ],
        ],
    ],
    'fase2' => [
        'nombre' => 'Fase dos: sostenibilidad',
        'categorias' => [
            'fase2_1' => [
                'nombre' => 'Social · ponderación 1',
                'peso' => 3 / 89,
                'items' => [
                    's1' => ['codigo' => 'S1', 'texto' => '¿Aporta unos conocimientos tecnológicos que después puede aprovechar la sociedad?'],
                    's2' => ['codigo' => 'S2', 'texto' => '¿El producto turístico aporta elementos culturales para la puesta en valor?'],
                    's3' => ['codigo' => 'S3', 'texto' => '¿La tecnología está al alcance y es suficientemente comprensible para la sociedad local?'],
                ],
            ],
            'fase2_2' => [
                'nombre' => 'Social · ponderación 2',
                'peso' => 18 / 89,
                'items' => [
                    's4' => ['codigo' => 'S4', 'texto' => '¿Cuál es el impacto que se espera sobre la generación de puestos de trabajo gracias al turismo?'],
                    's5' => ['codigo' => 'S5', 'texto' => '¿Se prevé que haya población local en todos los ámbitos de especialización laboral en el campo turístico?'],
                    's6' => ['codigo' => 'S6', 'texto' => '¿El modelo turístico es respetuoso con las tradiciones existentes y las potencia?'],
                    's7' => ['codigo' => 'S7', 'texto' => '¿El producto turístico es compatible con elementos y modelos valiosos de la cultura local?'],
                    's8' => ['codigo' => 'S8', 'texto' => '¿Qué efecto tendrá el proyecto sobre el acceso de la comunidad local a los artículos de consumo básico?'],
                    's9' => ['codigo' => 'S9', 'texto' => '¿Qué efecto tendrá el producto turístico sobre el acceso, de la sociedad local, a los servicios sociales básicos?'],
                    's10' => ['codigo' => 'S10', 'texto' => '¿Qué efecto tendrá el proyecto sobre el acceso, de la comunidad local, a un trabajo que mejore la renta?'],
                    's11' => ['codigo' => 'S11', 'texto' => '¿El proyecto puede ayudar a la reducción de las desigualdades en ámbito laboral del sector turístico?'],
                    's12' => ['codigo' => 'S12', 'texto' => '¿En el proyecto disminuye las desigualdades en relación con el acceso a la propiedad de la tierra?'],
                ],
            ],
            'fase2_3' => [
                'nombre' => 'Social · ponderación 3',
                'peso' => 9 / 89,
                'items' => [
                    's13' => ['codigo' => 'S13', 'texto' => '¿Contribuye a que la comunidad receptora tenga una menor dependencia en el ámbito local, regional o nacional?'],
                    's14' => ['codigo' => 'S14', 'texto' => '¿Qué grado de tensiones y conflictos puede generar el turismo en relación con el estatus de los diferentes grupos sociales, la edad, la clase, la pertenencia étnica y la religión?'],
                    's15' => ['codigo' => 'S15', 'texto' => '¿Ayuda a reducir las desigualdades sociales o la marginación de ciertos grupos étnicos, religiosos o lingüísticos?'],
                ],
            ],
            'fase2_4' => [
                'nombre' => 'Económica · ponderación 1',
                'peso' => 2 / 89,
                'items' => [
                    'e1' => ['codigo' => 'E1', 'texto' => '¿Se puede conseguir resultados similares con un coste menor?'],
                    'e2' => ['codigo' => 'E2', 'texto' => '¿Exige un aumento de las importaciones hacia la zona?'],
                ],
            ],
            'fase2_5' => [
                'nombre' => 'Económica · ponderación 2',
                'peso' => 18 / 89,
                'items' => [
                    'e3' => ['codigo' => 'E3', 'texto' => '¿Se puede justificar los costes del proyecto en relación con los beneficios previstos?'],
                    'e4' => ['codigo' => 'E4', 'texto' => '¿Se utilizan factores locales de producción?'],
                    'e5' => ['codigo' => 'E5', 'texto' => '¿El proyecto tiene capacidad de atraer inversiones públicas o privadas?'],
                    'e6' => ['codigo' => 'E6', 'texto' => '¿Cuál es el efecto del proyecto sobre el desarrollo local y sobre la reducción de disparidades regionales?'],
                    'e7' => ['codigo' => 'E7', 'texto' => '¿El proyecto atraerá divisas o inversionistas hacia la zona?'],
                    'e8' => ['codigo' => 'E8', 'texto' => '¿Qué repercusión tendrá la entrada de divisas o de inversiones en la economía local?'],
                    'e9' => ['codigo' => 'E9', 'texto' => '¿Qué repercusión tendrá sobre las otras actividades económicas?'],
                    'e10' => ['codigo' => 'E10', 'texto' => '¿Utiliza de manera responsable los recursos locales?'],
                    'e11' => ['codigo' => 'E11', 'texto' => '¿Tendrá repercusiones inflacionistas en la zona?'],
                ],
            ],
            'fase2_6' => [
                'nombre' => 'Económica · ponderación 3',
                'peso' => 12 / 89,
                'items' => [
                    'e12' => ['codigo' => 'E12', 'texto' => '¿Contribuye a aumentar el desarrollo turístico a largo plazo?'],
                    'e13' => ['codigo' => 'E13', 'texto' => '¿Hay posibilidades de autofinanciamiento, después de retirar la ayuda externa?'],
                    'e14' => ['codigo' => 'E14', 'texto' => '¿Favorece el desarrollo local de una manera integral?'],
                    'e15' => ['codigo' => 'E15', 'texto' => '¿Podría empobrecer una parte de la población local?'],
                ],
            ],
            'fase2_7' => [
                'nombre' => 'Ambiental · ponderación 2',
                'peso' => 18 / 89,
                'items' => [
                    'a1' => ['codigo' => 'A1', 'texto' => '¿Prevé una utilización racional de los recursos naturales?'],
                    'a2' => ['codigo' => 'A2', 'texto' => '¿Qué grado de contaminación puede generar el proyecto sobre el suelo?'],
                    'a3' => ['codigo' => 'A3', 'texto' => '¿Qué grado de contaminación puede generar el proyecto sobre el agua?'],
                    'a4' => ['codigo' => 'A4', 'texto' => '¿Qué grado de contaminación puede generar el proyecto sobre el aire?'],
                    'a5' => ['codigo' => 'A5', 'texto' => '¿Propone métodos de ahorro de recursos?'],
                    'a6' => ['codigo' => 'A6', 'texto' => '¿Utiliza recursos renovables?'],
                    'a7' => ['codigo' => 'A7', 'texto' => '¿Propone métodos de ahorro de energía?'],
                    'a8' => ['codigo' => 'A8', 'texto' => '¿Se prevén medidas de gestión de los residuos sólidos?'],
                    'a9' => ['codigo' => 'A9', 'texto' => '¿Qué impacto visual puede generar el proyecto?'],
                ],
            ],
            'fase2_8' => [
                'nombre' => 'Ambiental · ponderación 3',
                'peso' => 9 / 89,
                'items' => [
                    'a10' => ['codigo' => 'A10', 'texto' => '¿Cuál es el efecto esperado del proyecto sobre la conservación de los recursos naturales?'],
                    'a11' => ['codigo' => 'A11', 'texto' => '¿Promueve la diversidad en el ecosistema, un mayor equilibrio ecológico y la reducción de la vulnerabilidad?'],
                    'a12' => ['codigo' => 'A12', 'texto' => '¿Puede generar, a largo plazo, problemas de contaminación?'],
                ],
            ],
        ],
    ],
];
