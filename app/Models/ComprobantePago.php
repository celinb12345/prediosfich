<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobantePago extends Model
{
    protected $table = 'comprobantes_pago';

    public $timestamps = false;

    protected $fillable = [
        'solicitud_id',
        'archivo',
        'tipo_prestamo',
        'monto',
        'subido_por',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }
}