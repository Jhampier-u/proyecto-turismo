<?php
namespace App\Models;
use App\Models\Concerns\DeOrganizacion;
use Illuminate\Database\Eloquent\Model;

class Zona extends Model {
    use DeOrganizacion;

    protected $casts = ['organizacion_id' => 'integer'];

    protected $fillable = ['lugar_id', 'jefe_user_id', 'nombre', 'descripcion', 'imagen_path'];

    public function incluye(string $clave): bool
    {
        return $this->organizacion?->incluye($clave) ?? true;
    }

    public function lugar() { return $this->belongsTo(Lugar::class); }
    public function jefe() { return $this->belongsTo(User::class, 'jefe_user_id'); }
    public function equipo() {
        return $this->belongsToMany(User::class, 'zona_equipo', 'zona_id', 'user_id')->withPivot('asignado_at');
    }
    public function tareas() { return $this->hasMany(Tarea::class); }
    public function inventarios() { return $this->hasMany(Inventario::class); }
    public function camposActivos() { return $this->hasOne(PotencialidadCamposActivos::class); }

    public function involucrados()
    {
        return $this->hasMany(Involucrado::class)->orderBy('orden')->orderBy('id');
    }

    public function frecuentacionSitios()
    {
        return $this->hasMany(SitioFrecuentacion::class)->orderBy('orden')->orderBy('id');
    }

    /**
     * Las dos letras que identifican a la zona cuando no tiene foto.
     *
     * Las preposiciones se descartan siempre; los artículos y las letras
     * sueltas, solo en minúscula: «Parque de las Flores» da PF, pero «El
     * Cajas» conserva su E y «Zona A», su A.
     */
    public function iniciales(): string
    {
        $palabras = preg_split('/[^\p{L}\p{N}]+/u', (string) $this->nombre, -1, PREG_SPLIT_NO_EMPTY);

        $distintivas = array_values(array_filter($palabras, fn (string $palabra) =>
            ! in_array(mb_strtolower($palabra), ['zona', 'sector', 'de', 'del', 'al', 'en', 'con', 'por', 'para'], true)
            && ! in_array($palabra, ['el', 'la', 'los', 'las', 'a', 'y', 'e'], true)
        ));

        return mb_strtoupper(count($distintivas) > 1
            ? mb_substr($distintivas[0], 0, 1) . mb_substr($distintivas[1], 0, 1)
            : mb_substr($distintivas[0] ?? $palabras[0] ?? '', 0, 2));
    }
}
