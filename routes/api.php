<?php

use App\Http\Controllers\Equipo1Controller;
use App\Http\Controllers\Equipo3Controller; // Import controller equipo 3
use App\Http\Controllers\Equipo4Controller;
use App\Http\Controllers\Equipo5Controller;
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

Route::post('/equipo-1/evaluar-riesgos', [
    Equipo1Controller::class,
    'evaluate',
]);

// Ruta del equipo 3
Route::post('/equipo-3/validar-vuelo', [Equipo3Controller::class, 'procesarVuelo']);

Route::post('/equipo-4/evaluar-reinscripcion', [Equipo4Controller::class, 'evaluarReinscripcion'])
    ->middleware('throttle:60,1');

Route::post('/equipo-5/evaluar-beca', [Equipo5Controller::class, 'evaluar']);
