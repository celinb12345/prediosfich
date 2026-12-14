<?php

// Ruta en el proyecto: app/Http/Middleware/HandleInertiaRequests.php
// Reemplaza el archivo completo. Cambio: prop compartida "avisos.solicitudes_pendientes".

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            // Avisos guardados con ->with('exito', '...') en el controlador
            'flash' => [
                'exito' => fn () => $request->session()->get('exito'),
                'advertencia' => fn () => $request->session()->get('advertencia'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            // Contador de solicitudes pendientes del usuario que inició sesión
            'avisos' => [
                'solicitudes_pendientes' => fn () => $this->solicitudesPendientes($request),
                // Campana: notificaciones sin leer
                'notificaciones_no_leidas' => fn () => $request->user()
                    ? DB::table('notificaciones')->where('user_id', $request->user()->id)->whereNull('leida_at')->count()
                    : 0,
            ],
        ]);
    }

    private function solicitudesPendientes(Request $request): int
    {
        $user = $request->user();

        if (! $user || ! $user->persona_id) {
            return 0;
        }

        return DB::table('solicitudes')
            ->where('persona_id', $user->persona_id)
            ->where('estado', 'pendiente')
            ->count();
    }
}
