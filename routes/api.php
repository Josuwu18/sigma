<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PensumController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\OfertaAcademicaController;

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
    
    Route::get('/inscripciones/periodo-activo', [OfertaAcademicaController::class, 'periodoActivo']);
    Route::get('/inscripciones/oferta', [OfertaAcademicaController::class, 'oferta']);
    Route::get('/inscripciones/planilla/{usuario}', [InscripcionController::class, 'planilla'])->whereNumber('usuario');
    Route::get('/inscripciones/seccion/{id}/nomina', [InscripcionController::class, 'nomina'])->whereNumber('id');
    
    Route::apiResource('inscripciones', InscripcionController::class);
    Route::post('/inscripciones/{id}/materias', [InscripcionController::class, 'agregarMaterias'])->whereNumber('id');
    Route::patch('/inscripciones/materias/{id}/retirar', [InscripcionController::class, 'retirarMateria'])->whereNumber('id');
});