<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'ciclo_vida' => [
        'nombre' => 'Ciclo de vida del destino',
        'categorias' => [
            'ciclo_vida_1' => [
                'nombre' => 'Exploración',
                'peso' => 1 / 7,
                'descripcion' => 'Es la fase inicial del desarrollo turístico de un destino, caracterizada por la llegada de un número reducido de visitantes que buscan experiencias auténticas y poco intervenidas. En esta etapa, no existe una estructura turística formal, la infraestructura es limitada o inexistente y la actividad turística no genera impactos significativos en el entorno ni en la comunidad local.',
                'items' => [
                    'cv_1_1' => ['codigo' => '1.1', 'titulo' => 'Flujos Turísticos Reducidos', 'texto' => 'Número limitado de visitantes, generalmente exploradores o turistas independientes.'],
                    'cv_1_2' => ['codigo' => '1.2', 'titulo' => 'Planta Turística Inexistente o Mínima', 'texto' => 'Ausencia de servicios especializados; el destino no cuenta con instalaciones desarrolladas para el turismo.'],
                    'cv_1_3' => ['codigo' => '1.3', 'titulo' => 'Baja Intervención Externa', 'texto' => 'Escasa o nula participación de inversionistas o actores externos en el desarrollo turístico.'],
                    'cv_1_4' => ['codigo' => '1.4', 'titulo' => 'Interacción Directa con la Comunidad', 'texto' => 'Relación espontánea entre visitantes y residentes, sin intermediación comercial estructurada.'],
                    'cv_1_5' => ['codigo' => '1.5', 'titulo' => 'Ausencia de Promoción Formal', 'texto' => 'El destino no cuenta con estrategias de marketing o posicionamiento turístico.'],
                ],
            ],
            'ciclo_vida_2' => [
                'nombre' => 'Implicación',
                'peso' => 1 / 7,
                'descripcion' => 'Corresponde al momento en que la comunidad local comienza a involucrarse en la actividad turística mediante la oferta de servicios básicos. Se observa un crecimiento gradual de visitantes, así como el inicio de procesos de organización y promoción del destino. La actividad turística empieza a generar impactos económicos y sociales a nivel local.',
                'items' => [
                    'cv_2_1' => ['codigo' => '2.1', 'titulo' => 'Participación de la Comunidad Local', 'texto' => 'Los residentes comienzan a ofrecer servicios turísticos básicos.'],
                    'cv_2_2' => ['codigo' => '2.2', 'titulo' => 'Desarrollo Inicial de la planta Turística', 'texto' => 'Aparición de alojamientos, restaurantes y servicios básicos.'],
                    'cv_2_3' => ['codigo' => '2.3', 'titulo' => 'Inicio de Promoción Turística', 'texto' => 'Primeras acciones de difusión del destino a nivel local o regional.'],
                    'cv_2_4' => ['codigo' => '2.4', 'titulo' => 'Organización Incipiente del Turismo', 'texto' => 'Se establecen estructuras básicas para atender la demanda.'],
                    'cv_2_5' => ['codigo' => '2.5', 'titulo' => 'Crecimiento Progresivo de Visitantes', 'texto' => 'Incremento gradual del flujo turístico.'],
                ],
            ],
            'ciclo_vida_3' => [
                'nombre' => 'Desarrollo',
                'peso' => 1 / 7,
                'descripcion' => 'Se caracteriza por un crecimiento acelerado del turismo, impulsado por la inversión externa y la expansión de infraestructura y servicios especializados. El destino adquiere visibilidad en mercados más amplios mediante estrategias de promoción intensiva. En esta etapa, el turismo comienza a transformar de manera significativa la economía, el territorio y la dinámica sociocultural.',
                'items' => [
                    'cv_3_1' => ['codigo' => '3.1', 'titulo' => 'Crecimiento Acelerado de la Demanda', 'texto' => 'Aumento significativo del número de visitantes.'],
                    'cv_3_2' => ['codigo' => '3.2', 'titulo' => 'Inversión Externa', 'texto' => 'Participación de capital nacional o internacional en la planta turística.'],
                    'cv_3_3' => ['codigo' => '3.3', 'titulo' => 'Expansión de Planta Turística y Servicios', 'texto' => 'Desarrollo de hoteles, transporte, agencias y servicios especializados.'],
                    'cv_3_4' => ['codigo' => '3.4', 'titulo' => 'Promoción Intensiva del Destino', 'texto' => 'Estrategias de marketing a gran escala.'],
                    'cv_3_5' => ['codigo' => '3.5', 'titulo' => 'Transformación del Entorno Local', 'texto' => 'Cambios en el uso del suelo y en la dinámica socioeconómica.'],
                ],
            ],
            'ciclo_vida_4' => [
                'nombre' => 'Consolidación',
                'peso' => 1 / 7,
                'descripcion' => 'Es la fase en la que el destino alcanza un alto nivel de posicionamiento y una demanda turística estable. La planta turística se encuentra desarrollada y la actividad turística se integra de manera estructural en la economía local. La gestión del destino se formaliza mediante políticas, planificación y mecanismos de gobernanza, aunque el crecimiento tiende a desacelerarse.',
                'items' => [
                    'cv_4_1' => ['codigo' => '4.1', 'titulo' => 'Alta Afluencia Turística', 'texto' => 'El destino alcanza niveles elevados y estables de visitantes.'],
                    'cv_4_2' => ['codigo' => '4.2', 'titulo' => 'Planta Turística Consolidada', 'texto' => 'Existencia de una oferta turística amplia y estructurada.'],
                    'cv_4_3' => ['codigo' => '4.3', 'titulo' => 'Dependencia Económica del Turismo', 'texto' => 'El turismo se convierte en una actividad económica principal.'],
                    'cv_4_4' => ['codigo' => '4.4', 'titulo' => 'Gestión Formal del Destino', 'texto' => 'Presencia de planificación, regulación y gobernanza turística.'],
                    'cv_4_5' => ['codigo' => '4.5', 'titulo' => 'Estabilización del Crecimiento', 'texto' => 'El ritmo de crecimiento comienza a disminuir.'],
                ],
            ],
            'ciclo_vida_5' => [
                'nombre' => 'Estancamiento',
                'peso' => 1 / 7,
                'descripcion' => 'Se presenta cuando el destino alcanza o supera su capacidad de carga, lo que genera saturación, pérdida de calidad y disminución del atractivo. La demanda se estabiliza o comienza a decrecer, y aumentan los impactos ambientales, sociales y económicos negativos. En esta etapa, el destino enfrenta una mayor presión competitiva.',
                'items' => [
                    'cv_5_1' => ['codigo' => '5.1', 'titulo' => 'Saturación del Destino', 'texto' => 'Capacidad de carga alcanzada o sobrepasada.'],
                    'cv_5_2' => ['codigo' => '5.2', 'titulo' => 'Pérdida de Atractivo', 'texto' => 'Disminución de la percepción de novedad o calidad del destino.'],
                    'cv_5_3' => ['codigo' => '5.3', 'titulo' => 'Presión Ambiental y Social', 'texto' => 'Impactos negativos sobre recursos naturales y comunidades.'],
                    'cv_5_4' => ['codigo' => '5.4', 'titulo' => 'Competencia Intensificada', 'texto' => 'Aparición de destinos más innovadores o atractivos.'],
                    'cv_5_5' => ['codigo' => '5.5', 'titulo' => 'Estancamiento o Descenso de la Demanda', 'texto' => 'Reducción o estabilización del flujo turístico.'],
                ],
            ],
            'ciclo_vida_6' => [
                'nombre' => 'Rejuvenecimiento',
                'peso' => 1 / 7,
                'descripcion' => 'Es la fase en la que el destino implementa estrategias de innovación, sostenibilidad y transformación para recuperar su competitividad. Se introducen nuevos productos turísticos, se mejora la gestión y se incorporan tecnologías y enfoques como los Destinos Turísticos Inteligentes. Esto permite reactivar la demanda y reposicionar el destino en el mercado.',
                'items' => [
                    'cv_6_1' => ['codigo' => '6.1', 'titulo' => 'Innovación de la Oferta Turística', 'texto' => 'Incorporación de nuevos productos, experiencias o segmentos de mercado.'],
                    'cv_6_2' => ['codigo' => '6.2', 'titulo' => 'Implementación de Sostenibilidad y Regeneración', 'texto' => 'Estrategias orientadas a la conservación ambiental y cultural.'],
                    'cv_6_3' => ['codigo' => '6.3', 'titulo' => 'Transformación Digital', 'texto' => 'Uso de tecnologías (DTI, Big Data, inteligencia turística).'],
                    'cv_6_4' => ['codigo' => '6.4', 'titulo' => 'Reconfiguración del Destino', 'texto' => 'Rediseño de la imagen, infraestructura o modelo de gestión.'],
                    'cv_6_5' => ['codigo' => '6.5', 'titulo' => 'Recuperación de Demanda', 'texto' => 'Incremento del flujo turístico tras la implementación de mejoras.'],
                ],
            ],
            'ciclo_vida_7' => [
                'nombre' => 'Declive',
                'peso' => 1 / 7,
                'descripcion' => 'Ocurre cuando el destino no logra adaptarse a los cambios del entorno ni implementar estrategias efectivas. Se caracteriza por una reducción sostenida de visitantes, deterioro de la infraestructura, pérdida de competitividad y disminución de la actividad económica turística, pudiendo derivar en la reconversión del destino hacia otros usos.',
                'items' => [
                    'cv_7_1' => ['codigo' => '7.1', 'titulo' => 'Reducción Sostenida de Visitantes', 'texto' => 'Disminución continua del flujo turístico.'],
                    'cv_7_2' => ['codigo' => '7.2', 'titulo' => 'Deterioro de la Planta Turística', 'texto' => 'Falta de mantenimiento o inversión.'],
                    'cv_7_3' => ['codigo' => '7.3', 'titulo' => 'Desinversión', 'texto' => 'Retiro de actores económicos del sector.'],
                    'cv_7_4' => ['codigo' => '7.4', 'titulo' => 'Pérdida de la Competitividad', 'texto' => 'El destino deja de ser atractivo frente a otros.'],
                    'cv_7_5' => ['codigo' => '7.5', 'titulo' => 'Cambio de Uso del Destino', 'texto' => 'Reconversión hacia otras actividades económicas.'],
                ],
            ],
        ],
    ],
];
