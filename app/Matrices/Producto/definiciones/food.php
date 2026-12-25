<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'compras' => [
        'nombre' => 'Compras sostenibles',
        'categorias' => [
            'compras_1' => [
                'nombre' => 'Comida local y de temporada',
                'peso' => 0.4,
                'items' => [
                    'ct1' => ['codigo' => 'CT1', 'texto' => 'Un número cada vez mayor de productos importados han sido sustituidos por alternativas locales.'],
                    'ct2' => ['codigo' => 'CT2', 'texto' => 'Cosechamos al menos algunos productos (es decir, hierbas) de la granja/jardín de nuestro propio hotel o restaurante.'],
                    'ct3' => ['codigo' => 'CT3', 'texto' => 'Ocasionalmente organizamos semanas de campañas de temporada para aumentar el conocimiento de los productos de temporada de los huéspedes.'],
                    'ct4' => ['codigo' => 'CT4', 'texto' => 'Adaptamos nuestros menús a la temporada (por ejemplo, un menú de primavera).'],
                    'ct5' => ['codigo' => 'CT5', 'texto' => 'La proporción de productos de temporada está aumentando o ya ha alcanzado un determinado porcentaje.'],
                    'ct6' => ['codigo' => 'CT6', 'texto' => 'Asistimos a festivales gastronómicos locales o ferias gastronómicas.'],
                    'ct7' => ['codigo' => 'CT7', 'texto' => 'Estamos en contacto con productores locales e incorporamos sus productos locales a nuestra planificación del menú diario.'],
                ],
            ],
            'compras_2' => [
                'nombre' => 'Alimentos orgánicos y comercio justo',
                'peso' => 0.3,
                'items' => [
                    'ao1' => ['codigo' => 'AO1', 'texto' => 'Compramos la menor cantidad posible de alimentos no sostenibles (por ejemplo, carne de vacuno, productos transportados por aire, etc.)'],
                    'ao2' => ['codigo' => 'AO2', 'texto' => 'Buscamos etiquetas de comercio justo y orgánico.'],
                    'ao3' => ['codigo' => 'AO3', 'texto' => 'Estamos introduciendo paso a paso una política alimentaria más sostenible.'],
                    'ao4' => ['codigo' => 'AO4', 'texto' => 'La comida orgánica es una parte importante de nuestro menú.'],
                    'ao5' => ['codigo' => 'AO5', 'texto' => 'Nos preocupamos por las prácticas de comercio justo a lo largo de la cadena de suministro y evaluamos a nuestros proveedores en consecuencia.'],
                ],
            ],
            'compras_3' => [
                'nombre' => 'Construyendo redes locales',
                'peso' => 0.3,
                'items' => [
                    'rl1' => ['codigo' => 'RL1', 'texto' => 'Somos parte de redes locales.'],
                    'rl2' => ['codigo' => 'RL2', 'texto' => 'Estamos buscando cooperativas de alimentos locales existentes como proveedores de productos.'],
                    'rl3' => ['codigo' => 'RL3', 'texto' => 'Organizamos viajes de estudio a comunidades, hoteles o restaurantes con mejores prácticas e intentamos beneficiarnos de su experiencia.'],
                    'rl4' => ['codigo' => 'RL4', 'texto' => 'En nuestras redes también participan actores locales.'],
                    'rl5' => ['codigo' => 'RL5', 'texto' => 'No dependemos de un solo proveedor o minorista.'],
                    'rl6' => ['codigo' => 'RL6', 'texto' => 'Nos reunimos con nuestros socios de la red de forma regular y hemos construido relaciones sólidas.'],
                    'rl7' => ['codigo' => 'RL7', 'texto' => 'Utilizamos cuadros de mando de proveedores para evaluar a los proveedores no solo desde un punto de vista económico. (precio), sino que también tenemos en cuenta factores ambientales, sociales, de salud y culturales.'],
                ],
            ],
        ],
    ],
    'alimentos' => [
        'nombre' => 'Alimentos sostenibles',
        'categorias' => [
            'alimentos_1' => [
                'nombre' => 'Planificación de menús y preparación de alimentos sostenibles',
                'peso' => 0.5,
                'items' => [
                    'as1' => ['codigo' => 'AS1', 'texto' => 'Variamos nuestro menú e incluimos platos destacados de temporada.'],
                    'as2' => ['codigo' => 'AS2', 'texto' => 'Al menos una vez al mes ofrecemos semanas con temas especiales (p. ej., "los tomates son el centro de atención", "los frutos rojos se vuelven amarillos", "las calabazas y sus colegas", etc.).'],
                    'as3' => ['codigo' => 'AS3', 'texto' => 'Utilizamos alimentos locales, de temporada y orgánicos, así como productos de comercio justo.'],
                    'as4' => ['codigo' => 'AS4', 'texto' => 'Cocinamos platos frescos sin utilizar alimentos procesados y convenientes.'],
                    'as5' => ['codigo' => 'AS5', 'texto' => 'Pensamos primero en los productos y elegimos nuestros ingredientes cuidadosamente.'],
                    'as6' => ['codigo' => 'AS6', 'texto' => 'Nuestro menú se centra en frutas y verduras y ofrecemos un alto grado de diversidad en todas las comidas y refrigerios.'],
                    'as7' => ['codigo' => 'AS7', 'texto' => 'Utilizamos rutinas de cocina energéticamente eficientes para ahorrar agua y energía.'],
                ],
            ],
            'alimentos_2' => [
                'nombre' => 'Presentación y comunicación de alimentos',
                'peso' => 0.5,
                'items' => [
                    'ca1' => ['codigo' => 'CA1', 'texto' => 'Ofrecemos porciones y tamaños de platos reducidos en los buffets, con reposición más regular.'],
                    'ca2' => ['codigo' => 'CA2', 'texto' => 'Presentamos nuestra carta sostenible de forma atractiva.'],
                    'ca3' => ['codigo' => 'CA3', 'texto' => 'Organizamos buffets para que los alimentos más sostenibles sean el centro de atención.'],
                    'ca4' => ['codigo' => 'CA4', 'texto' => 'Presentamos tantas alternativas vegetarianas y/o veganas atractivas como sea posible.'],
                    'ca5' => ['codigo' => 'CA5', 'texto' => 'Hemos creado un ambiente agradable para comer para nuestros huéspedes.'],
                    'ca6' => ['codigo' => 'CA6', 'texto' => 'Hemos implementado una política activa de información de nuestra alimentación.'],
                    'ca7' => ['codigo' => 'CA7', 'texto' => 'Nuestra información se centra en determinadas cuestiones y está estructurada de forma clara (sin dar todos los detalles al mismo tiempo).'],
                    'ca8' => ['codigo' => 'CA8', 'texto' => 'Destacamos productores específicos y prácticas de cultivo (es decir, mediante el uso de narraciones).'],
                    'ca9' => ['codigo' => 'CA9', 'texto' => 'Informamos a nuestros huéspedes de forma positiva.'],
                ],
            ],
        ],
    ],
    'residuos' => [
        'nombre' => 'Gestión de residuos',
        'categorias' => [
            'residuos_1' => [
                'nombre' => 'Gestión de residuos',
                'peso' => 1.0,
                'items' => [
                    'gr1' => ['codigo' => 'GR1', 'texto' => 'Monitoreamos y medimos nuestro desperdicio de alimentos (sabemos dónde, cuándo, por qué y cuánto desperdicio se produce).'],
                    'gr2' => ['codigo' => 'GR2', 'texto' => 'Optimizamos la planificación de nuestro menú y recordamos que a mayor complicación, más desperdicio.'],
                    'gr3' => ['codigo' => 'GR3', 'texto' => 'Redistribuimos y reutilizamos alimentos que no se han vendido (granjas de animales).'],
                    'gr4' => ['codigo' => 'GR4', 'texto' => 'Hemos establecido buenos procedimientos de compra basados en un buen control y previsión de stock (por ejemplo, utilizamos una herramienta como un control de stock y una lista de compras).'],
                    'gr5' => ['codigo' => 'GR5', 'texto' => 'Preparamos artículos como pan, pasteles y postres en casa por lo que tenemos control de volúmenes diariamente.'],
                    'gr6' => ['codigo' => 'GR6', 'texto' => 'Ofrecemos un \'Plato Especial del día\' para poder utilizar sus productos próximos a su fecha de caducidad.'],
                    'gr7' => ['codigo' => 'GR7', 'texto' => 'Contamos con métodos para evitar el desperdicio en el buffet y en los platos de los clientes.'],
                    'gr8' => ['codigo' => 'GR8', 'texto' => 'Ofrecemos la mayor cantidad de cocina frontal/show cooking posible.'],
                    'gr9' => ['codigo' => 'GR9', 'texto' => 'Estamos considerando ofrecer diferentes tamaños de porciones para satisfacer diferentes apetitos.'],
                    'gr10' => ['codigo' => 'GR10', 'texto' => 'Evitamos comprar productos sobreenvasados.'],
                    'gr11' => ['codigo' => 'GR11', 'texto' => 'Hemos comprobado qué servicios de reciclaje se ofrecen en nuestra zona.'],
                    'gr12' => ['codigo' => 'GR12', 'texto' => 'Brindamos a los clientes la oportunidad de dar su opinión sobre problemas asociados con ciertos tipos de comidas.'],
                ],
            ],
        ],
    ],
    'estrategias' => [
        'nombre' => 'Estrategias',
        'categorias' => [
            'estrategias_1' => [
                'nombre' => 'Implementación de estrategias sostenibles',
                'peso' => 1.0,
                'items' => [
                    'es1' => ['codigo' => 'ES1', 'texto' => 'Estamos creando conciencia entre los miembros de nuestro personal y colegas sobre la importancia y los beneficios de las operaciones alimentarias sostenibles.'],
                    'es2' => ['codigo' => 'ES2', 'texto' => 'Ofrecemos educación continua y capacitación del personal sobre operaciones alimentarias sostenibles.'],
                    'es3' => ['codigo' => 'ES3', 'texto' => 'Estimulamos el proceso de cambio y alentamos a la gerencia y a los miembros del personal a innovar continuamente y mejorar las operaciones para lograr una mayor sostenibilidad.'],
                    'es4' => ['codigo' => 'ES4', 'texto' => 'Estamos trabajando en relaciones a largo plazo con nuestros proveedores.'],
                    'es5' => ['codigo' => 'ES5', 'texto' => 'Hemos creado y proporcionado herramientas de comunicación para comunicar nuestra estrategia y gama de alimentos sostenibles a nuestro personal, nuestros huéspedes y otras partes interesadas.'],
                    'es6' => ['codigo' => 'ES6', 'texto' => 'Una política alimentaria sostenible está incluida en nuestra declaración de misión.'],
                    'es7' => ['codigo' => 'ES7', 'texto' => 'Hemos establecido objetivos para todos los parámetros alimentarios sostenibles y los supervisamos periódicamente.'],
                    'es8' => ['codigo' => 'ES8', 'texto' => 'Nuestros empleados/compañeros trabajan en condiciones justas.'],
                ],
            ],
        ],
    ],
];
