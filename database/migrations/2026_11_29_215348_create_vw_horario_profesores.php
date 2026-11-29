<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_horario_profesores AS
        SELECT
            ps.id                   AS id_profesor_seccion,
            ps.id_usuario           AS id_profesor,
            CONCAT(up.nombres, ' ', up.apellidos) AS profesor,
            up.cedula               AS cedula_profesor,
            ps.id_periodo_academico,
            h.id                    AS id_horario,
            h.dia_semana,
            h.id_bloque_horario,
            bh.hora_inicio,
            bh.hora_fin,
            m.id                    AS id_materia,
            m.nombre                AS materia,
            m.codigo                AS codigo_materia,
            m.unidades_creditos,
            s.id                    AS id_seccion,
            s.nombre                AS seccion
        FROM profesor_seccion ps
        JOIN usuarios up
            ON up.id = ps.id_usuario
        JOIN materias m
            ON m.id = ps.id_materia
        JOIN secciones s
            ON s.id = ps.id_seccion
        JOIN horarios h
            ON h.id_profesor_seccion = ps.id
        JOIN bloque_horario bh
            ON bh.id = h.id_bloque_horario
        WHERE ps.estatus = 1
            AND h.estatus = 1
            AND up.estatus = 1
        ORDER BY
            CASE h.dia_semana
                WHEN 'Lunes'     THEN 1
                WHEN 'Martes'    THEN 2
                WHEN 'Miercoles' THEN 3
                WHEN 'Jueves'    THEN 4
                WHEN 'Viernes'   THEN 5
                WHEN 'Sabado'    THEN 6
                WHEN 'Domingo'   THEN 7
            END ASC,
            bh.hora_inicio ASC");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_horario_profesores");
    }
};
