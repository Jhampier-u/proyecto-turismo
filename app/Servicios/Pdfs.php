<?php

namespace App\Servicios;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class Pdfs
{
    /** DejaVu Sans trae ñ, tildes, «—» y «·»; con subconjunto no pesa 1 MB: ver FichaZonaController. */
    public static function descargar(string $vista, array $datos, string $nombre, string $orientacion = 'portrait'): Response
    {
        return Pdf::setOption(['defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true])
            ->loadView($vista, $datos)->setPaper('a4', $orientacion)->download($nombre);
    }
}
