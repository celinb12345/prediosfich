<?php

namespace App\Services;

use App\Models\Solicitud;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CalculadoraMonto
{
    /**
     * Monto vigente de una modalidad ('hora' o 'dia') para un predio y tipo de persona.
     * Devuelve null si no existe esa tarifa. Un monto de 0 es válido (no se cobra).
     */
    public function tarifaVigente(int $predioId, ?int $tipoPersonaId, string $modalidad): ?float
    {
        if ($tipoPersonaId === null) {
            return null;
        }

        $monto = DB::table('tarifas')
            ->where('predio_id', $predioId)
            ->where('tipo_persona_id', $tipoPersonaId)
            ->where('modalidad', $modalidad)
            ->where('vigente', true)
            ->orderByDesc('id')
            ->value('monto');

        return $monto === null ? null : (float) $monto;
    }

    /**
     * Monto de un predio para una vista previa (un solo horario).
     * Si hay tarifa por hora, cobra las horas. Si no, cobra un día. Null si no hay tarifa.
     */
    public function montoPredio(int $predioId, ?int $tipoPersonaId, string $horaInicio, string $horaFin): ?float
    {
        $porHora = $this->tarifaVigente($predioId, $tipoPersonaId, 'hora');

        if ($porHora !== null) {
            return round($porHora * $this->horas($horaInicio, $horaFin), 2);
        }

        $porDia = $this->tarifaVigente($predioId, $tipoPersonaId, 'dia');

        return $porDia === null ? null : round($porDia, 2);
    }

    /**
     * Monto total de una solicitud. Lanza error si algún predio no tiene tarifa vigente.
     * Por hora: suma las horas de cada reserva. Por día: un día por cada fecha distinta.
     */
    public function montoSolicitud(Solicitud $solicitud): float
    {
        $tipoPersonaId = DB::table('personas')
            ->where('id', $solicitud->persona_id)
            ->value('tipo_persona_id');

        $filas = DB::table('solicitud_predios as sp')
            ->join('predios as p', 'p.id', '=', 'sp.predio_id')
            ->where('sp.solicitud_id', $solicitud->id)
            ->where('sp.activo', true)
            ->get(['sp.predio_id', 'p.nombre', 'sp.fecha', 'sp.hora_inicio', 'sp.hora_fin']);

        $total = 0.0;
        $sinTarifa = [];

        foreach ($filas->groupBy('predio_id') as $predioId => $grupo) {
            $predioId = (int) $predioId;
            $porHora = $this->tarifaVigente($predioId, $tipoPersonaId, 'hora');
            $porDia = $this->tarifaVigente($predioId, $tipoPersonaId, 'dia');

            if ($porHora !== null) {
                foreach ($grupo as $fila) {
                    $total += $porHora * $this->horas($fila->hora_inicio, $fila->hora_fin);
                }
            } elseif ($porDia !== null) {
                $total += $porDia * $grupo->pluck('fecha')->unique()->count();
            } else {
                $sinTarifa[] = $grupo->first()->nombre;
            }
        }

        if ($sinTarifa !== []) {
            throw ValidationException::withMessages([
                'tipo_prestamo' => 'Estos predios no tienen tarifa vigente para el tipo de persona del solicitante: '
                    .implode(', ', $sinTarifa).'. Registra la tarifa o usa préstamo gratuito.',
            ]);
        }

        return round($total, 2);
    }

    /**
     * Horas de un horario. Ejemplo: 08:00 a 10:30 = 2.5.
     */
    public function horas(string $horaInicio, string $horaFin): float
    {
        $inicio = strtotime($horaInicio);
        $fin = strtotime($horaFin);

        return $fin > $inicio ? round(($fin - $inicio) / 3600, 2) : 0.0;
    }
}