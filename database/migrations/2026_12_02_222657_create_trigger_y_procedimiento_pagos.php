<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El trigger y el procedimiento son de PostgreSQL
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Tabla donde el trigger deja la bitácora de cada cobro
        Schema::create('auditoria_pagos', function (Blueprint $table) {
            $table->id('idAuditoria');
            $table->unsignedBigInteger('idPago');
            $table->unsignedBigInteger('idMembresia');
            $table->decimal('monto', 10, 2);
            $table->string('metodoPago', 20);
            $table->unsignedBigInteger('idUsuarioRegistra')->nullable();
            $table->timestamp('fechaAuditoria')->useCurrent();
        });

        // Función que ejecuta el trigger (las columnas van entre comillas por las mayúsculas)
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE FUNCTION fn_auditoria_pagos() RETURNS trigger AS $$
        BEGIN
            INSERT INTO auditoria_pagos ("idPago", "idMembresia", "monto", "metodoPago", "idUsuarioRegistra")
            VALUES (NEW."idPago", NEW."idMembresia", NEW."monto", NEW."metodoPago", NEW."idUsuarioRegistra");
            RETURN NEW;
        END;
        $$ LANGUAGE plpgsql;
        SQL);

        // Trigger: se dispara después de cada INSERT en pagos
        DB::unprepared(<<<'SQL'
        CREATE TRIGGER trg_auditoria_pagos
        AFTER INSERT ON pagos
        FOR EACH ROW
        EXECUTE FUNCTION fn_auditoria_pagos();
        SQL);

        // Procedimiento almacenado: recibe un rango de fechas y devuelve cantidad e ingresos
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE PROCEDURE sp_reporte_ingresos_fechas(
            IN p_desde DATE,
            IN p_hasta DATE,
            INOUT p_total_pagos INTEGER DEFAULT NULL,
            INOUT p_total_ingresos NUMERIC DEFAULT NULL
        )
        LANGUAGE plpgsql
        AS $$
        BEGIN
            SELECT COUNT(*), COALESCE(SUM("monto"), 0)
            INTO p_total_pagos, p_total_ingresos
            FROM pagos
            WHERE "fechaPago"::date BETWEEN p_desde AND p_hasta;
        END;
        $$;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_reporte_ingresos_fechas(DATE, DATE, INTEGER, NUMERIC)');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_pagos ON pagos');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_auditoria_pagos()');
        Schema::dropIfExists('auditoria_pagos');
    }
};
