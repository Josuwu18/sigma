<?php

namespace App\Services\Gestion;

use Illuminate\Support\Facades\DB;

class OfertaAcademicaService
{
    /**
     * Obtiene los datos clave de una asignación profesor-sección activa,
     * o retorna null si no existe o está inactiva.
     */
    public function obtenerOfertaActiva(int $idProfesorSeccion){
    }

    /**
     * Verifica si la asignación profesor-sección existe y está activa.
     */
    public function verificarOfertaActiva(int $idProfesorSeccion): bool
    {
        return DB::table('profesor_seccion')
            ->where('id', $idProfesorSeccion)
            ->where('estatus', 1)
            ->exists();
    }
}