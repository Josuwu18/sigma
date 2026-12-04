<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inscripcione;
use App\Services\InscripcionService;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    protected InscripcionService $inscripcionService;

    public function __construct(InscripcionService $inscripcionService)
    {
        $this->inscripcionService = $inscripcionService;
    }

    public function index(Request $request)
    {
        $query = Inscripcione::with([
            'usuario',
            'carrera',
            'semestre',
            'seccione',
            'periodo_academico',
            'inscripcion_materias.profesor_seccion',
        ]);

        if ($request->filled('id_usuario')) {
            $query->where('id_usuario', $request->integer('id_usuario'));
        }

        if ($request->filled('id_periodo_academico')) {
            $query->where('id_periodo_academico', $request->integer('id_periodo_academico'));
        }

        return response()->json([
            'status' => 'ok',
            'datos' => $query->orderByDesc('id')->get(),
        ], 200);
    }

    public function show($id)
    {
        $inscripcion = Inscripcione::with([
            'usuario',
            'carrera',
            'semestre',
            'seccione',
            'periodo_academico',
            'inscripcion_materias.profesor_seccion',
        ])->findOrFail($id);

        return response()->json([
            'status' => 'ok',
            'datos' => $inscripcion,
        ], 200);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'id_usuario'           => 'required|exists:usuarios,id',
            'id_carrera'           => 'required|exists:carreras,id',
            'id_semestre'          => 'required|exists:semestres,id',
            'id_seccion'           => 'required|exists:secciones,id',
            'id_periodo_academico' => 'required|exists:periodo_academicos,id',
            'materias'             => 'required|array|min:1',
            'materias.*'           => 'required|exists:profesor_seccion,id',
        ]);

        $inscripcion = $this->inscripcionService->registrarInscripcion($datos);

        return response()->json([
            'status'  => 'ok',
            'mensaje' => 'Inscripción registrada exitosamente.',
            'datos'   => $inscripcion,
        ], 201);
    }

    public function agregarMaterias(Request $request, $id)
    {
        $datos = $request->validate([
            'materias'   => 'required|array|min:1',
            'materias.*' => 'required|exists:profesor_seccion,id',
        ]);

        $inscripcion = Inscripcione::findOrFail($id);
        $actualizada = $this->inscripcionService->anexarMaterias($inscripcion, $datos['materias']);

        return response()->json([
            'status'  => 'ok',
            'mensaje' => 'Materias agregadas exitosamente.',
            'datos'   => $actualizada,
        ], 200);
    }

    public function retirarMateria($id)
    {
        $detalle = $this->inscripcionService->retirarMateria((int) $id);

        return response()->json([
            'status'  => 'ok',
            'mensaje' => 'Materia retirada exitosamente.',
            'datos'   => $detalle,
        ], 200);
    }
    public function planilla(Request $request, $usuario)
    {
        $query = Inscripcione::with([
            'usuario',
            'carrera',
            'semestre',
            'seccione',
            'periodo_academico',
            'inscripcion_materias' => function ($q) {
                $q->where('estatus', 1)->with('profesor_seccion');
            },
        ])->where('id_usuario', (int) $usuario);

        if ($request->filled('id_periodo_academico')) {
            $query->where('id_periodo_academico', $request->integer('id_periodo_academico'));
        } else {
            $periodoActivoId = \App\Models\PeriodoAcademico::where('estatus', 1)
                ->orderByDesc('id')
                ->value('id');

            if ($periodoActivoId) {
                $query->where('id_periodo_academico', $periodoActivoId);
            }
        }

        $planilla = $query->orderByDesc('id')->first();

        if (! $planilla) {
            return response()->json([
                'status'  => 'error',
                'mensaje' => 'No se encontró planilla de inscripción para el usuario en el período consultado.',
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'status' => 'ok',
            'datos'  => $planilla,
        ], 200);
    }

    public function nomina($id)
    {
        $oferta = \App\Models\ProfesorSeccion::with([
            'usuario',
            'materia',
            'seccione',
            'carrera',
            'periodo_academico',
        ])->findOrFail((int) $id);

        $inscritos = \App\Models\InscripcionMateria::with([
            'inscripcione.usuario',
            'inscripcione.carrera',
            'inscripcione.seccione',
        ])
            ->where('id_profesor_seccion', (int) $id)
            ->where('estatus', 1)
            ->get();

        return response()->json([
            'status' => 'ok',
            'oferta' => $oferta,
            'total'  => $inscritos->count(),
            'datos'  => $inscritos,
        ], 200);
    }
}