<?php

namespace App\Servicios;

use App\Mail\Mensaje;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class Correo
{
    /**
     * Si el mensaje salió de verdad. Un fallo del correo no puede tirar la
     * página: quien llama decide qué ofrecer en su lugar.
     */
    public static function enviar(string $a, Mensaje $mensaje): bool
    {
        try {
            Mail::to($a)->send($mensaje);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        // 'log' y 'array' no fallan, pero tampoco envían.
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
