<?php

namespace App\Services;

use App\Models\Inscripcione;
use App\Models\InscripcionMateria;
use App\Models\PeriodoAcademico;
use App\Models\ProfesorSeccion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class InscripcionService
{
    /**
     * 1. Verifica que el período académico esté activo y dentro de fechas válidas.
     */
    public function obtenerPeriodoVigente(int $periodoId): PeriodoAcademico
    {
        $hoy = Carbon::today()->toDateString();

        $periodo = PeriodoAcademico::where('id', $periodoId)
            ->where('estatus', 1)
            ->whereDate('fecha_inicio', '<=', $hoy)
            ->whereDate('fecha_culminacion', '>=', $hoy)
            ->first();

        if (!$periodo) {
            throw ValidationException::withMessages([
                'id_periodo_academico' => ['El período académico no está activo o está fuera de las fechas permitidas.'],
            ]);
        }

        return $periodo;
    }

    /**
     * 2. Registra la inscripción inicial (o reutiliza la planilla existente) y anexa materias.
     */
    public function registrarInscripcion(array $datos): Inscripcione
    {
        return DB::transaction(function () use ($datos) {
            // Validar vigencia del período
            $this->obtenerPeriodoVigente($datos['id_periodo_academico']);

            // Obtener o crear la planilla maestra sin duplicar por usuario/carrera/período
            $inscripcion = Inscripcione::firstOrCreate(
                [
                    'id_usuario'           => $datos['id_usuario'],
                    'id_carrera'           => $datos['id_carrera'],
                    'id_periodo_academico' => $datos['id_periodo_academico'],
                ],
                [
                    'id_semestre' => $datos['id_semestre'],
                    'id_seccion'  => $datos['id_seccion'],
                    'estatus'     => true,
                ]
            );

            // Anexar las materias seleccionadas aplicando validaciones
            $this->anexarMaterias($inscripcion, $datos['materias']);

            return $inscripcion->load([
                'usuario',
                'carrera',
                'semestre',
                'seccione',
                'periodo_academico',
                'inscripcion_materias.profesor_seccion',
            ]);
        });
    }

    /**
     * 3. Agrega materias a una planilla existente validando duplicidad y cruce horario.
     */
    public function anexarMaterias(Inscripcione $inscripcion, array $ofertasIds): Inscripcione
    {
        return DB::transaction(function () use ($inscripcion, $ofertasIds) {
            $this->obtenerPeriodoVigente($inscripcion->id_periodo_academico);

            // Materias actualmente activas del estudiante en esta planilla
            $activas = InscripcionMateria::with('profesor_seccion')
                ->where('id_inscripcion', $inscripcion->id)
                ->where('estatus', 1)
                ->get();

            $ofertasInscritasIds = $activas->pluck('id_profesor_seccion')->toArray();
            $materiasInscritasIds = $activas->pluck('profesor_seccion.id_materia')->filter()->toArray();

            foreach ($ofertasIds as $ofertaId) {
                $oferta = ProfesorSeccion::findOrFail($ofertaId);

                // Regla A: No duplicar la misma oferta ni dos secciones de la misma materia
                if (in_array($oferta->id, $ofertasInscritasIds) || in_array($oferta->id_materia, $materiasInscritasIds)) {
                    throw ValidationException::withMessages([
                        'materias' => ["La materia ya se encuentra inscrita en el período actual (oferta #{$oferta->id})."],
                    ]);
                }

                // Regla B: Validar cruce de bloques horarios contra materias activas
                $this->validarCruceHorario($ofertasInscritasIds, $oferta->id);

                // Registrar detalle (o reactivar si estaba retirada)
                InscripcionMateria::updateOrCreate(
                    [
                        'id_inscripcion'      => $inscripcion->id,
                        'id_profesor_seccion' => $oferta->id,
                    ],
                    [
                        'estatus' => 1,
                    ]
                );

                $ofertasInscritasIds[] = $oferta->id;
                $materiasInscritasIds[] = $oferta->id_materia;
            }

            return $inscripcion->fresh([
                'inscripcion_materias.profesor_seccion',
            ]);
        });
    }

    /**
     * 4. Retira una materia inscrita (estatus = 0) sin eliminar el registro histórico.
     */
    public function retirarMateria(int $inscripcionMateriaId): InscripcionMateria
    {
        $detalle = InscripcionMateria::with('inscripcione')->findOrFail($inscripcionMateriaId);

        // Verificar que el período siga vigente antes de permitir el retiro
        $this->obtenerPeriodoVigente($detalle->inscripcione->id_periodo_academico);

        $detalle->estatus = 0;
        $detalle->save();

        return $detalle;
    }

/**
     * Verifica colisiones de día y bloque horario en la tabla `horarios`
     * usando `dia_semana`, `id_bloque_horario` y `estatus = 1`.
     */
    protected function validarCruceHorario(array $ofertasActivasIds, int $nuevaOfertaId): void
    {
        if (empty($ofertasActivasIds)) {
            return;
        }

        $horariosNuevos = DB::table('horarios')
            ->where('id_profesor_seccion', $nuevaOfertaId)
            ->where('estatus', 1)
            ->get();

        if ($horariosNuevos->isEmpty()) {
            return;
        }

        $horariosActuales = DB::table('horarios')
            ->whereIn('id_profesor_seccion', $ofertasActivasIds)
            ->where('estatus', 1)
            ->get();

        foreach ($horariosNuevos as $nuevo) {
            foreach ($horariosActuales as $actual) {
                if (
                    (string) $nuevo->dia_semana === (string) $actual->dia_semana &&
                    (int) $nuevo->id_bloque_horario === (int) $actual->id_bloque_horario
                ) {
                    throw ValidationException::withMessages([
                        'materias' => [
                            "Cruce horario detectado en el día {$nuevo->dia_semana} (bloque #{$nuevo->id_bloque_horario}).",
                        ],
                    ]);
                }
            }
        }
    }
}