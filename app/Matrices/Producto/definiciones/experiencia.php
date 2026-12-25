<?php

// Textos y pesos tomados de los Excel entregados el 25/12/2026; las erratas
// corregidas están en docs/superpowers/specs/2026-12-25-modulo-producto-design.md.
return [
    'experiencia' => [
        'nombre' => 'Experiencia turística',
        'categorias' => [
            'experiencia_1' => [
                'nombre' => 'Hedonismo',
                'peso' => 0.15,
                'descripcion' => 'Sentimientos placenteros que excitan a uno mismo: los turistas buscan emoción y disfrute mientras consumen productos y servicios turísticos.',
                'items' => [
                    'h1' => ['codigo' => 'H1', 'texto' => 'Me siento emocionado por tener una nueva experiencia a través de un viaje'],
                    'h2' => ['codigo' => 'H2', 'texto' => 'Me siento complacido, satisfecho, y consentido en las actividades desarrolladas'],
                    'h3' => ['codigo' => 'H3', 'texto' => 'Realmente disfruté de esta experiencia turística'],
                    'h4' => ['codigo' => 'H4', 'texto' => 'Fue una experiencia emocionante que no olvidaré fácilmente'],
                ],
            ],
            'experiencia_2' => [
                'nombre' => 'Novedad',
                'peso' => 0.15,
                'descripcion' => 'Una experiencia turística novedosa es una experiencia nueva, inusual o única conectada a la motivación de viaje del individuo. En el turismo de naturaleza, las motivaciones de búsqueda de novedades tienen cuatro factores: aprendizaje novedoso, aventura, relajación y alivio del aburrimiento.',
                'items' => [
                    'n1' => ['codigo' => 'N1', 'texto' => 'Sentí que fue una experiencia única en la vida y que posiblemente nunca más se vuelva a repetir'],
                    'n2' => ['codigo' => 'N2', 'texto' => 'Fue una experiencia transformadora y memorable.'],
                    'n3' => ['codigo' => 'N3', 'texto' => 'Fue una experiencia diferente de las anteriores'],
                    'n4' => ['codigo' => 'N4', 'texto' => 'Experimenté algo nuevo que no era parte de mis expectativas'],
                ],
            ],
            'experiencia_3' => [
                'nombre' => 'Cultura local',
                'peso' => 0.15,
                'descripcion' => 'Al interactuar con la población local, los turistas aumentan su comprensión de la cultura local y hacen que su experiencia de viaje sea más memorable.',
                'items' => [
                    'l1' => ['codigo' => 'L1', 'texto' => 'Experimenté de cerca la cultura local, sin la necesidad de encuentros teatralizados'],
                    'l2' => ['codigo' => 'L2', 'texto' => 'Tengo buenas impresiones sobre la gente local y sus formas cotidianas de vida'],
                    'l3' => ['codigo' => 'L3', 'texto' => 'La gente local de un destino es amigable y me trata como una persona y no una mercancía'],
                ],
            ],
            'experiencia_4' => [
                'nombre' => 'Refrescante',
                'peso' => 0.1,
                'descripcion' => 'La relajación y la renovación son uno de los factores de motivación más importantes para viajar. Después de la experiencia de viaje «la gente se siente más feliz, más saludable y más relajada».',
                'items' => [
                    'r1' => ['codigo' => 'R1', 'texto' => 'Me sentí liberado de las preocupaciones durante mi viaje'],
                    'r2' => ['codigo' => 'R2', 'texto' => 'Disfruté de la sensación de libertad y seguridad durante mi estadía'],
                    'r3' => ['codigo' => 'R3', 'texto' => 'Me sentí reconfortado después de realizar las actividades programadas'],
                    'r4' => ['codigo' => 'R4', 'texto' => 'Me sentí revitalizado por el contacto con la naturaleza'],
                ],
            ],
            'experiencia_5' => [
                'nombre' => 'Significado',
                'peso' => 0.15,
                'descripcion' => 'El significado puede explicarse como un generador de desarrollo y cambio personal humano, incluido el aprendizaje sobre uno mismo y la sociedad y el mantenimiento de buenas relaciones con los demás.',
                'items' => [
                    'm1' => ['codigo' => 'M1', 'texto' => 'Hice algo significativo para mejorar mi actitud como persona durante mi viaje'],
                    'm2' => ['codigo' => 'M2', 'texto' => 'Hice algo importante que contribuya a la conservación de la naturaleza'],
                    'm3' => ['codigo' => 'M3', 'texto' => 'Aprendí sobre mí mismo gracias al viaje'],
                ],
            ],
            'experiencia_6' => [
                'nombre' => 'Involucramiento',
                'peso' => 0.15,
                'descripcion' => 'La participación activa o el compromiso en diversas actividades conducen a experiencias turísticas memorables.',
                'items' => [
                    'i1' => ['codigo' => 'I1', 'texto' => 'Visité un lugar donde realmente quería ir'],
                    'i2' => ['codigo' => 'I2', 'texto' => 'Disfruté de actividades que realmente quería hacer'],
                    'i3' => ['codigo' => 'I3', 'texto' => 'Me interesé en las principales actividades de esta experiencia turística'],
                ],
            ],
            'experiencia_7' => [
                'nombre' => 'Conocimiento',
                'peso' => 0.15,
                'descripcion' => 'La autoeducación, que mejora los conocimientos y las habilidades, es un factor de motivación clave en los viajes a zonas de importancia histórica y cultural.',
                'items' => [
                    'k1' => ['codigo' => 'K1', 'texto' => 'Pude conocer parte de los problemas sociales que enfrenta la comunidad y cómo el turismo puede ser una herramienta de desarrollo local.'],
                    'k2' => ['codigo' => 'K2', 'texto' => 'Pude conocer otras formas de aprendizaje que contribuya a mi formación como persona y profesional'],
                    'k3' => ['codigo' => 'K3', 'texto' => 'Pude conocer realmente los beneficios que genera el turismo para la población local'],
                ],
            ],
        ],
    ],
];
