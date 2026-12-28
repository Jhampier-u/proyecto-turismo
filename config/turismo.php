<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Superadministrador inicial
    |--------------------------------------------------------------------------
    |
    | Credenciales con las que se crea la primera cuenta de superadministrador
    | cuando la base de datos está vacía. Se leen del entorno para que nunca
    | queden escritas en el repositorio.
    |
    | En Render se definen en Dashboard → Environment. Si no están definidas,
    | el seeder no crea ningún administrador y lo avisa por consola.
    |
    */

    'admin_email'    => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'admin_nombre'   => env('ADMIN_NOMBRE', 'Administrador'),

    // Código por correo en navegadores nuevos. Encenderlo sin un correo que
    // funcione deja a todos fuera.
    'codigo_acceso' => (bool) env('CODIGO_ACCESO', false),

    // Las fechas se guardan en UTC y se enseñan con la hora de aquí.
    'zona_horaria' => 'America/Guayaquil',

];
