<?php

// Ruta en el proyecto: routes/console.php (reemplaza el archivo completo)

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Avisos de entrega y recepción de predios, cada minuto.
Schedule::command('notificaciones:entregas')->everyMinute()->withoutOverlapping();
