<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Crea una VISTA SQL de sólo lectura que aplana los marcajes con toda su
 * información relacionada (sucursal, dispositivo, empleado). No es una tabla
 * nueva: no ocupa espacio ni se puede escribir. Sirve para que tus reportes
 * futuros consulten un solo objeto en lugar de rehacer los JOINs cada vez.
 *
 * Uso posterior, por ejemplo:
 *   DB::table('vw_attendance_full')->whereBetween('punched_at', [...])->get();
 *
 * Sintaxis estándar: funciona en MySQL/MariaDB y SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_attendance_full');

        DB::statement(<<<'SQL'
            CREATE VIEW vw_attendance_full AS
            SELECT
                al.id                AS log_id,
                al.punched_at        AS punched_at,
                al.punch_type        AS punch_type,
                al.verify_state      AS verify_state,
                al.biometric_id      AS biometric_id,
                d.id                 AS device_id,
                d.code               AS device_code,
                d.name               AS device_name,
                s.id                 AS site_id,
                s.code               AS site_code,
                s.name               AS site_name,
                e.id                 AS employee_id,
                e.employee_number    AS employee_number,
                e.full_name          AS employee_name,
                CASE WHEN e.id IS NULL THEN 0 ELSE 1 END AS is_mapped
            FROM attendance_logs al
            JOIN devices  d ON d.id = al.device_id
            JOIN sites    s ON s.id = d.site_id
            LEFT JOIN employees e ON e.id = al.employee_id
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_attendance_full');
    }
};