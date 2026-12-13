<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Las solicitudes que estaban en "pagada" vuelven a "pendiente".
        DB::table('solicitudes')->where('estado', 'pagada')->update(['estado' => 'pendiente']);

        DB::unprepared('ALTER TABLE solicitudes DROP CONSTRAINT IF EXISTS ck_solicitudes_estado');
        DB::unprepared(<<<SQL
            ALTER TABLE solicitudes
            ADD CONSTRAINT ck_solicitudes_estado
            CHECK (estado IN ('pendiente', 'aprobada', 'rechazada'))
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE solicitudes DROP CONSTRAINT IF EXISTS ck_solicitudes_estado');
        DB::unprepared(<<<SQL
            ALTER TABLE solicitudes
            ADD CONSTRAINT ck_solicitudes_estado
            CHECK (estado IN ('pendiente', 'pagada', 'aprobada', 'rechazada'))
        SQL);
    }
};