<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

// Cierra las sesiones de un usuario (tabla "sessions", con SESSION_DRIVER=database).
class Sesiones
{
    /**
     * @param  string|null  $excepto  ID de la sesión que se conserva (la de quien hace el cambio).
     */
    public static function cerrarDe(int $userId, ?string $excepto = null): void
    {
        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $userId)
            ->when($excepto !== null, fn ($q) => $q->where('id', '!=', $excepto))
            ->delete();
    }
}
