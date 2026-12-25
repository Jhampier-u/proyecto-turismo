<?php

namespace App\Models;

use App\Matrices\ValoracionTerritorial;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluacionValoracionTerritorial extends Model
{
    use HasFactory;

    protected $table = 'evaluaciones_valoracion_territorial';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'ct_total' => 'float',
            'uc_total' => 'float',
        ];
    }

    public function __construct(array $attributes = [])
    {
        // Los 21 criterios se declaran una sola vez, en la definición del
        // instrumento; repetirlos aquí sería una segunda fuente de verdad.
        $this->fillable = array_merge(
            ['zona_id', 'user_id', 'estado', 'ct_total', 'uc_total'],
            array_keys(ValoracionTerritorial::todos())
        );

        parent::__construct($attributes);
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cuadrante según los cuatro definidos en el instrumento original.
     *
     * Se deriva en vez de almacenarse: el VTT sí guardaba su resultado y por eso
     * podía quedar desfasado respecto a los datos que lo originaban.
     */
    public function getCuadranteAttribute(): string
    {
        return self::cuadranteDe($this->ct_total, $this->uc_total);
    }

    /**
     * El cuadrante de un par CT/UC cualquiera, sin modelo: lo usa la leyenda
     * de la ficha PDF para nombrar cada esquina del plano. Nunca es null: un
     * total null compara como 0 y cae por debajo del umbral, como siempre ha
     * hecho el accesor.
     *
     * Se clasifican las cifras que se enseñan, con dos decimales: un 0.999 se
     * lee «1.00» y no puede quedar por debajo del corte.
     */
    public static function cuadranteDe(?float $ct, ?float $uc): string
    {
        $ct = round((float) $ct, 2) >= ValoracionTerritorial::UMBRAL;
        $uc = round((float) $uc, 2) >= ValoracionTerritorial::UMBRAL;

        return match (true) {
            $ct && $uc   => 'Territorio a Priorizar para el Turismo IV',
            !$ct && $uc  => 'Territorio con Limitación II',
            $ct && !$uc  => 'Territorio con Limitación III',
            default      => 'Territorio No Apto para el Turismo',
        };
    }
}
