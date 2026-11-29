<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PensumController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\HorarioController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/prueba', function () {
    return response()->json([
        'status' => 'ok',
        'mensaje' => 'Conexión exitosa con Laravel 13 desde Android/Web',
        'fecha' => now()->toDateTimeString(),
        'datos' => [
            ['id' => 1, 'nombre' => 'Matemática I'],
            ['id' => 2, 'nombre' => 'Programación II'],
        ]
    ]);
});

Route::get('/carreras', [PensumController::class, 'carreras']);
Route::get('/carreras/{id}/pensum', [PensumController::class, 'pensumPorCarrera']);



Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);



Route::prefix('horarios')->group(function () {
        Route::get('/bloques', [HorarioController::class, 'bloquesDisponibles']);
        Route::get('/estudiante/{idEstudiante}/periodo/{idPeriodo}', [HorarioController::class, 'horarioEstudiante']);
        Route::get('/profesor/{idProfesor}/periodo/{idPeriodo}', [HorarioController::class, 'horarioProfesor']);
        Route::get('/seccion/{idProfesorSeccion}', [HorarioController::class, 'horarioSeccion']);

        Route::post('/asignar', [HorarioController::class, 'asignarBloques']);
        Route::delete('/bloque/{idHorario}', [HorarioController::class, 'eliminarBloque']);
    });
});
