<?php

// Ruta en el proyecto: app/Http/Controllers/Panel/NotificacionController.php
// Reemplaza el archivo completo (base: main + fases 1 a 3 de seguridad).
// Cambio de seguridad: "abrir" solo redirige a rutas internas de la aplicación.

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificacionController extends Controller
{
    public const TIPOS = [
        'entrega' => 'Entrega de predio',
        'recepcion' => 'Recepción de predio',
        'solicitud' => 'Solicitud nueva',
        'pago' => 'Comprobante de pago',
        'aprobacion' => 'Solicitud aprobada',
        'rechazo' => 'Solicitud rechazada',
    ];

    /** Página "Ver todas" con filtros. */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $filtros = [
            'estado' => (string) $request->query('estado', ''),
            'tipo' => (string) $request->query('tipo', ''),
            'desde' => (string) $request->query('desde', ''),
            'hasta' => (string) $request->query('hasta', ''),
            'buscar' => trim((string) $request->query('buscar', '')),
        ];

        $lista = Notificacion::where('user_id', $user->id)
            ->when($filtros['estado'] === 'no_leidas', fn ($q) => $q->whereNull('leida_at'))
            ->when($filtros['estado'] === 'leidas', fn ($q) => $q->whereNotNull('leida_at'))
            ->when($filtros['tipo'] !== '', fn ($q) => $q->where('tipo', $filtros['tipo']))
            ->when($filtros['desde'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filtros['desde']))
            ->when($filtros['hasta'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filtros['hasta']))
            ->when($filtros['buscar'] !== '', function ($q) use ($filtros) {
                $texto = '%'.mb_strtolower($filtros['buscar']).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(titulo) LIKE ?', [$texto])->orWhereRaw('LOWER(mensaje) LIKE ?', [$texto]));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Notificacion $n) => $this->formato($n));

        return Inertia::render('panel/notificaciones/Index', [
            'usuario' => ['name' => $user->name, 'rol' => $user->rol?->descripcion],
            'notificaciones' => $lista,
            'filtros' => $filtros,
            'tipos' => self::TIPOS,
        ]);
    }

    /** Para la campana: contador y últimas 10. GET /panel/notificaciones/resumen */
    public function resumen(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        return response()->json([
            'no_leidas' => Notificacion::where('user_id', $userId)->whereNull('leida_at')->count(),
            'ultimas' => Notificacion::where('user_id', $userId)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(fn (Notificacion $n) => $this->formato($n)),
        ]);
    }

    /** Marca una como leída y abre su enlace (solo si es una ruta interna). */
    public function abrir(Request $request, Notificacion $notificacion): RedirectResponse
    {
        abort_unless((int) $notificacion->user_id === (int) $request->user()->id, 403);

        if (! $notificacion->leida_at) {
            $notificacion->update(['leida_at' => now()]);
        }

        return $this->esRutaInterna($notificacion->url)
            ? redirect($notificacion->url)
            : back();
    }

    public function leerTodas(Request $request): RedirectResponse
    {
        Notificacion::where('user_id', $request->user()->id)->whereNull('leida_at')->update(['leida_at' => now()]);

        return back();
    }

    /** Borra una notificación. */
    public function destroy(Request $request, Notificacion $notificacion): RedirectResponse
    {
        abort_unless((int) $notificacion->user_id === (int) $request->user()->id, 403);
        $notificacion->delete();

        return back();
    }

    /** Borra todas las ya leídas. */
    public function limpiarLeidas(Request $request): RedirectResponse
    {
        Notificacion::where('user_id', $request->user()->id)->whereNotNull('leida_at')->delete();

        return back();
    }

    // Solo "/ruta" dentro de la aplicación. Rechaza URL externas, "//host" y "/\host".
    private function esRutaInterna(?string $url): bool
    {
        return $url !== null
            && str_starts_with($url, '/')
            && ! str_starts_with($url, '//')
            && ! str_starts_with($url, '/\\');
    }

    private function formato(Notificacion $n): array
    {
        return [
            'id' => $n->id,
            'tipo' => $n->tipo,
            'tipo_texto' => self::TIPOS[$n->tipo] ?? $n->tipo,
            'titulo' => $n->titulo,
            'mensaje' => $n->mensaje,
            'url' => $n->url,
            'leida' => $n->leida_at !== null,
            'hace' => $n->created_at->locale('es')->diffForHumans(),
            'fecha' => $n->created_at->format('d/m/Y H:i'),
        ];
    }
}
