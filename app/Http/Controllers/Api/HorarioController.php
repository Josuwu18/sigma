<?php

namespace App\Http\Controllers;

use App\Services\Horarios\HorarioService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HorarioController extends Controller
{
    public function __construct(
        protected HorarioService $horarioService
    ) {}

    /**
     * Obtener el horario de un estudiante en un período.
     */
    public function horarioEstudiante(int $idEstudiante, int $idPeriodo): JsonResponse
    {
        $horario = $this->horarioService->buscarHorarioEstudiante($idEstudiante, $idPeriodo);

        return response()->json([
            'ok'   => true,
            'data' => $horario,
        ]);
    }

    /**
     * Obtener el horario de un profesor en un período.
     */
    public function horarioProfesor(int $idProfesor, int $idPeriodo): JsonResponse
    {
        $horario = $this->horarioService->buscarHorarioProfesor($idProfesor, $idPeriodo);

        return response()->json([
            'ok'   => true,
            'data' => $horario,
        ]);
    }

    /**
     * Obtener los bloques asignados a una oferta (profesor_seccion).
     */
    public function horarioSeccion(int $idProfesorSeccion): JsonResponse
    {
        $horario = $this->horarioService->obtenerHorarioSeccion($idProfesorSeccion);

        return response()->json([
            'ok'   => true,
            'data' => $horario,
        ]);
    }

    /**
     * Catálogo de bloques horarios disponibles (turno diurno) para armar la tabla.
     */
    public function bloquesDisponibles(): JsonResponse
    {
        $bloques = $this->horarioService->obtenerBloquesDisponiblesDiurno();

        return response()->json([
            'ok'   => true,
            'data' => $bloques,
        ]);
    }

    /**
     * Asignar uno o varios bloques horarios a una oferta (Coordinación).
     */
    public function asignarBloques(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'id_profesor_seccion'         => 'required|integer|min:1',
            'bloques'                     => 'required|array|min:1',
            'bloques.*.dia_semana'        => 'required|string|in:Lunes,Martes,Miércoles,Jueves,Viernes,Sábado',
            'bloques.*.id_bloque_horario' => 'required|integer|min:1',
        ]);

        try {
            $this->horarioService->asignarBloques(
                (int) $datos['id_profesor_seccion'],
                $datos['bloques']
            );

            return response()->json([
                'ok'      => true,
                'message' => 'Bloques horarios asignados correctamente.',
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'ok'      => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Eliminar (desactivar) un bloque horario específico de una sección.
     */
    public function eliminarBloque(int $idHorario): JsonResponse
    {
        $eliminado = $this->horarioService->eliminarBloque($idHorario);

        if (!$eliminado) {
            return response()->json([
                'ok'      => false,
                'message' => 'El bloque horario no existe o ya fue eliminado.',
            ], 404);
        }

        return response()->json([
            'ok'      => true,
            'message' => 'Bloque horario eliminado correctamente.',
        ]);
    }
}