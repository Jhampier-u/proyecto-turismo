<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2026; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'porter' => [
        'nombre' => 'Fuerzas de Porter',
        'categorias' => [
            'porter_1' => [
                'nombre' => 'Rivalidad entre Competidores Existentes',
                'peso' => 0.2,
                'descripcion' => 'Es la fuerza central del modelo. Se refiere a la intensidad de la competencia entre las empresas que ya operan en el mercado (hoteles, agencias de viajes, aerolíneas). En turismo, si hay muchos hoteles de la misma categoría en un solo destino, la rivalidad es alta y suele derivar en "guerras de precios", lo que reduce los márgenes de beneficio.',
                'items' => [
                    'po_1_1' => ['codigo' => '1.1', 'titulo' => 'Número de Competidores', 'texto' => 'Cantidad de actores que ofrecen productos o servicios similares dentro del mismo mercado turístico, lo que incide directamente en el nivel de competencia.'],
                    'po_1_2' => ['codigo' => '1.2', 'titulo' => 'Tasa de Crecimiento del Mercado', 'texto' => 'Ritmo de expansión de la demanda turística; un crecimiento bajo o estancado incrementa la competencia por captar clientes.'],
                    'po_1_3' => ['codigo' => '1.3', 'titulo' => 'Diferenciación del Producto Turístico', 'texto' => 'Grado en que un destino o producto turístico se distingue de otros mediante atributos únicos como cultura, naturaleza, innovación o experiencia.'],
                    'po_1_4' => ['codigo' => '1.4', 'titulo' => 'Costos Fijos Elevados', 'texto' => 'Inversiones permanentes necesarias para operar (infraestructura, mantenimiento), que presionan a mantener altos niveles de ocupación o demanda.'],
                    'po_1_5' => ['codigo' => '1.5', 'titulo' => 'Estrategias Competitivas', 'texto' => 'Conjunto de acciones implementadas por los actores del sector para posicionarse en el mercado, como precios, promoción, innovación o digitalización.'],
                    'po_1_6' => ['codigo' => '1.6', 'titulo' => 'Estacionalidad de la Demanda', 'texto' => 'Variación de la demanda turística en determinados periodos del año, que influye en la intensidad de la competencia.'],
                ],
            ],
            'porter_2' => [
                'nombre' => 'Poder de Negociación de los Clientes',
                'peso' => 0.2,
                'descripcion' => 'Es la capacidad que tienen los viajeros para influir en los precios y la calidad de los servicios. En turismo, hoy en día, gracias a internet y plataformas de comparación, el visitante tiene un poder muy alto. Puede comparar opciones en segundos y elegir la más barata o la mejor puntuada, obligando a las empresas a ser más competitivas.',
                'items' => [
                    'po_2_1' => ['codigo' => '2.1', 'titulo' => 'Acceso a la Información', 'texto' => 'Nivel de disponibilidad de datos y referencias (plataformas digitales, reseñas) que permiten al visitante comparar opciones antes de decidir.'],
                    'po_2_2' => ['codigo' => '2.2', 'titulo' => 'Sensibilidad al Precio', 'texto' => 'Grado en que el costo influye en la decisión del visitante al seleccionar un destino o servicio.'],
                    'po_2_3' => ['codigo' => '2.3', 'titulo' => 'Disponibilidad de Alternativas', 'texto' => 'Existencia de otros destinos o productos turísticos que pueden satisfacer la misma necesidad.'],
                    'po_2_4' => ['codigo' => '2.4', 'titulo' => 'Nivel de Exigencia', 'texto' => 'Expectativas del visitante en términos de calidad, servicio, sostenibilidad y experiencia.'],
                    'po_2_5' => ['codigo' => '2.5', 'titulo' => 'Volumen de Compra', 'texto' => 'Capacidad de los clientes para influir en el mercado según la cantidad de consumo (individual, grupal o masivo).'],
                    'po_2_6' => ['codigo' => '2.6', 'titulo' => 'Cambio de Preferencias', 'texto' => 'Variaciones en los intereses y comportamientos del visitante, influenciadas por tendencias sociales, tecnológicas o ambientales.'],
                ],
            ],
            'porter_3' => [
                'nombre' => 'Poder de Negociación de los Proveedores',
                'peso' => 0.2,
                'descripcion' => 'Se refiere a cuánto control tienen quienes suministran los insumos o servicios necesarios (buscadores de vuelos, sistemas de reservas, transportistas locales, servicios de catering). En turismo, si un hotel depende exclusivamente de una sola plataforma (como Booking.com) para obtener clientes, el proveedor tiene un poder alto y puede imponer comisiones elevadas.',
                'items' => [
                    'po_3_1' => ['codigo' => '3.1', 'titulo' => 'Número de Proveedores', 'texto' => 'Cantidad de actores que ofrecen insumos o servicios al sector turístico, lo que determina el nivel de dependencia.'],
                    'po_3_2' => ['codigo' => '3.2', 'titulo' => 'Especialización', 'texto' => 'Grado de diferenciación o exclusividad de los servicios ofrecidos por los proveedores.'],
                    'po_3_3' => ['codigo' => '3.3', 'titulo' => 'Costos de Cambio', 'texto' => 'Dificultad o costo asociado a sustituir un proveedor por otro.'],
                    'po_3_4' => ['codigo' => '3.4', 'titulo' => 'Integración Vertical', 'texto' => 'Nivel en que los proveedores controlan varias etapas de la cadena de valor turística.'],
                    'po_3_5' => ['codigo' => '3.5', 'titulo' => 'Dependencia', 'texto' => 'Grado en que las organizaciones o destinos turísticos requieren de proveedores específicos para operar.'],
                ],
            ],
            'porter_4' => [
                'nombre' => 'Amenaza de Nuevos Competidores',
                'peso' => 0.2,
                'descripcion' => 'Es la facilidad o dificultad con la que nuevas empresas pueden empezar a competir en el destino. En turismo, se analiza mediante las "barreras de entrada". Por ejemplo, abrir un hotel de lujo requiere mucha inversión (barrera alta), pero crear una experiencia de "tour a pie" por la ciudad requiere poco capital (barrera baja/amenaza alta).',
                'items' => [
                    'po_4_1' => ['codigo' => '4.1', 'titulo' => 'Barreras de Entrada', 'texto' => 'Obstáculos económicos, técnicos o legales que limitan el ingreso de nuevos competidores al mercado.'],
                    'po_4_2' => ['codigo' => '4.2', 'titulo' => 'Acceso a Canales de Comercialización', 'texto' => 'Facilidad para utilizar medios de distribución y venta, como plataformas digitales o agencias.'],
                    'po_4_3' => ['codigo' => '4.3', 'titulo' => 'Posicionamiento', 'texto' => 'Nivel de reconocimiento y reputación de los destinos existentes frente a nuevos competidores.'],
                    'po_4_4' => ['codigo' => '4.4', 'titulo' => 'Economías a Escala', 'texto' => 'Ventajas en costos que tienen los actores consolidados al operar a mayor escala.'],
                    'po_4_5' => ['codigo' => '4.5', 'titulo' => 'Acceso a Tecnología', 'texto' => 'Disponibilidad de herramientas digitales y sistemas que facilitan la operación y gestión turística.'],
                    'po_4_6' => ['codigo' => '4.6', 'titulo' => 'Regulación', 'texto' => 'Normativas y políticas que regulan la actividad turística y condicionan el ingreso al mercado.'],
                ],
            ],
            'porter_5' => [
                'nombre' => 'Amenaza de Productos Sustitutivos',
                'peso' => 0.2,
                'descripcion' => 'Aparece cuando existen alternativas que satisfacen la misma necesidad del cliente pero de una forma distinta. En turismo, un sustituto de un hotel tradicional es Airbnb. Un sustituto de un viaje de vacaciones al extranjero podría ser el "turismo de proximidad" o incluso formas de entretenimiento digital (realidad virtual) que compitan por el presupuesto de ocio del cliente.',
                'items' => [
                    'po_5_1' => ['codigo' => '5.1', 'titulo' => 'Destinos Alternativos', 'texto' => 'Otros lugares que pueden satisfacer necesidades similares del visitante.'],
                    'po_5_2' => ['codigo' => '5.2', 'titulo' => 'Relación Calidad-Precio', 'texto' => 'Comparación entre beneficios y costo que ofrecen los productos sustitutos frente al destino analizado.'],
                    'po_5_3' => ['codigo' => '5.3', 'titulo' => 'Innovación', 'texto' => 'Desarrollo de nuevas experiencias o modalidades turísticas que pueden reemplazar la oferta tradicional.'],
                    'po_5_4' => ['codigo' => '5.4', 'titulo' => 'Tendencias de Consumo', 'texto' => 'Cambios en las preferencias del mercado que impulsan la sustitución de productos turísticos.'],
                    'po_5_5' => ['codigo' => '5.5', 'titulo' => 'Facilidad de Sustitución', 'texto' => 'Nivel de esfuerzo requerido por el visitante para cambiar de opción o destino.'],
                ],
            ],
        ],
    ],
];
