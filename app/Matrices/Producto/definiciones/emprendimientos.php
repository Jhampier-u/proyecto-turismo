<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'operacion' => [
        'nombre' => 'Operación',
        'categorias' => [
            'operacion_1' => [
                'nombre' => 'Proteger y conservar los valores naturales y culturales',
                'peso' => 0.5,
                'items' => [
                    'op_c1' => ['codigo' => 'C1', 'texto' => '¿Cuáles son los valores naturales del territorio, teniendo en cuenta las especies y el hábitat en el cual se desarrollan?'],
                    'op_c2' => ['codigo' => 'C2', 'texto' => '¿Cuáles son los valores culturales del territorio teniendo en cuenta el patrimonio cultural, los artefactos y los valores no físicos?'],
                    'op_c3' => ['codigo' => 'C3', 'texto' => '¿Cuál es la capacidad de los valores naturales y culturales para sostener los impactos del desarrollo y la actividad de los visitantes a lo largo del tiempo? ¿Existen limitaciones o vulnerabilidades específicas?'],
                    'op_c4' => ['codigo' => 'C4', 'texto' => '¿La construcción y operación de las instalaciones para proyectos turísticos impactarían los valores naturales del territorio? ¿Se podrían mitigar adecuadamente los impactos? ¿Sería posible no lograr ningún impacto neto o ninguna degradación de los valores naturales del sitio?'],
                    'op_c5' => ['codigo' => 'C5', 'texto' => '¿Se requerirían estrategias para proteger áreas de hábitat sensibles y/o evitar actividades en áreas vulnerables o altamente valoradas?'],
                ],
            ],
            'operacion_2' => [
                'nombre' => 'Acceso e idoneidad del sitio',
                'peso' => 0.5,
                'items' => [
                    'op_a1' => ['codigo' => 'A1', 'texto' => '¿Utilizaría la operación de cualquier proyecto turístico áreas previamente perturbadas cuando sea posible?'],
                    'op_a2' => ['codigo' => 'A2', 'texto' => '¿Se proporcionará acceso al sitio utilizando caminos y senderos existentes cuando sea posible?'],
                    'op_a3' => ['codigo' => 'A3', 'texto' => '¿El desarrollo y la actividad estarían ubicados en hábitats de menor valor en lugar de áreas de alta conservación?'],
                    'op_a4' => ['codigo' => 'A4', 'texto' => '¿Evitarían las instalaciones de Turismo de Naturaleza y las actividades asociadas áreas de alta conservación, zonas ribereñas y pendientes estrechas y empinadas?'],
                    'op_a5' => ['codigo' => 'A5', 'texto' => '¿Habría una demarcación clara de la huella de desarrollo, incluidas barreras apropiadas para limitar la actividad a áreas estabilizadas y designadas?'],
                ],
            ],
        ],
    ],
    'diseno' => [
        'nombre' => 'Diseño',
        'categorias' => [
            'diseno_1' => [
                'nombre' => 'El diseño del sitio es compatible con el paisaje',
                'peso' => 0.5,
                'items' => [
                    'di_d1' => ['codigo' => 'D1', 'texto' => 'Al planificar el diseño del sitio, ¿predominarían las características del paisaje y las instalaciones ecoturísticas se integrarían en el entorno circundante'],
                    'di_d2' => ['codigo' => 'D2', 'texto' => '¿El diseño y distribución de las instalaciones de turismo de naturaleza maximizarían el uso de las características del paisaje y las formaciones geológicas naturales del sitio?'],
                    'di_d3' => ['codigo' => 'D3', 'texto' => '¿Prevalecerían las vistas, sonidos y aromas naturales en toda la instalación de turismo de naturaleza?'],
                    'di_d4' => ['codigo' => 'D4', 'texto' => '¿Se consideraría dispersar o concentrar las instalaciones para lograr un impacto ambiental mínimo?'],
                    'di_d5' => ['codigo' => 'D5', 'texto' => '¿Se tendría en cuenta el microclima del sitio y cómo se pueden utilizar factores como la orientación, la exposición, la elevación y el viento para maximizar el confort de los visitantes sin depender de sistemas mecánicos?'],
                    'di_d6' => ['codigo' => 'D6', 'texto' => '¿La disposición y el diseño serían apropiados con respecto a cualquier riesgo de incendio forestal o inundación en el sitio?'],
                ],
            ],
            'diseno_2' => [
                'nombre' => 'El diseño y la apariencia de las instalaciones son compatibles con el paisaje y las condiciones locales',
                'peso' => 0.5,
                'items' => [
                    'di_i1' => ['codigo' => 'I1', 'texto' => '¿Las instalaciones integran tanto el aspecto como la orientación para proporcionar aislamiento, ventilación, calefacción y refrigeración pasivas?'],
                    'di_i2' => ['codigo' => 'I2', 'texto' => '¿Las características del paisaje se reflejarían en el diseño a través de la escala, la forma, el color y la textura de la instalación ecoturística?'],
                    'di_i3' => ['codigo' => 'I3', 'texto' => '¿El estilo arquitectónico y los materiales de las instalaciones reflejarían aspectos de la cultura tradicional?'],
                    'di_i4' => ['codigo' => 'I4', 'texto' => '¿Se basaría la filosofía general de diseño de la instalación de ecoturismo en un diseño sensible al clima y un fuerte sentido de pertenencia?'],
                    'di_i5' => ['codigo' => 'I5', 'texto' => '¿Se diseñaría la instalación de ecoturismo de manera que no domine las características del paisaje? ¿Se han utilizado conceptos de \'biomímesis\', como alojamiento estilo casa en un árbol o cabañas con el color y la forma de las rocas circundantes?'],
                    'di_i6' => ['codigo' => 'I6', 'texto' => '¿El paisajismo futuro utilizará especies locales que requieran un mantenimiento mínimo y sean esencialmente autosuficientes?'],
                    'di_i7' => ['codigo' => 'I7', 'texto' => '¿Apuntaría la instalación de turismo sostenible a que cuanto más pequeño es mejor, optimizando el uso y la flexibilidad de los espacios para minimizar el tamaño del edificio y los recursos asociados necesarios para la construcción?'],
                    'di_i8' => ['codigo' => 'I8', 'texto' => '¿Serían visibles en todo el sitio características de sustentabilidad como materiales reciclados, sistemas eficientes de agua y energía y prácticas de minimización de desechos?'],
                    'di_i9' => ['codigo' => 'I9', 'texto' => '¿Se consideraría que la reutilización adaptativa de las estructuras existentes refleja parte de la historia del sitio?'],
                ],
            ],
        ],
    ],
    'huella' => [
        'nombre' => 'Huella ambiental',
        'categorias' => [
            'huella_1' => [
                'nombre' => 'Los métodos de construcción de instalaciones ecoturísticas son de bajo impacto',
                'peso' => 0.25,
                'items' => [
                    'hu_h1' => ['codigo' => 'H1', 'texto' => '¿Se minimizarían la perturbación y la limpieza del hábitat durante la construcción mediante tecnologías de mejores prácticas para áreas ambiental y culturalmente sensibles?'],
                    'hu_h2' => ['codigo' => 'H2', 'texto' => '¿Se limitaría la huella del desarrollo durante la construcción, evitando impactos en las áreas circundantes y el hábitat?'],
                    'hu_h3' => ['codigo' => 'H3', 'texto' => '¿Se considerarían tecnologías de construcción modulares, prefabricadas y fáciles de ensamblar para reducir los impactos relacionados con la construcción?'],
                    'hu_h4' => ['codigo' => 'H4', 'texto' => '¿Se considerarían prácticas de construcción y materiales livianos pero duraderos de origen local?'],
                    'hu_h5' => ['codigo' => 'H5', 'texto' => '¿Se utilizarían materiales renovables, duraderos, no tóxicos y ambientalmente sustentables en toda la instalación de ecoturismo?'],
                    'hu_h6' => ['codigo' => 'H6', 'texto' => '¿Se desarrollarían estrategias para limitar los contaminantes y toxinas que llegan al sitio durante la construcción?'],
                    'hu_h7' => ['codigo' => 'H7', 'texto' => '¿Se gestionarían los flujos de desechos durante la construcción mediante la reutilización de materiales en el sitio que se encuentran dentro de la zona de desarrollo (por ejemplo, suelos, vegetación, materiales fabricados)?'],
                ],
            ],
            'huella_2' => [
                'nombre' => 'Se emplean prácticas de conservación de energía',
                'peso' => 0.25,
                'items' => [
                    'hu_e1' => ['codigo' => 'E1', 'texto' => '¿Se desarrollaría una estrategia de eficiencia energética para la construcción y operación de la instalación de ecoturismo minimizando los requisitos de energía, utilizando electrodomésticos de bajo consumo y generando energía renovable en el sitio?'],
                    'hu_e2' => ['codigo' => 'E2', 'texto' => '¿Se consideraría el uso de tecnologías de energía pasiva para calefacción y refrigeración naturales a través del diseño de la instalación de ecoturismo (por ejemplo, ventilación natural, sombra y calefacción solar)?'],
                    'hu_e3' => ['codigo' => 'E3', 'texto' => '¿Se consideraría la integración de prácticas de concienciación, conservación y eficiencia energética en la operación de las instalaciones de ecoturismo y la experiencia de los visitantes?'],
                    'hu_e4' => ['codigo' => 'E4', 'texto' => '¿Se consideraría el uso de tecnologías de energía renovable que se adapten mejor al sitio y tengan beneficios durante todo el ciclo de vida (por ejemplo, sin impactos adversos importantes por instalación o altos costos de mantenimiento)?'],
                ],
            ],
            'huella_3' => [
                'nombre' => 'Se emplean prácticas de conservación del agua',
                'peso' => 0.25,
                'items' => [
                    'hu_a1' => ['codigo' => 'A1', 'texto' => '¿Se minimizaría el agua requerida por el sitio para las necesidades de los visitantes y la operación de las instalaciones?'],
                    'hu_a2' => ['codigo' => 'A2', 'texto' => '¿Se considerarían prácticas de diseño urbano sensibles al agua, como tanques de agua de lluvia, reciclaje in situ de agua/aguas residuales, pantanos y cuencas de biorretención para el tratamiento del agua y aparatos eficientes en el uso del agua?'],
                    'hu_a3' => ['codigo' => 'A3', 'texto' => '¿Se considerarían estrategias para proteger las aguas superficiales y subterráneas mediante enfoques de mejores prácticas para el manejo de contaminantes y desechos en la escorrentía de aguas pluviales y el transporte de sedimentos? Por ejemplo, ¿se han considerado tecnologías de biofiltración y trampas de sedimentos?'],
                    'hu_a4' => ['codigo' => 'A4', 'texto' => '¿Se integrarían prácticas de concienciación, conservación y eficiencia del agua en la operación de las instalaciones y en la experiencia de los visitantes?'],
                ],
            ],
            'huella_4' => [
                'nombre' => 'Se minimiza la generación de residuos',
                'peso' => 0.25,
                'items' => [
                    'hu_r1' => ['codigo' => 'R1', 'texto' => '¿Sería viable una \'estrategia hacia cero residuos\' para la operación de ecoturismo con el objetivo final de que no se introduzca nada en las instalaciones de ecoturismo que no sea duradero, biodegradable o reciclable?'],
                    'hu_r2' => ['codigo' => 'R2', 'texto' => '¿La instalación \'evitaría, reduciría, reutilizaría o reciclaría\', identificando actividades y servicios asociados con la instalación ecoturística que puedan generar menos residuos?'],
                    'hu_r3' => ['codigo' => 'R3', 'texto' => '¿El operador de ecoturismo se asociaría con la comunidad local para implementar las mejores prácticas de separación y gestión de residuos, incluido el compostaje de residuos biodegradables (si corresponde)?'],
                    'hu_r4' => ['codigo' => 'R4', 'texto' => '¿La instalación proporcionaría instalaciones de manejo de desechos en el sitio para procesar recursos reutilizables y reciclables y garantizar que los desechos peligrosos no se liberen al medio ambiente?'],
                    'hu_r5' => ['codigo' => 'R5', 'texto' => '¿Propondría la instalación de ecoturismo gestionar el alcantarillado y los efluentes según los estándares de mejores prácticas sin impactos en el sitio?'],
                ],
            ],
        ],
    ],
    'conservacion' => [
        'nombre' => 'Conservación',
        'categorias' => [
            'conservacion_1' => [
                'nombre' => 'Contribuciones a la rehabilitación y restauración in situ',
                'peso' => 0.5,
                'items' => [
                    'co_v1' => ['codigo' => 'V1', 'texto' => '¿Se desarrollarían estrategias para rehabilitar áreas previamente impactadas y degradadas, y áreas actualmente ajardinadas con especies exóticas cuando sea apropiado?'],
                    'co_v2' => ['codigo' => 'V2', 'texto' => '¿Se desarrollarían estrategias para rehabilitar progresivamente las áreas impactadas por la construcción y operación de la instalación?'],
                    'co_v3' => ['codigo' => 'V3', 'texto' => '¿Habría tierra disponible para descansar y rehabilitar áreas de uso intensivo o impactadas con el tiempo?'],
                ],
            ],
            'conservacion_2' => [
                'nombre' => 'Contribuciones a la gestión del parque',
                'peso' => 0.5,
                'items' => [
                    'co_g1' => ['codigo' => 'G1', 'texto' => '¿Habría un compromiso de asociarse con la administración de la comunidad y los propietarios tradicionales para lograr resultados compartidos para el parque, por ejemplo, asistencia para preservar y restaurar áreas impactadas del área natural o protegida, investigación y monitoreo, atraer estudios especializados, trabajar con voluntarios y proporcionar financiamiento?'],
                    'co_g2' => ['codigo' => 'G2', 'texto' => '¿Habría un compromiso para emprender o contribuir a la investigación/monitoreo de \'límites aceptables de cambio\' para especies casi amenazadas, vulnerables y en peligro de extinción impactadas por las visitas y las operaciones de las instalaciones?'],
                    'co_g3' => ['codigo' => 'G3', 'texto' => '¿La gestión de operaciones de ecoturismo emprendería un autocontrol para mejorar continuamente y minimizar el impacto de las operaciones utilizando sistemas de gestión ambiental?'],
                ],
            ],
        ],
    ],
    'comunidades' => [
        'nombre' => 'Comunidades locales',
        'categorias' => [
            'comunidades_1' => [
                'nombre' => 'Compartir los beneficios del ecoturismo con los propietarios tradicionales',
                'peso' => 0.3,
                'items' => [
                    'cl_b1' => ['codigo' => 'B1', 'texto' => '¿Se buscaría el respaldo y la participación de los propietarios tradicionales en la operación de ecoturismo, incluida la orientación y la participación en la interpretación y las experiencias de los visitantes?'],
                    'cl_b2' => ['codigo' => 'B2', 'texto' => '¿Se respetarían el patrimonio cultural y los valores del sitio a través de experiencias interpretativas sensibles para los visitantes y asociaciones para contribuir a las medidas de preservación y protección a largo plazo de estos valores?'],
                    'cl_b3' => ['codigo' => 'B3', 'texto' => '¿La operación ecoturística propuesta sería compatible con los usos culturales del sitio?'],
                ],
            ],
            'comunidades_2' => [
                'nombre' => 'Compartir los beneficios del ecoturismo con las comunidades vecinas',
                'peso' => 0.4,
                'items' => [
                    'cl_bc1' => ['codigo' => 'BC1', 'texto' => '¿Se llevaría a cabo un diálogo continuo con los residentes vecinos y las organizaciones comunitarias para comprender sus actitudes hacia el sitio y sus impactos (positivos y negativos) y para informar la mejora continua?'],
                    'cl_bc2' => ['codigo' => 'BC2', 'texto' => '¿Se ajustaría la operación de turismo de naturaleza propuesta a los usos existentes del área (y áreas adyacentes), como recreación, producción de agua, servicios paisajísticos, pastoreo y residencial?'],
                    'cl_bc3' => ['codigo' => 'BC3', 'texto' => '¿Sería compatible la operación de ecoturismo con las actividades turísticas existentes en la comunidad local y el uso comunitario del sitio?'],
                    'cl_bc4' => ['codigo' => 'BC4', 'texto' => '¿La operación de ecoturismo proporcionaría un mejor acceso y disfrute comunitario a las áreas naturales o espacio rural?'],
                ],
            ],
            'comunidades_3' => [
                'nombre' => 'Desarrollo económico local y regional',
                'peso' => 0.3,
                'items' => [
                    'cl_d1' => ['codigo' => 'D1', 'texto' => '¿Se identificarían los beneficios económicos para las comunidades circundantes, por ejemplo, adquisición local de alimentos y materiales, construcción, reparaciones y mantenimiento, propietarios tradicionales y artes y artesanías de la comunidad local para que los visitantes los compren (si corresponde)?'],
                    'cl_d2' => ['codigo' => 'D2', 'texto' => '¿Se brindarían oportunidades de empleo y capacitación a la comunidad local?'],
                    'cl_d3' => ['codigo' => 'D3', 'texto' => '¿Se emprendería una asociación con la comunidad para maximizar los beneficios del turismo, incluidas actividades compartidas en torno a festivales y eventos, y recorridos por empresas/industrias locales?'],
                ],
            ],
        ],
    ],
    'visitantes' => [
        'nombre' => 'Experiencia de los visitantes',
        'categorias' => [
            'visitantes_1' => [
                'nombre' => 'Interpretación adecuada de los valores naturales y culturales',
                'peso' => 0.5,
                'items' => [
                    'ex_nc1' => ['codigo' => 'NC1', 'texto' => '¿Se compartiría con los visitantes información relevante a través de procesos de investigación sobre el sitio a través de guías debidamente calificados?'],
                    'ex_nc2' => ['codigo' => 'NC2', 'texto' => '¿Se identificarían las características ambientales y culturales especiales o únicas del sitio y se incorporarían a la experiencia del visitante a través de prácticas turísticas responsables, por ejemplo, observación de vida silvestre que no interfiera con los patrones de alimentación o reproducción?'],
                    'ex_nc3' => ['codigo' => 'NC3', 'texto' => '¿Habría algún desarrollo de oportunidades y programas educativos relacionados con los valores estéticos, científicos y culturales del sitio utilizando técnicas interpretativas como la educación cultural por parte de los propietarios tradicionales o la participación activa de los visitantes en la restauración del sitio?'],
                ],
            ],
            'visitantes_2' => [
                'nombre' => 'Criterios de actividades y experiencias de visitantes sensibles y responsables',
                'peso' => 0.5,
                'items' => [
                    'ex_ar1' => ['codigo' => 'AR1', 'texto' => '¿Qué estrategias se emplearán para informar a los visitantes sobre las costumbres y expectativas de los propietarios tradicionales con respecto al uso del sitio, particularmente en relación con los recursos culturales?'],
                    'ex_ar2' => ['codigo' => 'AR2', 'texto' => '¿Se implementarán estrategias para prevenir la intrusión deliberada y regular en el hábitat de la vida silvestre?'],
                    'ex_ar3' => ['codigo' => 'AR3', 'texto' => '¿Se han considerado zonas de actividad y zonas de amortiguamiento para proteger áreas de hábitat sensibles y gestionar el uso de los visitantes y el hacinamiento de los sitios?'],
                    'ex_ar4' => ['codigo' => 'AR4', 'texto' => '¿Se brindará al personal concientización y educación sobre los valores naturales y culturales del sitio y actividades apropiadas para los visitantes para apoyar los resultados de conservación?'],
                ],
            ],
        ],
    ],
];
