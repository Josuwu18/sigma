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
        DB::statement("CREATE OR REPLACE VIEW vw_usuarios_roles AS
        SELECT
            u.id            AS id_usuario,
            u.nombres,
            u.apellidos,
            CONCAT(u.nombres, ' ', u.apellidos) AS nombre_completo,
            u.cedula,
            u.genero,
            u.correo,
            u.telefono,
            r.id            AS id_rol,
            r.nombre        AS rol
        FROM usuarios u
        JOIN usuario_rol ur
            ON u.id = ur.id_usuarios
        JOIN roles r
            ON ur.id_rol = r.id
        WHERE u.estatus = 1
            AND ur.estatus = 1
            AND r.estatus = 1
        ORDER BY u.apellidos ASC, u.nombres ASC");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS vw_usuarios_roles");
    }
};
