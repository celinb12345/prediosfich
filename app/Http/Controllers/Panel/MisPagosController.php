<?php

// Ruta en el proyecto: app/Http/Controllers/Panel/MisPagosController.php
// Reemplaza el archivo completo. Sin cuotas ni QR: el cliente o estudiante paga al contado
// subiendo su comprobante. Queda pendiente hasta que el Decano apruebe.

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReservasFaltantes;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MisPagosController extends Controller
{
    public function index(Request $request): Response
    {
        $usuario = $request->user();
        $personaId = $usuario->persona_id;

        // Estudiante, Cliente y Director: misma pantalla. Crea reservas que falten.
        if ($personaId) {
            ReservasFaltantes::crear((int) $personaId);
        }

        $reservas = DB::table('reservas as r')
            ->join('solicitudes as s', 's.id', '=', 'r.solicitud_id')
            ->leftJoin('comprobantes_pago as cp', 'cp.solicitud_id', '=', 's.id')
            ->where('s.persona_id', $personaId)
            ->orderByDesc('r.created_at')
            ->get([
                'r.id',
                'r.estado',
                'r.monto_total',
                'r.tipo_prestamo',
                's.id as solicitud_id',
                's.referencia',
                's.estado as estado_solicitud',
                'cp.id as comprobante_id',
                'cp.created_at as comprobante_at',
            ]);

        $nombresPredios = DB::table('solicitud_predios as sp')
            ->join('predios as p', 'p.id', '=', 'sp.predio_id')
            ->whereIn('sp.solicitud_id', $reservas->pluck('solicitud_id')->unique()->values()->all())
            ->where('sp.activo', true)
            ->orderBy('p.nombre')
            ->get(['sp.solicitud_id', 'p.nombre'])
            ->groupBy('solicitud_id')
            ->map(fn ($grupo) => $grupo->pluck('nombre')->implode(', '));

        $reservas = $reservas->map(fn ($r) => [
            'id' => $r->id,
            'referencia' => $r->referencia,
            'predios' => $nombresPredios->get($r->solicitud_id, ''),
            'monto_total' => number_format((float) $r->monto_total, 2, '.', ','),
            'situacion' => $r->tipo_prestamo === 'gratuito' && $r->estado_solicitud === 'pendiente'
                ? 'Gratuito, espera la aprobación del Decano'
                : $this->situacion($r->estado_solicitud, $r->comprobante_id !== null),
            'comprobante_at' => $r->comprobante_at ? Carbon::parse($r->comprobante_at)->format('d/m/Y H:i') : null,
            'puede_pagar' => $r->tipo_prestamo === 'cobrado'
                && $r->comprobante_id === null
                && $r->estado === 'pendiente'
                && $r->estado_solicitud === 'pendiente',
        ])->values();

        $beneficios = DB::table('beneficios')
            ->where('persona_id', $personaId)
            ->orderByDesc('fecha')
            ->get(['descripcion', 'fecha'])
            ->map(fn ($b) => [
                'descripcion' => $b->descripcion,
                'fecha' => Carbon::parse($b->fecha)->format('d/m/Y'),
            ])
            ->values();

        $sanciones = DB::table('sanciones')
            ->where('persona_id', $personaId)
            ->orderByDesc('fecha')
            ->get(['motivo', 'fecha', 'estado'])
            ->map(fn ($s) => [
                'motivo' => $s->motivo,
                'fecha' => Carbon::parse($s->fecha)->format('d/m/Y'),
                'estado' => $s->estado,
            ])
            ->values();

        return Inertia::render('panel/mis-pagos/Index', [
            'usuario' => $this->datosUsuario($usuario),
            'reservas' => $reservas,
            'beneficios' => $beneficios,
            'sanciones' => $sanciones,
        ]);
    }

    private function situacion(string $estadoSolicitud, bool $tieneComprobante): string
    {
        return match (true) {
            $estadoSolicitud === 'aprobada' => 'Aprobado por el Decano',
            $estadoSolicitud === 'rechazada' => 'Rechazada',
            $tieneComprobante => 'Pendiente de aprobación del Decano',
            default => 'Pendiente de pago',
        };
    }

    private function datosUsuario(User $usuario): array
    {
        return [
            'name' => $usuario->name,
            'rol' => $usuario->rol?->descripcion,
        ];
    }
}
