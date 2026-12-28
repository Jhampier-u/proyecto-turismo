<?php

namespace App\Models;

use App\Matrices\Producto\Catalogo;
use App\Matrices\Registro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Qué puede usar un cliente, cuánto y hasta cuándo. */
class Licencia extends Model
{
    /** Días que todo sigue funcionando después de vencer. */
    public const GRACIA = 30;

    public const PRODUCTO = 'producto';

    /** El manual y las fichas de campo de lo contratado. No es una matriz. */
    public const DOCUMENTACION = 'documentacion';

    /** Con cuántos días de antelación se avisa. */
    private const AVISOS = [7, 30, 60];

    protected $fillable = ['plan', 'herramientas', 'max_zonas', 'max_personas', 'inicio', 'fin'];

    protected $casts = [
        'herramientas' => 'array', 'inicio' => 'date', 'fin' => 'date',
        'max_zonas' => 'integer', 'max_personas' => 'integer', 'avisada' => 'integer',
    ];

    /** @return array<string, string> lo que se contrata: clave => nombre */
    public static function herramientasDisponibles(): array
    {
        return array_map(fn (array $e) => $e['nombre'], Registro::matrices()) + [
            self::DOCUMENTACION => 'Manual y fichas de campo',
            self::PRODUCTO      => 'Producto (en desarrollo, solo pilotos)',
        ];
    }

    public function organizacion()
    {
        return $this->belongsTo(Organizacion::class);
    }

    /** @param string $clave la de una matriz de cualquier módulo, o la del módulo Producto */
    public function incluye(string $clave): bool
    {
        $clave = isset(Catalogo::ENTRADAS[$clave]) ? self::PRODUCTO : $clave;

        return match (true) {
            $clave === 'inventario' => true,
            // Un resultado derivado viene con lo que lo calcula.
            isset(Registro::ENTRADAS[$clave]) && Registro::ENTRADAS[$clave]['depende_de'] !== []
                => array_diff(Registro::ENTRADAS[$clave]['depende_de'], $this->herramientas) === [],
            default => in_array($clave, $this->herramientas, true),
        };
    }

    /** @return list<string> las matrices incluidas, de los dos módulos */
    public function matrices(): array
    {
        return array_values(array_filter(array_keys(Registro::matrices() + Catalogo::ENTRADAS), $this->incluye(...)));
    }

    /** Negativo si ya venció. El día de fin todavía vale. */
    public function diasQueQuedan(): int
    {
        return (int) Tarea::hoy()->diffInDays($this->fin);
    }

    public function vencida(): bool
    {
        return $this->diasQueQuedan() < 0;
    }

    public function soloLectura(): bool
    {
        return $this->diasQueQuedan() < -self::GRACIA;
    }

    public function finDeGracia(): Carbon
    {
        return $this->fin->copy()->addDays(self::GRACIA);
    }

    /** Por qué aviso va: 60, 30 o 7 días, -1 al vencer, -2 en solo lectura; null si falta más. */
    public function hito(): ?int
    {
        $dias = $this->diasQueQuedan();

        return match (true) {
            $this->soloLectura() => -2,
            $dias < 0            => -1,
            default              => collect(self::AVISOS)->first(fn (int $limite) => $dias <= $limite),
        };
    }

    public function situacion(): string
    {
        $dias = $this->diasQueQuedan();
        $fin  = $this->fin->format('d/m/Y');

        return match (true) {
            $this->soloLectura()    => "Venció el {$fin}. Ahora solo se puede ver y descargar.",
            $dias < 0               => "Venció el {$fin}. Todo sigue funcionando hasta el {$this->finDeGracia()->format('d/m/Y')}.",
            $dias === 0             => 'Vence hoy.',
            $dias === 1             => 'Vence mañana.',
            $this->hito() !== null  => "Vence el {$fin}, en {$dias} días.",
            default                 => "Vale hasta el {$fin}.",
        };
    }
}
