<?php

namespace App\Http\Controllers\Formacion;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\Certificado;
use App\Servicios\Pdfs;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificadoController extends Controller
{
    public function ver(Request $request)
    {
        $codigo = $this->filtro($request, 'codigo');

        return view('formacion.certificado', [
            'codigo'      => $codigo,
            'certificado' => $codigo === '' ? null : Certificado::buscar($codigo),
        ]);
    }

    public function descargar(Request $request, Certificado $certificado)
    {
        abort_unless($certificado->loDescarga($request->user()) && $certificado->anulado_at === null, 404);

        return Pdfs::descargar('formacion.pdf.certificado', ['c' => $certificado],
            'certificado-' . (Str::slug($certificado->nombre) ?: $certificado->id) . '.pdf', 'landscape');
    }

    public function anular(Request $request, Certificado $certificado)
    {
        if ($certificado->anulado_at === null) {
            $certificado->forceFill(['anulado_at' => now()])->save();
            Bitacora::anotar($certificado->organizacion_id, $request->user(), "Anuló el certificado de {$certificado->nombre}");
        }

        return back()->with('success', 'Certificado anulado.');
    }
}
