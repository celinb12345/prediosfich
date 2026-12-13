<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comprobantes_pago', function (Blueprint $table) {
            $table->id();
            // Una solicitud solo puede tener un comprobante (unique).
            $table->foreignId('solicitud_id')->unique()->constrained('solicitudes')->cascadeOnDelete();
            $table->string('archivo', 255);
            $table->string('tipo_prestamo', 20); // gratuito | cobrado
            $table->decimal('monto', 10, 2);     // monto calculado al momento del pago
            $table->foreignId('subido_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::table('solicitudes', function (Blueprint $table) {
            $table->timestampTz('whatsapp_enviado_at')->nullable();
        });

        // El estado "pagada" no existía en la restricción de la base. Se agrega.
        DB::unprepared(<<<'SQL'
            ALTER TABLE solicitudes DROP CONSTRAINT ck_solicitudes_estado;
            ALTER TABLE solicitudes ADD CONSTRAINT ck_solicitudes_estado
                CHECK (estado IN ('pendiente', 'pagada', 'aprobada', 'rechazada', 'cancelada'));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE solicitudes DROP CONSTRAINT ck_solicitudes_estado;
            ALTER TABLE solicitudes ADD CONSTRAINT ck_solicitudes_estado
                CHECK (estado IN ('pendiente', 'aprobada', 'rechazada', 'cancelada'));
            SQL);

        Schema::table('solicitudes', function (Blueprint $table) {
            $table->dropColumn('whatsapp_enviado_at');
        });

        Schema::dropIfExists('comprobantes_pago');
    }
};