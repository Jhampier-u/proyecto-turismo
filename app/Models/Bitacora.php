<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quién entró, a quién se invitó y qué permisos cambiaron. */
class Bitacora extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'bitacora';

    protected $fillable = ['organizacion_id', 'user_id', 'texto'];

    public static function anotar(?int $organizacionId, ?User $quien, string $texto): void
    {
        self::create(['organizacion_id' => $organizacionId, 'user_id' => $quien?->id, 'texto' => mb_substr($texto, 0, 255)]);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
