<?php

// Ruta en el proyecto: app/Support/Notificar.php (nuevo)
// Crea notificaciones para usuarios, por rol o por persona (solicitante).

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Notificar
{
    /**
     * @param  array<int>  $userIds
     */
    public static function aUsuarios(array $userIds, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?string $clave = null): void
    {
        $ahora = now();
        $filas = collect($userIds)->unique()->filter()->map(fn ($id) => [
            'user_id' => $id,
            'tipo' => $tipo,
            'titulo' => mb_substr($titulo, 0, 150),
            'mensaje' => $mensaje,
            'url' => $url,
            'clave' => $clave,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ])->values()->all();

        if ($filas !== []) {
            // Si la clave ya existe para ese usuario, no se repite.
            DB::table('notificaciones')->insertOrIgnore($filas);
        }
    }

    /**
     * @param  array<string>  $roles  Ej: ['Secretaría General', 'Decano']
     */
    public static function aRoles(array $roles, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?string $clave = null): void
    {
        $ids = DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->whereIn('r.descripcion', $roles)
            ->where('u.activo', true)
            ->pluck('u.id')
            ->all();

        self::aUsuarios($ids, $tipo, $titulo, $mensaje, $url, $clave);
    }

    public static function aPersona(?int $personaId, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?string $clave = null): void
    {
        if (! $personaId) {
            return;
        }

        $ids = DB::table('users')->where('persona_id', $personaId)->where('activo', true)->pluck('id')->all();

        self::aUsuarios($ids, $tipo, $titulo, $mensaje, $url, $clave);
    }
}
