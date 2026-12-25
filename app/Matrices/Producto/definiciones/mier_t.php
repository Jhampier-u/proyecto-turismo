<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2026; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'mier' => [
        'nombre' => 'Evaluación del recurso',
        'categorias' => [
            'mier_1' => [
                'nombre' => 'Atractivo Turístico',
                'peso' => 0.2,
                'descripcion' => 'Capacidad intrínseca del recurso para motivar el desplazamiento del turista, basada en sus valores naturales, culturales o simbólicos.',
                'items' => [
                    'mt_1_1' => ['codigo' => '1.1', 'titulo' => 'Singularidad', 'texto' => 'Grado en que el recurso es único o poco común en relación con otros destinos.'],
                    'mt_1_2' => ['codigo' => '1.2', 'titulo' => 'Valor Escénico', 'texto' => 'Calidad estética del paisaje o entorno visual.'],
                    'mt_1_3' => ['codigo' => '1.3', 'titulo' => 'Valor Cultural/Simbólico', 'texto' => 'Importancia histórica, cultural o identitaria del recurso.'],
                    'mt_1_4' => ['codigo' => '1.4', 'titulo' => 'Autenticidad', 'texto' => 'Nivel de originalidad y preservación de las características propias del recurso.'],
                ],
            ],
            'mier_2' => [
                'nombre' => 'Accesibilidad',
                'peso' => 0.1,
                'descripcion' => 'Facilidad con la que los visitantes pueden llegar y desplazarse dentro del recurso turístico.',
                'items' => [
                    'mt_2_1' => ['codigo' => '2.1', 'titulo' => 'Vías de Acceso', 'texto' => 'Calidad y disponibilidad de rutas (terrestres, aéreas, fluviales).'],
                    'mt_2_2' => ['codigo' => '2.2', 'titulo' => 'Señalización', 'texto' => 'Existencia y claridad de señalética turística.'],
                    'mt_2_3' => ['codigo' => '2.3', 'titulo' => 'Conectividad', 'texto' => 'Disponibilidad de transporte y conexión con otros destinos.'],
                    'mt_2_4' => ['codigo' => '2.4', 'titulo' => 'Accesibilidad Universal', 'texto' => 'Condiciones para personas con movilidad reducida o necesidades especiales.'],
                ],
            ],
            'mier_3' => [
                'nombre' => 'Planta Turística',
                'peso' => 0.15,
                'descripcion' => 'Conjunto de actores, empresas y organizaciones que proveen servicios directos al turista, determinando la calidad de la experiencia y el nivel de competitividad del destino.',
                'items' => [
                    'mt_3_1' => ['codigo' => '3.1', 'titulo' => 'Alojamiento', 'texto' => 'Disponibilidad, diversidad, calidad y categorización de establecimientos de hospedaje.'],
                    'mt_3_2' => ['codigo' => '3.2', 'titulo' => 'Restauración', 'texto' => 'Oferta gastronómica, calidad del servicio, identidad culinaria y condiciones sanitarias.'],
                    'mt_3_3' => ['codigo' => '3.3', 'titulo' => 'Intermediación', 'texto' => 'Presencia y funcionamiento de agencias de viajes, operadores turísticos y plataformas de comercialización.'],
                    'mt_3_4' => ['codigo' => '3.4', 'titulo' => 'Transportación Turística', 'texto' => 'Servicios de transporte orientados al turismo (traslados, tours, conectividad interna).'],
                    'mt_3_5' => ['codigo' => '3.5', 'titulo' => 'Guianza Turística', 'texto' => 'Disponibilidad, capacitación y certificación de guías turísticos.'],
                    'mt_3_6' => ['codigo' => '3.6', 'titulo' => 'Servicios Complementarios', 'texto' => 'Servicios adicionales que enriquecen la experiencia turística (artesanías, comercio turístico, actividades recreativas, servicios culturales, entre otros).'],
                ],
            ],
            'mier_4' => [
                'nombre' => 'Estado de Conservación',
                'peso' => 0.1,
                'descripcion' => 'Condición física, ambiental y funcional del recurso en relación con su preservación y mantenimiento.',
                'items' => [
                    'mt_4_1' => ['codigo' => '4.1', 'titulo' => 'Integridad Física', 'texto' => 'Estado estructural o material del recurso.'],
                    'mt_4_2' => ['codigo' => '4.2', 'titulo' => 'Conservación Ambiental', 'texto' => 'Nivel de protección de ecosistemas y biodiversidad.'],
                    'mt_4_3' => ['codigo' => '4.3', 'titulo' => 'Riesgos', 'texto' => 'Presencia de amenazas naturales o antrópicas que afecten su sostenibilidad.'],
                ],
            ],
            'mier_5' => [
                'nombre' => 'Uso Turístico',
                'peso' => 0.15,
                'descripcion' => 'Capacidad del recurso/atractivo turístico para ser aprovechado de manera efectiva, organizada y sostenible, considerando las condiciones operativas, la diversificación de actividades y la preparación del espacio para recibir visitantes.',
                'items' => [
                    'mt_5_1' => ['codigo' => '5.1', 'titulo' => 'Diversificación de Actividades', 'texto' => 'Capacidad para ofrecer múltiples experiencias turísticas (naturaleza, cultura, aventura, educación, etc.), que amplíen su atractivo y reduzcan la dependencia de un solo tipo de uso.'],
                    'mt_5_2' => ['codigo' => '5.2', 'titulo' => 'Estacionalidad', 'texto' => 'Grado de variación en la afluencia de visitantes a lo largo del año y su impacto en la gestión del recurso (concentración y flujos).'],
                    'mt_5_3' => ['codigo' => '5.3', 'titulo' => 'Facilidades Turísticas', 'texto' => 'Conjunto de elementos físicos y funcionales que facilitan la experiencia del visitante dentro del recurso (senderos, miradores, centros de interpretación o recepción, entre otros).'],
                    'mt_5_4' => ['codigo' => '5.4', 'titulo' => 'Capacidad de Recepción', 'texto' => 'Nivel de preparación del recurso para recibir, atender y gestionar visitantes sin afectar negativamente la experiencia ni el entorno.'],
                ],
            ],
            'mier_6' => [
                'nombre' => 'Gestión y Gobernanza',
                'peso' => 0.1,
                'descripcion' => 'Nivel de articulación, organización y capacidad institucional para la planificación, regulación y gestión del recurso turístico, incluyendo el marco de políticas públicas, la participación de actores y los mecanismos de control que orientan su desarrollo sostenible.',
                'items' => [
                    'mt_6_1' => ['codigo' => '6.1', 'titulo' => 'Planificación Turística', 'texto' => 'Existencia y calidad de instrumentos de planificación (planes de desarrollo turístico, planes de manejo, ordenamiento territorial).'],
                    'mt_6_2' => ['codigo' => '6.2', 'titulo' => 'Política Turística', 'texto' => 'Grado de existencia, coherencia y aplicación de políticas públicas turísticas a nivel local, regional o nacional que inciden en el recurso.'],
                    'mt_6_3' => ['codigo' => '6.3', 'titulo' => 'Participación Local', 'texto' => 'Nivel de involucramiento y articulación entre: Comunidad local, Sector público, Sector privado y Academia.'],
                    'mt_6_4' => ['codigo' => '6.4', 'titulo' => 'Regulación', 'texto' => 'Existencia y cumplimiento de normativas: Regulación del uso turístico, Control de actividades y Supervisión de prestadores.'],
                    'mt_6_5' => ['codigo' => '6.5', 'titulo' => 'Gestión Institucional', 'texto' => 'Capacidad operativa de las entidades responsables: Coordinación interinstitucional, Recursos técnicos y humanos y Continuidad en la gestión.'],
                ],
            ],
            'mier_7' => [
                'nombre' => 'Sostenibilidad Turística',
                'peso' => 0.05,
                'descripcion' => 'Capacidad del recurso/atractivo turístico para mantenerse y evolucionar en el tiempo, asegurando el equilibrio entre la conservación ambiental, el bienestar sociocultural y la viabilidad económica, incorporando además principios de turismo regenerativo y economía circular.',
                'items' => [
                    'mt_7_1' => ['codigo' => '7.1', 'titulo' => 'Sostenibilidad Ambiental', 'texto' => 'Uso responsable de los recursos naturales y conservación de los ecosistemas.'],
                    'mt_7_2' => ['codigo' => '7.2', 'titulo' => 'Sostenibilidad Sociocultural', 'texto' => 'Respeto, valorización y fortalecimiento de la identidad cultural y el tejido social local.'],
                    'mt_7_3' => ['codigo' => '7.3', 'titulo' => 'Sostenibilidad Económica', 'texto' => 'Capacidad del recurso para generar beneficios económicos sostenidos y equitativos.'],
                    'mt_7_4' => ['codigo' => '7.4', 'titulo' => 'Turismo Regenerativo', 'texto' => 'Capacidad del recurso turístico para restaurar, mejorar o regenerar los sistemas naturales y sociales donde se inserta.'],
                    'mt_7_5' => ['codigo' => '7.5', 'titulo' => 'Economía Circular', 'texto' => 'Grado en que el recurso y sus actividades turísticas incorporan principios de reducción, reutilización y reciclaje, optimizando el uso de recursos.'],
                ],
            ],
            'mier_8' => [
                'nombre' => 'Innovación y Experiencia Turística',
                'peso' => 0.1,
                'descripcion' => 'Capacidad del recurso para integrar innovación, tecnología y diseño de experiencias memorables, alineadas con el modelo de destinos turísticos inteligentes.',
                'items' => [
                    'mt_8_1' => ['codigo' => '8.1', 'titulo' => 'Experiencia Turística', 'texto' => 'Nivel de satisfacción, emoción e inmersión del visitante.'],
                    'mt_8_2' => ['codigo' => '8.2', 'titulo' => 'Digitalización', 'texto' => 'Uso de herramientas digitales en promoción y gestión.'],
                    'mt_8_3' => ['codigo' => '8.3', 'titulo' => 'Inteligencia Turística', 'texto' => 'Uso de datos para la toma de decisiones.'],
                    'mt_8_4' => ['codigo' => '8.4', 'titulo' => 'Innovación', 'texto' => 'Implementación de nuevas ideas, productos o servicios turísticos.'],
                ],
            ],
            'mier_9' => [
                'nombre' => 'Infraestructura de Soporte',
                'peso' => 0.05,
                'descripcion' => 'Conjunto de elementos físicos y sistemas estructurales que sustentan el funcionamiento del destino, garantizando condiciones básicas y de apoyo para el desarrollo de la actividad turística.',
                'items' => [
                    'mt_9_1' => ['codigo' => '9.1', 'titulo' => 'Básica', 'texto' => 'Corresponde a los sistemas esenciales que permiten la habitabilidad y operación del territorio (servicios básicos y seguridad).'],
                    'mt_9_2' => ['codigo' => '9.2', 'titulo' => 'De Apoyo', 'texto' => 'Conjunto de equipamientos y facilidades que complementan la actividad turística y mejoran la experiencia del visitante (aeropuertos, terminales de pasajeros, hospitales, entre otros).'],
                    'mt_9_3' => ['codigo' => '9.3', 'titulo' => 'Tecnológica', 'texto' => 'Conjunto de sistemas digitales y tecnológicos que permiten la conectividad, gestión de información y desarrollo de destinos turísticos inteligentes.'],
                ],
            ],
        ],
    ],
];
