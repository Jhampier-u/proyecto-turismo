<?php

namespace Tests\Concerns;

use App\Models\Lugar;
use App\Models\Organizacion;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Support\Facades\DB;

trait CreaClientes
{
    protected function cliente(string $nombre): Organizacion
    {
        return Organizacion::create(['nombre' => $nombre, 'tipo' => 'cantonal']);
    }

    protected function persona(int $rol, ?Organizacion $cliente = null, array $datos = []): User
    {
        return User::factory()->create($datos + ['role_id' => $rol, 'organizacion_id' => $cliente?->id]);
    }

    protected function lugarDe(Organizacion $cliente, string $nombre = 'Centro'): Lugar
    {
        return Lugar::forceCreate([
            'organizacion_id' => $cliente->id, 'nombre' => $nombre, 'provincia_id' => DB::table('provincias')->value('id'),
        ]);
    }

    protected function zonaDe(Organizacion $cliente, ?User $jefe = null, string $nombre = 'Zona'): Zona
    {
        return Zona::forceCreate([
            'organizacion_id' => $cliente->id, 'nombre' => $nombre, 'jefe_user_id' => $jefe?->id,
            'lugar_id' => $this->lugarDe($cliente, "Lugar de {$nombre}")->id,
        ]);
    }
}
