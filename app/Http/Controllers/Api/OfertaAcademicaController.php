<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OfertaAcademicaController extends Controller
{
    public function periodoActivo()
    {
        $hoy = Carbon::today()->toDateString();

        $periodo = PeriodoAcademico::where('estatus', 1)
            ->orderByDesc('id')
            ->first();

        if (! $periodo) {
            return response()->json([
                'status'  => 'error',
                'mensaje' => 'No existe un período académico activo.',
                'datos'   => null,
            ], 404);
        }

        $habilitadoPorFecha = $periodo->fecha_inicio->toDateString() <= $hoy
            && $periodo->fecha_culminacion->toDateString() >= $hoy;

        return response()->json([
            'status'               => 'ok',
            'habilitado_inscripcion' => $habilitadoPorFecha,
            'datos'                => $periodo,
        ], 200);
    }

    public function oferta(Request $request)
    {
        $datos = $request->validate([
            'id_carrera'           => 'required|integer|exists:carreras,id',
            'id_periodo_academico' => 'nullable|integer|exists:periodo_academicos,id',
            'id_semestre'          => 'nullable|integer|exists:semestres,id',
            'id_seccion'           => 'nullable|integer|exists:secciones,id',
        ]);

        $periodoId = $datos['id_periodo_academico'] ?? PeriodoAcademico::where('estatus', 1)
            ->orderByDesc('id')
            ->value('id');

        if (! $periodoId) {
            return response()->json([
                'status'  => 'error',
                'mensaje' => 'No hay un período académico activo para consultar la oferta.',
                'datos'   => [],
            ], 404);
        }

        $query = ProfesorSeccion::with([
            'usuario',
            'materia',
            'seccione',
            'carrera',
            'periodo_academico',
            'horarios' => function ($q) {
                $q->where('estatus', 1)
                    ->orderBy('dia_semana')
                    ->orderBy('id_bloque_horario');
            },
        ])
            ->where('id_carrera', $datos['id_carrera'])
            ->where('id_periodo_academico', $periodoId)
            ->where('estatus', 1);

        if (! empty($datos['id_semestre'])) {
            $semestreId = (int) $datos['id_semestre'];
            $query->whereHas('materia', function ($q) use ($semestreId) {
                $q->where('id_semestre', $semestreId);
            });
        }

        if (! empty($datos['id_seccion'])) {
            $query->where('id_seccion', (int) $datos['id_seccion']);
        }

        return response()->json([
            'status' => 'ok',
            'datos'  => $query->get(),
        ], 200);
    }
}