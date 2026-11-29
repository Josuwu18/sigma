<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\Seguridad\PeriodoService;
use App\Services\Seguridad\UsuarioService;

class HorarioService
{
    public function __construct(
        protected PeriodoService $periodoService,
        protected UsuarioService $usuarioservice
    ) {}
    
    public function buscarHorarioEstudiante(int $idEstudiante, int $idPeriodo): array
    {
        if (!$this->periodoService->verificarPeriodoActual($idPeriodo)) return [];
        if (!$this->usuarioservice->verificarEstudiante($idEstudiante)) return [];

        return DB::table('vw_horario_estudiantes')
            ->where('id_usuario_estudiante', $idEstudiante)
            ->where('id_periodo_academico', $idPeriodo)
            ->get()
            ->toArray();
    }

    public function buscarHorarioProfesor(int $idProfesor, int $idPeriodo): array
    {
        if (!$this->periodoService->verificarPeriodoActual($idPeriodo)) return [];
        if (!$this->usuarioservice->verificarProfesor($idProfesor)) return [];

        return
            DB::table('vw_horario_profesores')
            ->where('id_profesor', $idProfesor)
            ->where('id_periodo_academico', $idPeriodo)
            ->get()
            ->toArray();
    }

    public function asignarBloques() {}
}
