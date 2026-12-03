<?php

use App\Http\Controllers\Equipo1Controller;
use App\Http\Controllers\Equipo3Controller; // Import controller equipo 3
use App\Http\Controllers\Equipo4Controller;
use App\Http\Controllers\Equipo5Controller;
use App\Http\Controllers\Equipo6Controller;
use App\Http\Controllers\Equipo7Controller;
use App\Http\Controllers\OperationsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/generate-password', [
    OperationsController::class,
    'generate',
]);
Route::post('/equipo-2/evaluar-espacio', [
    OperationsController::class,
    'evaluarEspacio',
])->middleware('throttle:30,1');

Route::post('/equipo-1/evaluar-riesgos', [
    Equipo1Controller::class,
    'evaluate',
]);

// Ruta del equipo 3
Route::post('/equipo-3/validar-vuelo', [Equipo3Controller::class, 'procesarVuelo']);

Route::post('/equipo-4/evaluar-reinscripcion', [Equipo4Controller::class, 'evaluarReinscripcion'])
    ->middleware('throttle:60,1');

// Equipo 6 — Evaluador de calificaciones por unidades
Route::post('/equipo-6/procesar', [Equipo6Controller::class, 'procesar']);
Route::match(['get', 'put', 'patch', 'delete'], '/equipo-6/procesar', [Equipo6Controller::class, 'metodoNoPermitido']);
Route::post('/equipo-5/evaluar-beca', [Equipo5Controller::class, 'evaluar']);

Route::post('/equipo-7/validar-horario', [
    Equipo7Controller::class,
    'validarHorario',
]);
