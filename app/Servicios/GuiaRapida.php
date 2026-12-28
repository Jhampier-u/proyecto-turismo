<?php

namespace App\Servicios;

/** Los primeros pasos de cada rol. Los nombres de los botones son los de la aplicación. */
final class GuiaRapida
{
    /** @var array<string, array{nombre: string, pasos: array<string, string>}> */
    public const ROLES = [
        'admin' => [
            'nombre' => 'Administración',
            'pasos'  => [
                'Crea los lugares'           => 'En «Lugares», añade los cantones o parroquias donde vas a trabajar.',
                'Crea las zonas'             => 'En «Zonas», pulsa «Nueva Zona» y elige su lugar. Una zona es el territorio que se evalúa.',
                'Invita a quien las dirige'  => 'En «Usuarios», escribe su correo y elige la zona. Le llega un enlace que sirve una sola vez.',
                'Sigue el avance'            => 'En «Panel Admin» ves qué zonas necesitan atención y cuántas matrices están validadas.',
                'Descarga los resultados'    => 'Entra en una zona para bajar su ficha en PDF o sus resultados en Excel.',
                'Pide ayuda'                 => 'En «Organización» puedes dejar que soporte vea tus zonas durante un día. En «Formación» puedes pedir una tutoría.',
            ],
        ],
        'jefe' => [
            'nombre' => 'Jefe de zona',
            'pasos'  => [
                'Reúne a tu equipo'          => 'En «Mi equipo», añade a quien ya tiene cuenta o invítalo por correo.',
                'Reparte el trabajo'         => 'Entra en la zona y pulsa «Repartir tareas». Marca las matrices, elige a la persona y pon una fecha.',
                'Ajusta la Potencialidad'    => 'Desactiva los criterios que no existen en tu territorio antes de que el equipo empiece.',
                'Revisa lo que te piden'     => 'En «Por validar» están las matrices terminadas. Valídalas, o devuélvelas con un comentario.',
                'Lee los resultados'         => 'Una matriz validada cuenta en la ficha de la zona. Si hay que corregirla, se puede reabrir.',
                'Compara tus zonas'          => 'Con dos o más zonas, «Comparar zonas» pone sus resultados lado a lado.',
            ],
        ],
        'equipo' => [
            'nombre' => 'Equipo de campo',
            'pasos'  => [
                'Mira tus tareas'            => 'En «Mis Zonas» ves primero lo que tienes a tu cargo y para cuándo.',
                'Prepara la salida'          => 'Si tu organización tiene las fichas de campo, imprímelas desde «Formación».',
                'Registra los recursos'      => 'En «Inventario de recursos», añade cada atractivo o servicio con su ubicación y sus fotos.',
                'Responde las matrices'      => 'Puedes guardar un borrador y seguir después. La barra lateral dice cuánto falta.',
                'Pide la validación'         => 'Con todo respondido, pide que la validen. Te avisamos cuando la validen o la devuelvan.',
            ],
        ],
    ];
}
