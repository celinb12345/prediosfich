<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS uq_tarifas_vigente;

            -- Las tarifas que ya existen son por día: así funcionan hoy.
            ALTER TABLE tarifas ADD COLUMN modalidad VARCHAR(10) NOT NULL DEFAULT 'dia';
            ALTER TABLE tarifas ADD CONSTRAINT ck_tarifas_modalidad
                CHECK (modalidad IN ('hora', 'dia'));

            -- Una sola tarifa vigente por predio, tipo de persona y modalidad (RF08)
            CREATE UNIQUE INDEX uq_tarifas_vigente
                ON tarifas (predio_id, tipo_persona_id, modalidad) WHERE vigente;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS uq_tarifas_vigente;
            ALTER TABLE tarifas DROP CONSTRAINT IF EXISTS ck_tarifas_modalidad;
            ALTER TABLE tarifas DROP COLUMN IF EXISTS modalidad;
            CREATE UNIQUE INDEX uq_tarifas_vigente
                ON tarifas (predio_id, tipo_persona_id) WHERE vigente;
            SQL);
    }
};