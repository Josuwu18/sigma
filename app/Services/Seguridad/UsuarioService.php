<?php

namespace App\Services\Seguridad;

use App\Models\Usuario;
use  Illuminate\Support\Facades\DB;

class UsuarioService
{
    public const rolProfesor = 3;
    Public const rolEstudiante =  4;

    private function verificarRolUsuario(int $idUsuario, int $idRol): bool {
        return DB::table('vw_usuarios_roles')
        ->where('id_usuario',$idUsuario)
        ->where('id_rol',$idRol)
        ->exists();
    }

    public function verificarEstudiante(int $idEstudiante): bool {
        return $this->verificarRolUsuario($idEstudiante,self::rolEstudiante);
    }

    public function verificarProfesor(int $idProfesor): bool {
        return $this->verificarRolUsuario($idProfesor,self::rolProfesor);
    }
}
