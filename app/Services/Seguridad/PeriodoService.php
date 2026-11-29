<?php

namespace App\Services\Seguridad;

use App\Models\PeriodoAcademico;

class PeriodoService
{
    public function verificarPeriodoActual(int $idPeriodo): bool
    {
        $ultimoPeriodo = PeriodoAcademico::where('estatus',1)->latest('id')->first();

        if (! $ultimoPeriodo) {
            return false;
        }

        return $idPeriodo === $ultimoPeriodo->id;
    }
}
