<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'nombre'      => 'Administrador',
                'descripcion' => 'Acceso total al sistema, configuración general y gestión de usuarios.',
                'estatus'     => 1,
            ],
            [
                'nombre'      => 'Coordinador',
                'descripcion' => 'Gestión académica, oferta de secciones, asignación de horarios e inscripciones.',
                'estatus'     => 1,
            ],
            [
                'nombre'      => 'Profesor',
                'descripcion' => 'Consulta de carga horaria semanal, secciones asignadas y gestión de notas.',
                'estatus'     => 1,
            ],
            [
                'nombre'      => 'Estudiante',
                'descripcion' => 'Consulta de horario personal, inscripción de materias y historial académico.',
                'estatus'     => 1,
            ],
        ];

        foreach ($roles as $rol) {
            DB::table('roles')->updateOrInsert(
                ['nombre' => $rol['nombre']],
                [                         
                    'descripcion' => $rol['descripcion'],
                    'estatus'     => $rol['estatus'],
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]
            );
        }
    }
}