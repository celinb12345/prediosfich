<?php

// Ruta en el proyecto: app/Support/ReservasFaltantes.php (archivo nuevo)
// Crea la reserva (pendiente) de las solicitudes pendientes que todavía no la tienen,
// por ejemplo las registradas antes del cambio. Así aparecen en Pagos y Mis pagos.

namespace App\Support;

use App\Models\Reserva;
use App\Models\Solicitud;
use App\Services\CalculadoraMonto;

class ReservasFaltantes
{
    public static function crear(?int $personaId = null): void
    {
        $calculadora = app(CalculadoraMonto::class);

        Solicitud::query()
            ->where('estado', 'pendiente')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('reservas')->whereColumn('reservas.solicitud_id', 'solicitudes.id'))
            ->when($personaId, fn ($q) => $q->where('persona_id', $personaId))
            ->get()
            ->each(function (Solicitud $solicitud) use ($calculadora) {
                $monto = (float) $calculadora->montoSolicitud($solicitud);

                Reserva::create([
                    'estado' => 'pendiente',
                    'tipo_prestamo' => $monto > 0 ? 'cobrado' : 'gratuito',
                    'monto_total' => $monto,
                    'solicitud_id' => $solicitud->id,
                ]);
            });
    }
}
