<?php

namespace App\Models;

use App\Models\Concerns\DeOrganizacion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Un curso que damos a un cliente. */
class Curso extends Model
{
    use DeOrganizacion;

    public const MODALIDADES = ['linea' => 'En línea', 'presencial' => 'Presencial'];

    protected $fillable = ['titulo', 'descripcion', 'modalidad', 'lugar', 'horas', 'cupo', 'asistencia_minima'];

    protected $casts = ['horas' => 'integer', 'cupo' => 'integer', 'asistencia_minima' => 'integer', 'organizacion_id' => 'integer'];

    protected $attributes = ['asistencia_minima' => 80, 'modalidad' => 'linea'];

    public function sesiones()
    {
        return $this->hasMany(CursoSesion::class)->orderBy('fecha')->orderBy('desde')->orderBy('id');
    }

    public function inscritos()
    {
        return $this->belongsToMany(User::class, 'curso_inscritos')->orderBy('name');
    }

    public function documentos()
    {
        return $this->hasMany(Documento::class)->orderBy('titulo');
    }

    public function certificados()
    {
        return $this->hasMany(Certificado::class);
    }

    public function etiquetaModalidad(): string
    {
        return self::MODALIDADES[$this->modalidad] ?? $this->modalidad;
    }

    public function lugarEsEnlace(): bool
    {
        return preg_match('#^https?://\S+$#i', (string) $this->lugar) === 1;
    }

    /** Lo ve entero quien administra el cliente; el resto, si está inscrito. */
    public function loVe(User $user): bool
    {
        return $user->esSuperadmin()
            || ($user->organizacion_id === $this->organizacion_id
                && ($user->esAdmin() || $this->inscritos()->whereKey($user->id)->exists()));
    }

    public function terminado(): bool
    {
        $ultima = $this->sesiones->last();

        return $ultima !== null && $ultima->fecha->lte(Tarea::hoy());
    }

    public function fechas(): string
    {
        [$una, $otra] = [$this->sesiones->first()?->fecha, $this->sesiones->last()?->fecha];

        return match (true) {
            $una === null    => 'Sin fechas',
            $una->eq($otra)  => $una->format('d/m/Y'),
            default          => "Del {$una->format('d/m/Y')} al {$otra->format('d/m/Y')}",
        };
    }

    /** @return array<int, int> user_id => a cuántas sesiones fue */
    public function asistencias(): array
    {
        $this->loadMissing('sesiones.asistentes');

        return $this->sesiones->flatMap(fn (CursoSesion $s) => $s->asistentes->modelKeys())->countBy()->all();
    }

    /** Las personas que ya pueden recibir su certificado y no lo tienen. */
    public function porCertificar(): Collection
    {
        if (! $this->terminado()) {
            return new Collection;
        }

        $fue    = $this->asistencias();
        $tienen = $this->certificados()->vigentes()->pluck('user_id')->all();

        return $this->inscritos()->get()->filter(fn (User $u) => ! in_array($u->id, $tienen, true)
            && ($fue[$u->id] ?? 0) * 100 >= $this->asistencia_minima * $this->sesiones->count()
            && ($fue[$u->id] ?? 0) > 0)->values();
    }
}
