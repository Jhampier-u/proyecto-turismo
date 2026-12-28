<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Lo que dice no se lee del curso ni de la cuenta: es la copia del día en que se emitió. */
class Certificado extends Model
{
    /** Sin 0/O ni 1/I/L: se copia a mano desde el papel. */
    private const LETRAS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = ['curso_id', 'user_id', 'organizacion_id', 'nombre', 'curso', 'organizacion', 'modalidad', 'horas', 'desde', 'hasta'];

    protected $casts = ['desde' => 'date', 'hasta' => 'date', 'anulado_at' => 'datetime', 'horas' => 'integer', 'user_id' => 'integer', 'organizacion_id' => 'integer'];

    protected static function booted(): void
    {
        static::creating(function (self $certificado) {
            $certificado->codigo = implode('', array_map(
                fn () => self::LETRAS[random_int(0, strlen(self::LETRAS) - 1)], range(1, 12)
            ));
        });
    }

    public function scopeVigentes(Builder $consulta): void
    {
        $consulta->whereNull('anulado_at');
    }

    /** Acepta el código con guiones, espacios o en minúsculas. */
    public static function buscar(string $codigo): ?self
    {
        return self::where('codigo', strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $codigo)))->first();
    }

    public function codigoLegible(): string
    {
        return implode('-', str_split($this->codigo, 4));
    }

    public function enlace(): string
    {
        return route('certificado.ver', ['codigo' => $this->codigoLegible()]);
    }

    public function fechas(): string
    {
        return $this->desde->eq($this->hasta)
            ? "el {$this->desde->format('d/m/Y')}"
            : "del {$this->desde->format('d/m/Y')} al {$this->hasta->format('d/m/Y')}";
    }

    public function loDescarga(User $user): bool
    {
        return $user->esSuperadmin() || $user->id === $this->user_id
            || ($user->esAdmin() && $user->organizacion_id === $this->organizacion_id);
    }
}
