<?php

// Ruta en el proyecto: app/Http/Controllers/Panel/SolicitudController.php
// Reemplaza el archivo completo (base: main + fase 2 de seguridad).
// Cambios de seguridad: los respaldos se guardan en el disco privado y se sirven
// solo a quien puede ver la solicitud (verRespaldo).

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\RespaldoRequest;
use App\Http\Requests\Panel\SolicitudRequest;
use App\Models\ComprobantePago;
use App\Models\Reserva;
use App\Models\RespaldoSolicitud;
use App\Models\Solicitud;
use App\Models\SolicitudPredio;
use App\Models\User;
use App\Services\CalculadoraMonto;
use App\Support\Notificar;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SolicitudController extends Controller
{
    private const ROLES_CON_ACCESO_TOTAL = ['Secretaría General', 'Decano'];
    private const ROLES_QUE_SOLICITAN = ['Secretaría General', 'Director', 'Estudiante', 'Cliente'];
    private const ROLES_QUE_RECHAZAN = ['Secretaría General', 'Decano'];
    private const ESTADOS_FILTRABLES = ['pendiente', 'aprobada', 'rechazada'];

    public function __construct(private CalculadoraMonto $calculadora)
    {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $verTodas = $this->verTodas($user);
        $estado = (string) $request->query('estado', 'todas');

        $solicitudes = Solicitud::query()
            ->join('tipo_eventos as te', 'te.id', '=', 'solicitudes.tipo_evento_id')
            ->join('personas as p', 'p.id', '=', 'solicitudes.persona_id')
            ->when(! $verTodas, fn ($q) => $q->where('solicitudes.persona_id', $user->persona_id))
            ->when(in_array($estado, self::ESTADOS_FILTRABLES, true), fn ($q) => $q->where('solicitudes.estado', $estado))
            ->orderByDesc('solicitudes.created_at')
            ->select([
                'solicitudes.id',
                'solicitudes.referencia',
                'solicitudes.estado',
                'solicitudes.created_at',
                'te.descripcion as evento',
                'p.nombre as persona_nombre',
                'p.apellido as persona_apellido',
            ])
            ->paginate(10)
            ->withQueryString()
            ->through(fn ($s) => [
                'id' => $s->id,
                'referencia' => $s->referencia,
                'evento' => $s->evento,
                'solicitante' => trim($s->persona_nombre.' '.$s->persona_apellido),
                'estado' => $s->estado,
                'fecha' => Carbon::parse($s->created_at)->format('d/m/Y'),
            ]);

        return Inertia::render('panel/solicitantes/Index', [
            'usuario' => $this->datosUsuario($user),
            'solicitudes' => $solicitudes,
            'filtros' => ['estado' => in_array($estado, self::ESTADOS_FILTRABLES, true) ? $estado : 'todas'],
            'puedeSolicitar' => $this->puedeSolicitar($user),
            'puedeVerCalendario' => $verTodas,
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($this->puedeSolicitar($user), 403);

        return Inertia::render('panel/solicitantes/Create', [
            'usuario' => $this->datosUsuario($user),
            'tiposEvento' => DB::table('tipo_eventos')->orderBy('descripcion')->get(['id', 'descripcion']),
            'puedeElegirPersona' => $user->esSecretariaGeneral(),
            'personaPropia' => $user->persona_id,
            'predios' => DB::table('predios as p')
                ->join('tipo_predios as tp', 'tp.id', '=', 'p.tipo_predio_id')
                ->where('p.estado', 'disponible')
                ->orderBy('p.nombre')
                ->get(['p.id', 'p.nombre', 'p.capacidad', 'tp.descripcion as tipo']),
        ]);
    }

    /**
     * Registra la solicitud, sus predios y la reserva (pendiente) con el monto calculado.
     */
    public function store(SolicitudRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->puedeSolicitar($user), 403);

        $datos = $request->validated();
        $personaId = $user->esSecretariaGeneral() ? $datos['persona_id'] : $user->persona_id;
        abort_unless($personaId, 422, 'Tu usuario no tiene una persona asociada.');

        // Revisa cada fila: fecha pasada, horario, mantenimiento y choque con otra reserva.
        $errores = [];
        foreach ($datos['predios'] as $i => $fila) {
            $motivo = $this->motivoBloqueo(
                (int) $fila['predio_id'],
                $fila['fecha'],
                substr($fila['hora_inicio'], 0, 5),
                substr($fila['hora_fin'], 0, 5),
            );

            if ($motivo !== null) {
                $errores["predios.{$i}.fecha"] = 'Fila '.($i + 1).': '.$motivo;
            }
        }

        if ($errores !== []) {
            return back()->withErrors($errores)->withInput();
        }

        try {
            $solicitud = DB::transaction(function () use ($datos, $personaId) {
                $solicitud = Solicitud::create([
                    'referencia' => 'SOL-'.Str::upper(Str::random(8)),
                    'estado' => 'pendiente',
                    'tipo_evento_id' => $datos['tipo_evento_id'],
                    'persona_id' => $personaId,
                ]);

                foreach ($datos['predios'] as $fila) {
                    SolicitudPredio::create([
                        'solicitud_id' => $solicitud->id,
                        'predio_id' => $fila['predio_id'],
                        'fecha' => $fila['fecha'],
                        'hora_inicio' => $fila['hora_inicio'],
                        'hora_fin' => $fila['hora_fin'],
                        'activo' => true,
                    ]);
                }

                $monto = (float) ($this->calculadora->montoSolicitud($solicitud) ?? 0);

                Reserva::create([
                    'estado' => 'pendiente',
                    'tipo_prestamo' => $monto > 0 ? 'cobrado' : 'gratuito',
                    'monto_total' => $monto,
                    'solicitud_id' => $solicitud->id,
                ]);

                return $solicitud;
            });
        } catch (QueryException) {
            return back()->withErrors([
                'predios' => 'Uno de los predios ya está reservado en ese día y horario. Revisa las filas.',
            ]);
        }

        Notificar::aRoles(
            ['Secretaría General'],
            'solicitud',
            "Solicitud nueva {$solicitud->referencia}",
            'Se registró una solicitud de préstamo nueva. Queda pendiente de pago y aprobación.',
            "/panel/solicitantes/{$solicitud->id}",
            "solicitud-{$solicitud->id}",
        );

        return redirect("/panel/solicitantes/{$solicitud->id}");
    }

    /**
     * Buscador de solicitante (solo Secretaría General). Máximo 20 resultados.
     * GET /panel/solicitantes/buscar-personas?q=texto
     */
    public function buscarPersonas(Request $request): JsonResponse
    {
        abort_unless($request->user()->esSecretariaGeneral(), 403);

        $texto = trim((string) $request->query('q', ''));

        if (mb_strlen($texto) < 2) {
            return response()->json([]);
        }

        $like = '%'.$texto.'%';

        $personas = DB::table('personas as p')
            ->leftJoin('tipo_personas as tp', 'tp.id', '=', 'p.tipo_persona_id')
            ->where(function ($q) use ($like) {
                $q->where('p.nombre', 'like', $like)
                    ->orWhere('p.apellido', 'like', $like)
                    ->orWhere('p.ci', 'like', $like);
            })
            ->orderBy('p.apellido')
            ->orderBy('p.nombre')
            ->limit(20)
            ->get([
                'p.id',
                'p.nombre',
                'p.apellido',
                'tp.descripcion as tipo_persona',
            ]);

        return response()->json($personas);
    }

    /**
     * Vista previa del monto por predio.
     * GET /panel/solicitantes/vista-previa?predio_id=..&hora_inicio=..&hora_fin=..&persona_id=..
     */
    public function vistaPrevia(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->puedeSolicitar($user), 403);

        $datos = $request->validate([
            'predio_id' => ['required', 'integer', 'exists:predios,id'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
            'persona_id' => ['nullable', 'integer', 'exists:personas,id'],
        ]);

        $personaId = $user->esSecretariaGeneral() && ! empty($datos['persona_id'])
            ? (int) $datos['persona_id']
            : $user->persona_id;

        $tipoPersonaId = $personaId
            ? DB::table('personas')->where('id', $personaId)->value('tipo_persona_id')
            : null;

        $monto = $this->calculadora->montoPredio(
            (int) $datos['predio_id'],
            $tipoPersonaId !== null ? (int) $tipoPersonaId : null,
            $datos['hora_inicio'],
            $datos['hora_fin'],
        );

        return response()->json([
            'horas' => $this->calculadora->horas($datos['hora_inicio'], $datos['hora_fin']),
            'monto' => $monto,
            'sin_tarifa' => $monto === null,
        ]);
    }

    public function disponibilidad(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'predio_id' => ['required', 'integer', 'exists:predios,id'],
            'fecha' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i'],
        ]);

        $motivo = $this->motivoBloqueo(
            (int) $datos['predio_id'],
            $datos['fecha'],
            $datos['hora_inicio'],
            $datos['hora_fin'],
        );

        return response()->json([
            'ocupado' => $motivo !== null,
            'mensaje' => $motivo,
        ]);
    }

    /**
     * Devuelve por qué no se puede reservar ese predio en esa fecha y horario, o null si se puede.
     */
    private function motivoBloqueo(int $predioId, string $fecha, string $horaInicio, string $horaFin): ?string
    {
        $dia = Carbon::parse($fecha)->startOfDay();
        $hoy = Carbon::today();

        if ($dia->lt($hoy)) {
            return 'La fecha '.$dia->format('d/m/Y').' ya pasó. Elige una fecha desde hoy ('.$hoy->format('d/m/Y').').';
        }

        if ($horaFin <= $horaInicio) {
            return 'La hora de fin debe ser posterior a la hora de inicio.';
        }

        if ($dia->isSameDay($hoy) && $horaInicio <= now()->format('H:i')) {
            return 'La hora de inicio '.$horaInicio.' ya pasó hoy. Elige una hora posterior.';
        }

        $mantenimiento = DB::table('mantenimientos')
            ->where('predio_id', $predioId)
            ->whereDate('fecha', '<=', $dia->toDateString())
            ->where(function ($q) use ($dia) {
                $q->whereDate('fecha_fin', '>=', $dia->toDateString())
                    ->orWhere(fn ($q2) => $q2->whereNull('fecha_fin')->whereDate('fecha', $dia->toDateString()));
            })
            ->first(['fecha', 'fecha_fin']);

        if ($mantenimiento) {
            $desde = Carbon::parse($mantenimiento->fecha)->format('d/m/Y');
            $hasta = Carbon::parse($mantenimiento->fecha_fin ?? $mantenimiento->fecha)->format('d/m/Y');

            return $desde === $hasta
                ? "El predio está en mantenimiento el {$desde}. Elige otra fecha."
                : "El predio está en mantenimiento del {$desde} al {$hasta}. Elige otra fecha.";
        }

        if (SolicitudPredio::predioOcupado($predioId, $dia->toDateString(), $horaInicio, $horaFin)) {
            return 'El predio ya está reservado el '.$dia->format('d/m/Y')." entre esas horas ({$horaInicio} a {$horaFin}). Elige otro horario.";
        }

        return null;
    }

    public function show(Request $request, Solicitud $solicitud): Response
    {
        $user = $request->user();
        $this->autorizarVer($user, $solicitud);

        $datos = DB::table('solicitudes as s')
            ->join('tipo_eventos as te', 'te.id', '=', 's.tipo_evento_id')
            ->join('personas as p', 'p.id', '=', 's.persona_id')
            ->where('s.id', $solicitud->id)
            ->first([
                's.id',
                's.referencia',
                's.estado',
                's.proveido',
                's.created_at',
                's.whatsapp_enviado_at',
                's.persona_id',
                'te.descripcion as evento',
                'p.nombre',
                'p.apellido',
                'p.celular',
            ]);

        $comprobante = ComprobantePago::where('solicitud_id', $solicitud->id)->first();
        // Préstamo gratuito (monto 0): no necesita comprobante.
        $gratuito = Reserva::where('solicitud_id', $solicitud->id)->value('tipo_prestamo') === 'gratuito';
        $pendiente = $solicitud->estado === 'pendiente';

        return Inertia::render('panel/solicitantes/Show', [
            'usuario' => $this->datosUsuario($user),
            'solicitud' => [
                'id' => $datos->id,
                'referencia' => $datos->referencia,
                'estado' => $datos->estado,
                'proveido' => $datos->proveido,
                'evento' => $datos->evento,
                'solicitante' => trim($datos->nombre.' '.$datos->apellido),
                'fecha' => Carbon::parse($datos->created_at)->format('d/m/Y'),
            ],
            'predios' => SolicitudPredio::query()
                ->join('predios as pr', 'pr.id', '=', 'solicitud_predios.predio_id')
                ->where('solicitud_predios.solicitud_id', $solicitud->id)
                ->orderBy('solicitud_predios.fecha')
                ->orderBy('solicitud_predios.hora_inicio')
                ->get([
                    'pr.nombre',
                    'solicitud_predios.fecha',
                    'solicitud_predios.hora_inicio',
                    'solicitud_predios.hora_fin',
                    'solicitud_predios.activo',
                ])
                ->map(fn ($p) => [
                    'nombre' => $p->nombre,
                    'fecha' => Carbon::parse($p->fecha)->format('d/m/Y'),
                    'hora_inicio' => substr($p->hora_inicio, 0, 5),
                    'hora_fin' => substr($p->hora_fin, 0, 5),
                    'activo' => $p->activo,
                ]),
            // Los respaldos están en disco privado: se piden por ruta autorizada, nunca por URL pública.
            'respaldos' => RespaldoSolicitud::where('solicitud_id', $solicitud->id)
                ->orderBy('id')
                ->get()
                ->map(fn (RespaldoSolicitud $r) => [
                    'id' => $r->id,
                    'tipo' => $r->tipo,
                    'url' => route('panel.solicitantes.respaldos.ver', [$solicitud->id, $r->id]),
                ]),
            'puedeSubirRespaldo' => $pendiente,
            // Rol de quien mira: cada panel muestra solo lo suyo.
            'vista' => $this->esDecano($user) ? 'decano' : ($user->esSecretariaGeneral() ? 'secretaria' : 'solicitante'),
            // El Decano aprueba solo si la solicitud está pendiente y ya hay comprobante.
            'puedeDecidir' => $this->esDecano($user) && $pendiente && ($comprobante !== null || $gratuito),
            'puedeRechazar' => $pendiente && in_array($user->rol?->descripcion, self::ROLES_QUE_RECHAZAN, true),
            // Solo Decano y Secretaría General ven el comprobante en la solicitud.
            'comprobante' => $comprobante && ($this->esDecano($user) || $user->esSecretariaGeneral()) ? [
                'monto' => number_format((float) $comprobante->monto, 2, '.', ','),
                'url' => route('panel.solicitantes.comprobante', $solicitud->id),
            ] : null,
            'tieneComprobante' => $comprobante !== null,
            'gratuito' => $gratuito,
            // WhatsApp: solo Secretaría General y solo con la solicitud aprobada.
            'whatsapp' => $comprobante && $user->esSecretariaGeneral() && $solicitud->estado === 'aprobada' ? [
                'numero' => $datos->celular,
                'enviado_at' => $datos->whatsapp_enviado_at
                    ? Carbon::parse($datos->whatsapp_enviado_at)->format('d/m/Y H:i')
                    : null,
            ] : null,
        ]);
    }

    public function storeRespaldo(RespaldoRequest $request, Solicitud $solicitud): RedirectResponse
    {
        $this->autorizarVer($request->user(), $solicitud);
        abort_unless($solicitud->estado === 'pendiente', 422, 'La solicitud ya no admite respaldos.');

        RespaldoSolicitud::create([
            'tipo' => $request->validated('tipo'),
            // Disco privado (storage/app/private): no es accesible por URL.
            'archivo' => $request->file('archivo')->store('respaldos_solicitud', 'local'),
            'solicitud_id' => $solicitud->id,
        ]);

        return redirect("/panel/solicitantes/{$solicitud->id}");
    }

    /**
     * Sirve un respaldo desde el disco privado. Solo quien puede ver la solicitud.
     */
    public function verRespaldo(Request $request, Solicitud $solicitud, RespaldoSolicitud $respaldo): StreamedResponse
    {
        $this->autorizarVer($request->user(), $solicitud);
        abort_unless((int) $respaldo->solicitud_id === (int) $solicitud->id, 404);
        abort_unless(Storage::disk('local')->exists($respaldo->archivo), 404);

                /** @var \Illuminate\Filesystem\FilesystemAdapter $disco */
        $disco = Storage::disk('local');

        return $disco->response($respaldo->archivo);
    }

    /**
     * Sirve el comprobante. Requiere sesión iniciada y acceso a la solicitud.
     */
    public function verComprobante(Request $request, Solicitud $solicitud): BinaryFileResponse
    {
        $this->autorizarVer($request->user(), $solicitud);

        $comprobante = ComprobantePago::where('solicitud_id', $solicitud->id)->firstOrFail();
        $ruta = $this->discoComprobantes()->path($comprobante->archivo);

        abort_unless(is_file($ruta), 404);

        return response()->file($ruta);
    }

    /**
     * Se llama cuando Secretaría o el solicitante registran que enviaron el comprobante por WhatsApp.
     */
    public function marcarWhatsapp(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $this->autorizarVer($request->user(), $solicitud);
        abort_unless(ComprobantePago::where('solicitud_id', $solicitud->id)->exists(), 422, 'La solicitud no tiene comprobante.');

        $solicitud->update(['whatsapp_enviado_at' => now()]);

        // Inertia necesita una redirección, no JSON.
        return back();
    }

    /**
     * El Decano aprueba. Requiere estado pendiente y comprobante. El comentario es opcional.
     */
    public function aprobar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        abort_unless($this->esDecano($request->user()), 403);

        $datos = $request->validate([
            'comentario' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($datos, $solicitud) {
            $actual = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            abort_unless($actual->estado === 'pendiente', 422, 'Solo se aprueban solicitudes pendientes.');
            $gratuito = Reserva::where('solicitud_id', $actual->id)->value('tipo_prestamo') === 'gratuito';
            abort_unless(
                $gratuito || ComprobantePago::where('solicitud_id', $actual->id)->exists(),
                422,
                'Falta el comprobante de pago. El Decano solo puede aprobar con comprobante.',
            );

            $comentario = trim((string) ($datos['comentario'] ?? ''));

            $actual->update([
                'estado' => 'aprobada',
                'proveido' => $comentario !== '' ? $comentario : $actual->proveido,
            ]);

            // La reserva ya existe desde el registro. Aquí solo cambia de estado.
            Reserva::where('solicitud_id', $actual->id)->update(['estado' => 'confirmada']);
        });

        $solicitud->refresh();
        Notificar::aPersona(
            (int) $solicitud->persona_id,
            'aprobacion',
            "Tu solicitud {$solicitud->referencia} fue aprobada",
            'El Decano aprobó tu solicitud. Tu reserva está confirmada.',
            "/panel/solicitantes/{$solicitud->id}",
            "aprobacion-{$solicitud->id}",
        );
        Notificar::aRoles(
            ['Secretaría General'],
            'aprobacion',
            "Solicitud {$solicitud->referencia} aprobada",
            'El Decano aprobó la solicitud. Ya puedes enviar el comprobante por WhatsApp.',
            "/panel/solicitantes/{$solicitud->id}",
            "aprobacion-{$solicitud->id}",
        );

        return redirect("/panel/solicitantes/{$solicitud->id}");
    }

    public function rechazar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        abort_unless(in_array($request->user()->rol?->descripcion, self::ROLES_QUE_RECHAZAN, true), 403);

        DB::transaction(function () use ($solicitud) {
            $actual = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();

            abort_unless($actual->estado === 'pendiente', 422, 'Solo se pueden rechazar solicitudes pendientes.');

            $actual->update(['estado' => 'rechazada']);

            SolicitudPredio::where('solicitud_id', $actual->id)->update(['activo' => false]);
        });

        $solicitud->refresh();
        Notificar::aPersona(
            (int) $solicitud->persona_id,
            'rechazo',
            "Tu solicitud {$solicitud->referencia} fue rechazada",
            'Tu solicitud fue rechazada y sus fechas quedaron libres.',
            "/panel/solicitantes/{$solicitud->id}",
            "rechazo-{$solicitud->id}",
        );

        return redirect("/panel/solicitantes/{$solicitud->id}");
    }

    private function discoComprobantes(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        // Disco privado fuera de public/: storage/app/comprobantes
        return Storage::build([
            'driver' => 'local',
            'root' => storage_path('app/comprobantes'),
        ]);
    }

    private function autorizarVer(User $user, Solicitud $solicitud): void
    {
        $esDueno = (int) $solicitud->persona_id === (int) $user->persona_id;
        abort_unless($this->verTodas($user) || $esDueno, 403);
    }

    private function verTodas(User $user): bool
    {
        return in_array($user->rol?->descripcion, self::ROLES_CON_ACCESO_TOTAL, true);
    }

    private function puedeSolicitar(User $user): bool
    {
        return in_array($user->rol?->descripcion, self::ROLES_QUE_SOLICITAN, true);
    }

    private function esDecano(User $user): bool
    {
        return $user->rol?->descripcion === 'Decano';
    }

    private function datosUsuario(User $usuario): array
    {
        return [
            'name' => $usuario->name,
            'rol' => $usuario->rol?->descripcion,
        ];
    }
}
