<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Zona extends Model {
    protected $fillable = ['lugar_id', 'jefe_user_id', 'nombre', 'descripcion', 'imagen_path'];

    public function lugar() { return $this->belongsTo(Lugar::class); }
    public function jefe() { return $this->belongsTo(User::class, 'jefe_user_id'); }
    public function equipo() {
        return $this->belongsToMany(User::class, 'zona_equipo', 'zona_id', 'user_id')->withPivot('asignado_at');
    }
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
     * La mayúscula decide qué es nombre: «El Cajas» da EC y «Parque de las
     * Flores», PF. Las palabras de una letra también, para que «Zona A» no se
     * quede sin su A.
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
