<?php

// Ruta en el proyecto: app/Console/Commands/AvisarEntregas.php (nuevo)
// Corre cada minuto. Avisa a Secretaría General la entrega (hora de inicio)
// y la recepción (hora de fin) de los predios de solicitudes aprobadas.

namespace App\Console\Commands;

use App\Support\Notificar;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AvisarEntregas extends Command
{
    protected $signature = 'notificaciones:entregas';

    protected $description = 'Avisa la entrega y recepción de predios a la hora de la reserva';

    // Si el servidor estuvo apagado unos minutos, igual avisa lo que pasó en esta ventana.
    private const MINUTOS_ATRAS = 15;

    public function handle(): int
    {
        $ahora = now();
        $desde = $ahora->copy()->subMinutes(self::MINUTOS_ATRAS)->format('H:i:s');
        $hasta = $ahora->format('H:i:s');
        $hoy = $ahora->toDateString();

        $this->avisar('entrega', 'hora_inicio', $hoy, $desde, $hasta);
        $this->avisar('recepcion', 'hora_fin', $hoy, $desde, $hasta);

        return self::SUCCESS;
    }

    private function avisar(string $tipo, string $columnaHora, string $hoy, string $desde, string $hasta): void
    {
        $filas = DB::table('solicitud_predios as sp')
            ->join('solicitudes as s', 's.id', '=', 'sp.solicitud_id')
            ->join('reservas as r', 'r.solicitud_id', '=', 's.id')
            ->join('predios as p', 'p.id', '=', 'sp.predio_id')
            ->join('personas as pe', 'pe.id', '=', 's.persona_id')
            ->where('s.estado', 'aprobada')
            ->where('sp.activo', true)
            ->whereDate('sp.fecha', $hoy)
            ->where("sp.{$columnaHora}", '>', $desde)
            ->where("sp.{$columnaHora}", '<=', $hasta)
            ->get([
                'sp.id as fila_id',
                'sp.hora_inicio',
                'sp.hora_fin',
                'r.id as reserva_id',
                's.referencia',
                'p.nombre as predio',
                'pe.nombre',
                'pe.apellido',
                'pe.celular',
            ]);

        foreach ($filas as $f) {
            $persona = trim($f->nombre.' '.$f->apellido);
            $horario = substr($f->hora_inicio, 0, 5).' a '.substr($f->hora_fin, 0, 5);
            $celular = $f->celular ? " Celular: {$f->celular}." : '';

            [$titulo, $mensaje] = $tipo === 'entrega'
                ? ["Entregar {$f->predio} a {$persona}", "Hoy toca entregar el predio {$f->predio} a {$persona} (solicitud {$f->referencia}), de {$horario}.{$celular}"]
                : ["Recibir {$f->predio} de {$persona}", "Terminó la reserva de {$f->predio} de {$persona} (solicitud {$f->referencia}, {$horario}). Registra la recepción del predio.{$celular}"];

            Notificar::aRoles(
                ['Secretaría General'],
                $tipo,
                $titulo,
                $mensaje,
                "/panel/entrega/{$f->reserva_id}",
                "{$tipo}-{$f->fila_id}-".Carbon::parse($hoy)->format('Ymd'),
            );
        }
    }
}
