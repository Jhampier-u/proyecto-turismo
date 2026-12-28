<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un archivo que subimos: de la biblioteca, o material de un curso. */
class Documento extends Model
{
    public const EXTENSIONES = ['pdf', 'docx', 'xlsx', 'pptx', 'jpg', 'png'];

    /** En KB. El Dockerfile tiene que admitirlo. */
    public const MAXIMO = 20480;

    protected $fillable = ['curso_id', 'titulo', 'ruta', 'extension', 'tamano', 'con_manual'];

    protected $casts = ['con_manual' => 'boolean', 'tamano' => 'integer'];

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function loVe(User $user): bool
    {
        return match (true) {
            $user->esSuperadmin()     => true,
            // La relación lleva el filtro del cliente: el curso de otro llega vacío.
            $this->curso_id !== null  => $this->curso?->loVe($user) === true,
            $this->con_manual         => $user->organizacion?->incluye(Licencia::DOCUMENTACION) === true,
            default                   => true,
        };
    }

    /** Sin Number::fileSize: pide la extensión intl, que no está en todas las máquinas. */
    public function peso(): string
    {
        $kb = $this->tamano / 1024;

        return strtoupper($this->extension) . ', ' . ($kb < 1024
            ? max(1, (int) round($kb)) . ' KB'
            : number_format($kb / 1024, 1, ',', '.') . ' MB');
    }
}
