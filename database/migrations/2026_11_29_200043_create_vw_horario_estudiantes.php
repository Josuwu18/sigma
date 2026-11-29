<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
- Run the migrations.
     */
    public function up(): void
    {
        DB::statement("CREATE OR REPLACE VIEW vw_horario_estudiantes AS
        SELECT
            i.id                    AS id_inscripcion,
            i.id_usuario            AS id_usuario_estudiante,
            CONCAT(ue.nombres, ' ', ue.apellidos) AS estudiante,
            ue.cedula               AS cedula_estudiante,
            i.id_periodo_academico,
            ps.id                   AS id_profesor_seccion,
            h.dia_semana,
            h.id_bloque_horario,
            bh.hora_inicio,
            bh.hora_fin,
            m.nombre                AS materia,
            m.codigo                AS codigo_materia,
            m.unidades_creditos,
            s.nombre                AS seccion,
            up.id                   AS id_profesor,
            CONCAT(up.nombres, ' ', up.apellidos) AS profesor
        FROM inscripciones i
        JOIN usuarios ue
            ON ue.id = i.id_usuario
        JOIN inscripcion_materias im
            ON im.id_inscripcion = i.id
        JOIN profesor_seccion ps
            ON ps.id = im.id_profesor_seccion
        JOIN secciones s
            ON s.id = ps.id_seccion
        JOIN materias m
            ON m.id = ps.id_materia
        JOIN usuarios up
            ON up.id = ps.id_usuario
        JOIN horarios h
            ON h.id_profesor_seccion = ps.id
        JOIN bloque_horario bh
            ON bh.id = h.id_bloque_horario
        WHERE i.estatus = 1
            AND im.estatus = 1
            AND ps.estatus = 1
            AND h.estatus = 1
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
- Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_horario_estudiantes");
    }
};