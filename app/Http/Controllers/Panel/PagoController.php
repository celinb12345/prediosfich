<?php

// Ruta en el proyecto: app/Http/Controllers/Panel/PagoController.php
// Reemplaza el archivo completo (base: main + fase 2 de seguridad).
// Cambio de seguridad: no se sube comprobante si la solicitud ya no está pendiente (p. ej. rechazada).

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ComprobantePago;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\Reserva;
use App\Models\User;
use App\Support\Notificar;
use App\Support\ReservasFaltantes;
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

        ReservasFaltantes::crear($verTodo ? null : (int) $user->persona_id);

        $filtros = [
            'buscar' => trim((string) $request->query('buscar', '')),
            'situacion' => (string) $request->query('situacion', ''),
            'rol' => (string) $request->query('rol', ''),
        ];

        $filas = DB::table('reservas as r')
            ->join('solicitudes as s', 's.id', '=', 'r.solicitud_id')
            ->join('personas as p', 'p.id', '=', 's.persona_id')
            ->leftJoin('comprobantes_pago as cp', 'cp.solicitud_id', '=', 's.id')
            ->leftJoin('users as u', 'u.persona_id', '=', 'p.id')
            ->leftJoin('roles as ro', 'ro.id', '=', 'u.role_id')
            ->when(! $verTodo, fn ($q) => $q->where('s.persona_id', $user->persona_id))
            ->when($filtros['buscar'] !== '', function ($q) use ($filtros) {
                $texto = '%'.mb_strtolower($filtros['buscar']).'%';
                $q->where(fn ($w) => $w
                    ->whereRaw('LOWER(s.referencia) LIKE ?', [$texto])
                    ->orWhereRaw("LOWER(p.nombre || ' ' || p.apellido) LIKE ?", [$texto]));
            })
            ->when($filtros['rol'] !== '', fn ($q) => $q->where('ro.descripcion', $filtros['rol']))
            ->when($filtros['situacion'] === 'sin_comprobante', fn ($q) => $q
                ->where('r.tipo_prestamo', 'cobrado')->where('s.estado', 'pendiente')->whereNull('cp.id'))
            ->when($filtros['situacion'] === 'por_aprobar', fn ($q) => $q
                ->where('s.estado', 'pendiente')->where(fn ($w) => $w->whereNotNull('cp.id')->orWhere('r.tipo_prestamo', 'gratuito')))
            ->when($filtros['situacion'] === 'aprobado', fn ($q) => $q->where('s.estado', 'aprobada'))
            ->when($filtros['situacion'] === 'rechazado', fn ($q) => $q->where('s.estado', 'rechazada'))
            ->orderByDesc('r.created_at')
            ->select([
                'r.id',
                'r.created_at',
                'r.monto_total',
                'r.tipo_prestamo',
                's.referencia',
                's.estado as estado_solicitud',
                'p.nombre',
                'p.apellido',
                'ro.descripcion as rol',
                'cp.id as comprobante_id',
            ])
            ->distinct()
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($f) => [
                'id' => $f->id,
                'referencia' => $f->referencia,
                'solicitante' => trim($f->nombre.' '.$f->apellido),
                'rol' => $f->rol,
                'monto_total' => number_format((float) $f->monto_total, 2, '.', ','),
                'situacion' => $this->situacion($f->estado_solicitud, $f->tipo_prestamo, $f->comprobante_id !== null),
            ]);

        return Inertia::render('panel/pagos/Index', [
            'usuario' => $this->datosUsuario($user),
            'filas' => $filas,
            'filtros' => $filtros,
            'roles' => ['Estudiante', 'Cliente', 'Director', 'Secretaría General'],
        ]);
    }

    public function show(Request $request, Reserva $reserva): Response
    {
        $user = $request->user();

        $solicitud = DB::table('solicitudes as s')
            ->join('personas as p', 'p.id', '=', 's.persona_id')
            ->where('s.id', $reserva->solicitud_id)
            ->first(['s.id', 's.referencia', 's.estado', 's.persona_id', 'p.nombre', 'p.apellido']);

        abort_unless($this->verTodo($user) || (int) $solicitud->persona_id === (int) $user->persona_id, 403);

        $comprobante = ComprobantePago::where('solicitud_id', $solicitud->id)->first();
        $puedeSubir = $comprobante === null
            && $reserva->tipo_prestamo === 'cobrado'
            && $reserva->estado === 'pendiente'
            && $solicitud->estado === 'pendiente'
            && ($this->esSecretaria($user) || (int) $solicitud->persona_id === (int) $user->persona_id);

        return Inertia::render('panel/pagos/Show', [
            'usuario' => $this->datosUsuario($user),
            'reserva' => [
                'id' => $reserva->id,
                'referencia' => $solicitud->referencia,
                'solicitante' => trim($solicitud->nombre.' '.$solicitud->apellido),
                'monto_total' => number_format((float) $reserva->monto_total, 2, '.', ','),
                'situacion' => $this->situacion($solicitud->estado, $reserva->tipo_prestamo, $comprobante !== null),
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

        $solicitud = DB::table('solicitudes')->where('id', $reserva->solicitud_id)->first(['id', 'persona_id', 'estado']);
        abort_unless($solicitud, 404);

        abort_unless(
            $this->esSecretaria($user) || (int) $solicitud->persona_id === (int) $user->persona_id,
            403,
        );
        abort_unless($reserva->tipo_prestamo === 'cobrado', 422, 'Esta reserva es gratuita, no requiere pago.');

        // Una solicitud rechazada o aprobada ya no recibe comprobantes.
        abort_unless(
            $solicitud->estado === 'pendiente' && $reserva->estado === 'pendiente',
            422,
            'Esta solicitud ya no admite comprobantes.',
        );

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

        $ref = DB::table('solicitudes')->where('id', $solicitud->id)->value('referencia');
        Notificar::aRoles(
            ['Secretaría General', 'Decano'],
            'pago',
            "Comprobante recibido: {$ref}",
            'Se pagó al contado y se subió el comprobante. La solicitud está lista para la aprobación del Decano.',
            "/panel/solicitantes/{$solicitud->id}",
            "pago-{$solicitud->id}",
        );

        return back();
    }

    private function situacion(string $estadoSolicitud, string $tipoPrestamo, bool $tieneComprobante): string
    {
        return match (true) {
            $estadoSolicitud === 'aprobada' => 'Aprobado por el Decano',
            $estadoSolicitud === 'rechazada' => 'Rechazado',
            $tipoPrestamo === 'gratuito' => 'Gratuito, por aprobar',
            $tieneComprobante => 'Pendiente de aprobación del Decano',
            default => 'Sin comprobante',
        };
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
