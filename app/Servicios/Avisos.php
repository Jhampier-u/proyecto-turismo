<?php

namespace App\Servicios;

use App\Mail\Mensaje;
use App\Models\Aviso;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Support\Facades\Auth;

final class Avisos
{
    /**
     * Con $agrupar, quien ya recibió un correo del mismo tipo hace menos de una
     * hora y no lo ha leído no recibe otro: diez matrices seguidas son un correo.
     *
     * @param iterable<User|null> $personas
     */
    public static function dar(iterable $personas, string $tipo, string $texto, ?string $ruta = null, ?string $detalle = null, bool $incluirme = false, bool $agrupar = false): void
    {
        foreach ($personas as $persona) {
            // Nadie necesita que le cuenten lo que acaba de hacer.
            if ($persona === null || (! $incluirme && $persona->id === Auth::id())) {
                continue;
            }

            $yaAvisada = $agrupar && Aviso::where('user_id', $persona->id)->where('tipo', $tipo)
                ->whereNull('leido_at')->where('created_at', '>', now()->subHour())->exists();

            $aviso = Aviso::create(['user_id' => $persona->id, 'tipo' => $tipo, 'texto' => $texto, 'detalle' => $detalle, 'ruta' => $ruta]);

            if (! $yaAvisada && isset(Aviso::CON_CORREO[$tipo]) && ! in_array($tipo, $persona->sin_correo ?? [], true)) {
                $asunto  = mb_strimwidth($texto, 0, 120, '…');
                $mensaje = new Mensaje($asunto, array_values(array_filter([
                    $asunto === $texto ? null : $texto, $detalle === null ? null : "«{$detalle}»", 'En «Mi cuenta» eliges qué avisos te llegan por correo.',
                ])), 'Abrir', route('avisos.abrir', $aviso));

                // Después de responder: un correo lento no hace esperar a quien guarda.
                defer(fn () => Correo::enviar($persona->email, $mensaje));
            }
        }
    }

    public static function zona(User $persona, Zona $zona, bool $asignada): void
    {
        self::dar([$persona], 'zona', match (true) {
            $asignada && $persona->esJefe() => "Ahora diriges la zona {$zona->nombre}.",
            $asignada                       => "Ahora estás en el equipo de {$zona->nombre}.",
            $persona->esJefe()              => "Ya no diriges la zona {$zona->nombre}.",
            default                         => "Ya no estás en el equipo de {$zona->nombre}.",
        }, $asignada ? route('operativo.zona.panel', $zona->id, false) : null);
    }
}
