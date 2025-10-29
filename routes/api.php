<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CategoriaController;
use App\Http\Controllers\Api\NoticiaController;
use App\Http\Controllers\Api\CuponController;
use App\Http\Controllers\SocioController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/ 

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


//Route::middleware('auth:sanctum')->group(function () {
Route::get('/get-socios', [SocioController::class, 'get_socios']);

//});

Route::middleware('api')->group(function () {
    Route::post('/formulario-solicitud-ingreso', [SocioController::class, 'formulario_ingreso']);
    Route::post('/estado-solicitud', [SocioController::class, 'estado_solicitud']);
}); 
Route::middleware('app.api')->post('/auth/login', [AuthController::class, 'login']);
Route::middleware('app.api')->get('/noticias', [NoticiaController::class, 'index']);
Route::middleware('app.api')->get('/banners', [BannerController::class, 'index']);

Route::middleware(['app.api', 'auth:sanctum'])->group(function () {
    Route::get('/categorias', [CategoriaController::class, 'index']);
    Route::get('/negocios/activos', [\App\Http\Controllers\Api\NegocioController::class, 'activos']);
    Route::get('/sucursales/{sucursal}/beneficios', [\App\Http\Controllers\Api\BeneficioController::class, 'porSucursal']);
    Route::post('/beneficios/{beneficio}/cupones', [CuponController::class, 'store']);
    Route::post('/cupones/validar', [CuponController::class, 'validar']);
});


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/get-socios', [SocioController::class, 'get_socios']);
    Route::post('/formulario-solicitud-ingreso', [SocioController::class, 'formulario_ingreso']);
    Route::post('/estado-solicitud', [SocioController::class, 'estado_solicitud']); 
});