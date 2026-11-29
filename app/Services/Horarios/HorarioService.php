<?php

namespace App\Services\Horarios;

use App\Services\Gestion\OfertaAcademicaService;
use Illuminate\Support\Facades\DB;
use App\Services\Seguridad\PeriodoService;
use App\Services\Seguridad\UsuarioService;
use Exception;

class HorarioService
{
    public function __construct(
        protected PeriodoService $periodoService,
        protected UsuarioService $usuarioservice,
        protected OfertaAcademicaService $ofertaAcademicaService
    ) {}

    /**
     * Obtiene el horario del estudiante
     */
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

    /**
     * Obtiene el horario del Profesor
     */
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

    /**
     * Retorna los bloques exactos (materia, sección, día y horas) que chocan
     * con el horario actual del estudiante. Si retorna [], no hay choque.
     */
    public function verificarChoquesEstudiante(int $idEstudiante, int $idPeriodo, int $idProfesorSeccion): array
    {
        $bloquesNuevos = DB::table('horarios')
            ->where('id_profesor_seccion', $idProfesorSeccion)
            ->where('estatus', 1)
            ->get(['dia_semana', 'id_bloque_horario']);

        $choques = [];

        foreach ($bloquesNuevos as $bloque) {
            $materiaEnConflicto = DB::table('vw_horario_estudiantes')
                ->where('id_usuario_estudiante', $idEstudiante)
                ->where('id_periodo_academico', $idPeriodo)
                ->where('dia_semana', $bloque->dia_semana)
                ->where('id_bloque_horario', $bloque->id_bloque_horario)
                ->first([
                    'materia',
                    'codigo_materia',
                    'seccion',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                ]);

            if ($materiaEnConflicto) {
                $choques[] = $materiaEnConflicto;
            }
        }

        return $choques;
    }

    /**
     * Retorna el detalle de la clase que ya ocupa el profesor en ese día y bloque,
     * o null si está libre.
     */
    public function obtenerChoqueProfesor(int $idProfesor, int $idPeriodo, string $diaSemana, int $idBloqueHorario): ?object
    {
        return DB::table('vw_horario_profesores')
            ->where('id_profesor', $idProfesor)
            ->where('id_periodo_academico', $idPeriodo)
            ->where('dia_semana', $diaSemana)
            ->where('id_bloque_horario', $idBloqueHorario)
            ->first([
                'materia',
                'codigo_materia',
                'seccion',
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ]);
    }

    /**
     * Asignar los bloques de horario a los profesores
     */

   public function asignarBloques(int $idProfesorSeccion, array $bloques): void
    {
        // 1 Validar que la oferta exista y esté activa
        $oferta = $this->ofertaAcademicaService->obtenerOfertaActiva($idProfesorSeccion);

        if (!$oferta) {
            throw new Exception('La asignación profesor-sección no existe o está inactiva.');
        }

        // 2 Validar todos los bloques ANTES de abrir la transacción
        $bloquesValidados = [];

        foreach ($bloques as $bloque) {
            $diaSemana       = $bloque['dia_semana'];
            $idBloqueHorario = (int) $bloque['id_bloque_horario'];
            $llaveUnica      = "{$diaSemana}-{$idBloqueHorario}";

            // Evitar que vengan bloques repetidos dentro de la misma petición
            if (isset($bloquesValidados[$llaveUnica])) {
                throw new Exception("El bloque del día {$diaSemana} está duplicado en la solicitud.");
            }

            // Verificar choque con otras materias del profesor en la BD
            $choque = $this->obtenerChoqueProfesor(
                $oferta->id_usuario,
                $oferta->id_periodo_academico,
                $diaSemana,
                $idBloqueHorario
            );

            if ($choque) {
                throw new Exception(
                    "Choque de horario: el profesor ya dicta {$choque->materia} (Sección {$choque->seccion}) los {$choque->dia_semana} de {$choque->hora_inicio} a {$choque->hora_fin}."
                );
            }

            $bloquesValidados[$llaveUnica] = [
                'dia_semana'        => $diaSemana,
                'id_bloque_horario' => $idBloqueHorario,
            ];
        }

        // 3. Abrir transacción ÚNICAMENTE para persistir en base de datos
        DB::transaction(function () use ($idProfesorSeccion, $bloquesValidados) {
            foreach ($bloquesValidados as $bloque) {
                DB::table('horarios')->updateOrInsert(
                    [
                        'id_profesor_seccion' => $idProfesorSeccion,
                        'dia_semana'          => $bloque['dia_semana'],
                        'id_bloque_horario'   => $bloque['id_bloque_horario'],
                    ],
                    [
                        'estatus'    => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

     /**
     * Desactiva un bloque, cuando el coordinador, se equivoque
     */
    public function eliminarBloque(int $idHorario): bool
    {
        $filasAfectadas = DB::table('horarios')
            ->where('id', $idHorario)
            ->where('estatus', 1)
            ->update([
                'estatus'    => 0,
                'updated_at' => now(),
            ]);

        return $filasAfectadas > 0;
    }

     /**
     * Visualizar el horario completo de una seccion, permitido solo para Coordinador y Admin
     */

    public function obtenerHorarioSeccion(int $idProfesorSeccion): array
    {
        return DB::table('vw_horario_profesores')
            ->where('id_profesor_seccion', $idProfesorSeccion)
            ->get()
            ->toArray();
    }

     /**
     * Obtener los bloques horarios del turno diurno (mañana y tarde).
     * Principalmente para pintar el la tabla de visualizar
     */
    public function obtenerBloquesDisponiblesDiurno(): array
    {
        return DB::table('bloque_horario')
            ->where('estatus', 1)
            ->where('hora_inicio', '<', '17:00:00')
            ->orderBy('hora_inicio', 'asc')
            ->get(['id', 'hora_inicio', 'hora_fin'])
            ->toArray();
    }
}
