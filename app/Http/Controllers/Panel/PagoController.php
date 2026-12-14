<?php

// Ruta en el proyecto: app/Http/Controllers/Panel/PagoController.php
// Reemplaza el archivo completo. Solo pago al contado: el solicitante o Secretaría
// suben el comprobante, queda pendiente hasta que el Decano apruebe la solicitud.
// Ya no hay cuotas, cobros ni deudores.

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ComprobantePago;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PagoController extends Controller
{
    private const ROLES_QUE_VEN_TODO = ['Secretaría General'];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $verTodo = $this->verTodo($user);

        $filas = DB::table('reservas as r')
            ->join('solicitudes as s', 's.id', '=', 'r.solicitud_id')
            ->join('personas as p', 'p.id', '=', 's.persona_id')
            ->leftJoin('comprobantes_pago as cp', 'cp.solicitud_id', '=', 's.id')
            ->where('r.tipo_prestamo', 'cobrado')
            ->when(! $verTodo, fn ($q) => $q->where('s.persona_id', $user->persona_id))
            ->orderByDesc('r.created_at')
            ->get([
                'r.id',
                'r.estado',
                'r.monto_total',
                's.referencia',
                'p.nombre',
                'p.apellido',
                'cp.id as comprobante_id',
            ])
            ->map(fn ($f) => [
                'id' => $f->id,
                'referencia' => $f->referencia,
                'solicitante' => trim($f->nombre.' '.$f->apellido),
                'monto_total' => number_format((float) $f->monto_total, 2, '.', ','),
                'situacion' => $this->situacion($f->estado, $f->comprobante_id !== null),
            ]);

        return Inertia::render('panel/pagos/Index', [
            'usuario' => $this->datosUsuario($user),
            'filas' => $filas,
        ]);
    }

    public function show(Request $request, Reserva $reserva): Response
    {
        $user = $request->user();

        $solicitud = DB::table('solicitudes as s')
            ->join('personas as p', 'p.id', '=', 's.persona_id')
            ->where('s.id', $reserva->solicitud_id)
            ->first(['s.id', 's.referencia', 's.persona_id', 'p.nombre', 'p.apellido']);

        abort_unless($this->verTodo($user) || (int) $solicitud->persona_id === (int) $user->persona_id, 403);
        abort_unless($reserva->tipo_prestamo === 'cobrado', 404);

        $comprobante = ComprobantePago::where('solicitud_id', $solicitud->id)->first();
        $puedeSubir = $comprobante === null
            && $reserva->estado === 'pendiente'
            && ($this->esSecretaria($user) || (int) $solicitud->persona_id === (int) $user->persona_id);

        return Inertia::render('panel/pagos/Show', [
            'usuario' => $this->datosUsuario($user),
            'reserva' => [
                'id' => $reserva->id,
                'referencia' => $solicitud->referencia,
                'solicitante' => trim($solicitud->nombre.' '.$solicitud->apellido),
                'monto_total' => number_format((float) $reserva->monto_total, 2, '.', ','),
                'situacion' => $this->situacion($reserva->estado, $comprobante !== null),
            ],
            'comprobante' => $comprobante ? [
                'url' => route('panel.solicitantes.comprobante', $solicitud->id),
                'subido_at' => Carbon::parse($comprobante->created_at)->format('d/m/Y H:i'),
            ] : null,
            'puedeSubir' => $puedeSubir,
            'solicitudId' => $solicitud->id,
        ]);
    }

    /**
     * Pago al contado: registra el pago en la tabla pagos y sube el comprobante. Solo uno por solicitud.
     * POST /panel/pagos/{reserva}/comprobante
     */
    public function subirComprobante(Request $request, Reserva $reserva): RedirectResponse
    {
        $user = $request->user();

        $solicitud = DB::table('solicitudes')->where('id', $reserva->solicitud_id)->first(['id', 'persona_id']);

        abort_unless(
            $this->esSecretaria($user) || (int) $solicitud->persona_id === (int) $user->persona_id,
            403,
        );
        abort_unless($reserva->tipo_prestamo === 'cobrado', 422, 'Esta reserva es gratuita, no requiere pago.');

        $datos = $request->validate([
            'comprobante' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'comprobante.required' => 'Sube la foto o el PDF del comprobante de pago.',
            'comprobante.mimes' => 'El comprobante debe ser PDF, JPG o PNG.',
            'comprobante.max' => 'El comprobante no puede pesar más de 5 MB.',
        ]);

        if (ComprobantePago::where('solicitud_id', $solicitud->id)->exists()) {
            return back()->withErrors([
                'comprobante' => 'Esta solicitud ya tiene un comprobante. No se puede reemplazar.',
            ]);
        }

        $nombre = Str::uuid().'.'.$request->file('comprobante')->extension();
        $this->discoComprobantes()->putFileAs('', $request->file('comprobante'), $nombre);

        try {
            DB::transaction(function () use ($reserva, $solicitud, $nombre, $user) {
                // Pago al contado en la tabla pagos. La reserva sigue pendiente hasta que el Decano apruebe.
                if (! Pago::where('reserva_id', $reserva->id)->exists()) {
                    $pago = Pago::create([
                        'forma_pago' => 'contado',
                        'monto_total' => $reserva->monto_total,
                        'fecha' => now(),
                        'reserva_id' => $reserva->id,
                    ]);

                    Cuota::create([
                        'nro_cuota' => 1,
                        'monto' => $reserva->monto_total,
                        'fecha_vencimiento' => now()->toDateString(),
                        'fecha_pago' => now(),
                        'estado' => 'pagada',
                        'pago_id' => $pago->id,
                    ]);
                }

                ComprobantePago::create([
                    'solicitud_id' => $solicitud->id,
                    'archivo' => $nombre,
                    'tipo_prestamo' => 'cobrado',
                    'monto' => $reserva->monto_total,
                    'subido_por' => $user->id,
                ]);
            });
        } catch (QueryException) {
            // Alguien subió el comprobante al mismo tiempo.
            $this->discoComprobantes()->delete($nombre);

            return back()->withErrors([
                'comprobante' => 'Esta solicitud ya tiene un comprobante. No se puede reemplazar.',
            ]);
        }

        return redirect("/panel/pagos/{$reserva->id}");
    }

    private function situacion(string $estadoReserva, bool $tieneComprobante): string
    {
        if ($estadoReserva === 'confirmada') {
            return 'Aprobado por el Decano';
        }

        if ($estadoReserva === 'cancelada') {
            return 'Cancelado';
        }

        return $tieneComprobante ? 'Pendiente de aprobación del Decano' : 'Sin comprobante';
    }

    private function discoComprobantes(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/comprobantes'),
        ]);
    }

    private function verTodo(User $user): bool
    {
        return in_array($user->rol?->descripcion, self::ROLES_QUE_VEN_TODO, true);
    }

    private function esSecretaria(User $user): bool
    {
        return $user->esSecretariaGeneral();
    }

    private function datosUsuario(User $usuario): array
    {
        return [
            'name' => $usuario->name,
            'rol' => $usuario->rol?->descripcion,
        ];
    }
}
