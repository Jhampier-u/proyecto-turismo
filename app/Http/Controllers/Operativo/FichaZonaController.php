<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Zona;
use App\Servicios\ExcelZona;
use App\Servicios\FichaZona;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * La ficha de la zona en PDF, y sus resultados en Excel. Está dentro del grupo con PerteneceAZona:
 * la descargan los tres roles, cada uno en sus zonas.
 */
class FichaZonaController extends Controller
{
    public function descargar($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);

        // DejaVu Sans viene con dompdf y trae ñ, tildes, «—» y «·»; las
        // fuentes base de PDF (Times, Helvetica…) no. La plantilla la declara
        // en su CSS; defaultFont cubre lo que quede sin familia. Sin
        // subconjunto, cada ficha incrusta la fuente entera y pesa cerca de
        // 1 MB.
        return Pdf::setOption(['defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true])
            ->loadView('operativo.zona.ficha-pdf', FichaZona::datos($zona))
            ->setPaper('a4')
            ->download('ficha-' . Str::slug($zona->nombre) . '.pdf');
    }

    public function excel($zonaId)
    {
        $zona = Zona::findOrFail($zonaId);

        return ExcelZona::libro($zona, Auth::user())->descargar('resultados-' . Str::slug($zona->nombre) . '.xlsx');
    }
}
