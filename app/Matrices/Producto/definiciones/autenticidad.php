<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2025; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'autenticidad' => [
        'nombre' => 'Autenticidad',
        'categorias' => [
            'autenticidad_1' => [
                'nombre' => 'Autenticidad basada en los objetos',
                'peso' => 0.6,
                'items' => [
                    'ao1' => ['codigo' => 'AO1', 'texto' => 'La arquitectura vernácula de la localidad se caracteriza por la presencia de elementos auténticos en su construcción.'],
                    'ao2' => ['codigo' => 'AO2', 'texto' => 'Es adecuada la conservación de aquellas particularidades paisajísticas del territorio.'],
                    'ao3' => ['codigo' => 'AO3', 'texto' => 'Es adecuada la adaptación del espacio territorial para el uso turístico'],
                    'ao4' => ['codigo' => 'AO4', 'texto' => 'La localidad se integra al paisaje, el cual ofrece otros lugares interesantes para poder visitar.'],
                    'ao5' => ['codigo' => 'AO5', 'texto' => 'La información brindada sobre la localidad es adecuada e interesante.'],
                ],
            ],
            'autenticidad_2' => [
                'nombre' => 'Autenticidad existencial',
                'peso' => 0.4,
                'items' => [
                    'ae1' => ['codigo' => 'AE1', 'texto' => 'He disfrutado de los eventos y actividades que se celebran en una localidad.'],
                    'ae2' => ['codigo' => 'AE2', 'texto' => 'He disfrutado de una experiencia única en la que me he sentido transportado al pasado.'],
                    'ae3' => ['codigo' => 'AE3', 'texto' => 'He disfrutado de un ambiente relajado y tranquilo durante la visita.'],
                ],
            ],
        ],
    ],
    'satisfaccion' => [
        'nombre' => 'Satisfacción',
        'categorias' => [
            'satisfaccion_1' => [
                'nombre' => 'Satisfacción de atributos',
                'peso' => 0.6,
                'items' => [
                    'sa1' => ['codigo' => 'SA1', 'texto' => 'La localidad presenta condiciones de accesibilidad, limpieza y seguridad.'],
                    'sa2' => ['codigo' => 'SA2', 'texto' => 'La comunidad se caracteriza por su ambiente tranquilo y de descanso'],
                    'sa3' => ['codigo' => 'SA3', 'texto' => 'El territorio cuenta con recursos turísticos y visitables.'],
                    'sa4' => ['codigo' => 'SA4', 'texto' => 'La comunidad cuenta con servicio de alojamiento con características locales y con precios con relación a la calidad percibida.'],
                    'sa5' => ['codigo' => 'SA5', 'texto' => 'La comunidad cuenta con servicio de alimentación que rescata tradiciones gastronómicas locales y con precios con relación a la calidad percibida.'],
                    'sa6' => ['codigo' => 'SA6', 'texto' => 'El territorio cuenta con una variedad de productos locales que contribuyen a fomentar el consumo de alimentos locales.'],
                    'sa7' => ['codigo' => 'SA7', 'texto' => 'Se cuenta con la presencia de tiendas para comprar productos típicos y souvenirs a precios con relación a la calidad percibida.'],
                    'sa8' => ['codigo' => 'SA8', 'texto' => 'La comunidad cuenta con actividades y eventos culturales periódicamente.'],
                    'sa9' => ['codigo' => 'SA9', 'texto' => 'La comunidad local se caracteriza por su trato amable hacia los turistas.'],
                    'sa10' => ['codigo' => 'SA10', 'texto' => 'Los prestadores de servicios turísticos se caracterizan por su atención en el servicio prestado.'],
                ],
            ],
            'satisfaccion_2' => [
                'nombre' => 'Satisfacción global',
                'peso' => 0.4,
                'items' => [
                    'sg1' => ['codigo' => 'SG1', 'texto' => 'He disfrutado mucho la visita a la comunidad local'],
                    'sg2' => ['codigo' => 'SG2', 'texto' => 'La elección de visitar el destino fue la correcta'],
                    'sg3' => ['codigo' => 'SG3', 'texto' => 'Es exactamente lo que necesitaba y que estaba esperando como parte de mi experiencia de viaje'],
                ],
            ],
        ],
    ],
    'lealtad' => [
        'nombre' => 'Lealtad',
        'categorias' => [
            'lealtad_1' => [
                'nombre' => 'Lealtad',
                'peso' => 1.0,
                'items' => [
                    'l1' => ['codigo' => 'L1', 'texto' => 'Me gusta visitar la comunidad'],
                    'l2' => ['codigo' => 'L2', 'texto' => 'Este destino sería mi primera opción para unas vacaciones'],
                    'l3' => ['codigo' => 'L3', 'texto' => 'En general, soy fiel a este destino'],
                    'l4' => ['codigo' => 'L4', 'texto' => 'Recomendaría a otras personas que visiten la comunidad'],
                    'l5' => ['codigo' => 'L5', 'texto' => 'Repetiré mi visita a la comunidad visitada'],
                    'l6' => ['codigo' => 'L6', 'texto' => 'Recomendaré mi experiencia a través de Internet (webs, redes sociales, blog)'],
                ],
            ],
        ],
    ],
];
