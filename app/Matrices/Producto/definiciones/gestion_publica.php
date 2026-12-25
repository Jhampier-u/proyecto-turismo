<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'gestion' => [
        'nombre' => 'Gestión pública del turismo',
        'categorias' => [
            'gestion_1' => [
                'nombre' => 'Ordenación Territorial de los Espacios Turísticos',
                'peso' => 0.15,
                'items' => [
                    'o1' => ['codigo' => 'O1', 'texto' => '¿Existe la participación en el proceso de ordenación, consensuada y concertadamente, de las instituciones públicas y privadas implicadas, así como de la población del territorio, como principal actor al que “beneficiará” este proceso?'],
                    'o2' => ['codigo' => 'O2', 'texto' => '¿Se cuenta con plena conciencia de la conveniencia de las propuestas turísticas a desarrollar, y clara visualización de los beneficios que supondrá la implementación de estas propuestas?'],
                    'o3' => ['codigo' => 'O3', 'texto' => '¿Se tiene la necesidad de convenir limitaciones a las actividades turísticas a fin de evitar impactos negativos en el medio social y ambiental de la localidad?'],
                    'o4' => ['codigo' => 'O4', 'texto' => '¿Se prevé los diferentes niveles de impacto, social, ambiental, económicos y establecer los límites que pueden ser aceptables?'],
                ],
            ],
            'gestion_2' => [
                'nombre' => 'Ordenación Territorial de los Espacios Turísticos y Políticas Públicas',
                'peso' => 0.15,
                'items' => [
                    'e1' => ['codigo' => 'E1', 'texto' => '¿Se detecta los condicionantes que pueda suponer para el desarrollo de las actividades turísticas para la ordenación del territorio?'],
                    'e2' => ['codigo' => 'E2', 'texto' => '¿Se analiza qué tipo de instrumentos y estrategias de ordenación del territorio son los más idóneos para alcanzar los fines de la actividad turística: creación del producto turístico y la organización del espacio?'],
                    'e3' => ['codigo' => 'E3', 'texto' => '¿Se prevé los efectos positivos y negativos, en términos de beneficio económico, que pueden producirse en el territorio por el ejercicio de la actividad turística?'],
                ],
            ],
            'gestion_3' => [
                'nombre' => 'Ordenación Territorial de los Espacios Turísticos y Grado de Articulación con las Políticas Públicas',
                'peso' => 0.2,
                'items' => [
                    'p1' => ['codigo' => 'P1', 'texto' => '¿Se prevé los desequilibrios territoriales que puede ocasionar el turismo?'],
                    'p2' => ['codigo' => 'P2', 'texto' => '¿Se conoce acerca de los impactos medioambientales surgidos por la focalización de las actividades en espacios territoriales inadecuados?'],
                    'p3' => ['codigo' => 'P3', 'texto' => '¿Se conoce respecto a la mala utilización y el agotamiento de los recursos naturales por la actividad turística?'],
                    'p4' => ['codigo' => 'P4', 'texto' => '¿Se conoce sobre el desprecio de los riesgos que las actividades turísticas pueden generar en el ámbito medioambiental?'],
                    'p5' => ['codigo' => 'P5', 'texto' => '¿Se conoce la indefinición de los usos del territorio, usando aleatoriamente los posibles usos (ora servicio turístico, ora servicios públicos, etc.)?'],
                    'p6' => ['codigo' => 'P6', 'texto' => '¿Se conoce respecto a la ausencia de equipamientos e infraestructuras adecuados?'],
                    'p7' => ['codigo' => 'P7', 'texto' => '¿Se conoce acerca de los conflictos de intereses que surgen habitualmente entre diferentes sectores de actividad?'],
                    'p8' => ['codigo' => 'P8', 'texto' => '¿Se conoce respecto a la tradicional descoordinación entre los poderes públicos, privados y comunitarios?'],
                ],
            ],
            'gestion_4' => [
                'nombre' => 'Niveles Administrativos para la Ordenación Territorial de los Espacios',
                'peso' => 0.2,
                'items' => [
                    'n1' => ['codigo' => 'N1', 'texto' => '¿El gobierno local presenta niveles de controversia, ya que se está reivindicando constantemente, el protagonismo del espacio local, para ordenar el uso turístico del territorio?'],
                    'n2' => ['codigo' => 'N2', 'texto' => '¿Los gobiernos locales presentan estrategias de complementariedad y coordinación, y la búsqueda de mecanismos financieros adecuados?'],
                    'n3' => ['codigo' => 'N3', 'texto' => '¿El gobierno local se caracteriza por ser más operativo y concreto, tanto a la hora de diseñar instrumentos de coordinación, sinergias en las estrategias de desarrollo turístico, basadas en los elementos comunes que ostentan (geográficos, recursos naturales compartidos, recursos culturales, socioeconómicos, etc)?'],
                    'n4' => ['codigo' => 'N4', 'texto' => '¿El gobierno local prevé estrategias de coordinación a nivel regional, y de estrategia global que se diseñe para el ámbito territorial de la región?'],
                ],
            ],
            'gestion_5' => [
                'nombre' => 'Procesos de Ordenación Territorial de los Espacios Turísticos',
                'peso' => 0.3,
                'items' => [
                    'te1' => ['codigo' => 'TE1', 'texto' => '¿El entorno territorial, es adecuado para la actividad turística a partir de procesos de vocación y potencialidad territorial?'],
                    'te2' => ['codigo' => 'TE2', 'texto' => '¿El gobierno local dimensiona adecuadamente la dotación de los servicios públicos y privados del territorio, así como de las infraestructuras existentes, para no representar una carga inasumible para el territorio y los habitantes residentes?'],
                    'te3' => ['codigo' => 'TE3', 'texto' => '¿El gobierno local da respuestas normativas expresas, que regulen los recursos turísticos artificiales (por ejemplo, centros turísticos que se creen), así como para los recursos turísticos naturales (parajes, ríos, valles, riberas, etc.), adecuando las actividades que se planifiquen en función de las capacidades del territorio y de las infraestructuras de que disponen?'],
                    'te4' => ['codigo' => 'TE4', 'texto' => '¿El gobierno local idea una oferta turística adecuada al espacio turístico?'],
                    'te5' => ['codigo' => 'TE5', 'texto' => '¿El gobierno local acomete acciones complementarias que pongan en valor el potencial del territorio como destino turístico (por ejemplo, construir infraestructuras y servicios que refuercen los existentes)?'],
                ],
            ],
        ],
    ],
];
