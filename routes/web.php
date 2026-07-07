<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PersonaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\CorrespondenciaController;
use App\Http\Controllers\CatalogoController;

// ═══════════════════════════════════════
// 1. AUTH / ACCESO
// ═══════════════════════════════════════

Route::get('/', fn() => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


// ═══════════════════════════════════════
// 2. RUTAS PROTEGIDAS (REQUIEREN LOGIN)
// ═══════════════════════════════════════

Route::middleware(['auth'])->group(function () {

    // ───────── ADMINISTRACIÓN DEL SISTEMA ─────────
    Route::middleware(['role:admin_sistema'])->group(function () {

        // Gestión de Personas
        Route::get('/personas', [PersonaController::class, 'index'])->name('personas.index');
        Route::post('/personas', [PersonaController::class, 'store'])->name('personas.store');
        Route::put('/personas/{id}', [PersonaController::class, 'update'])->name('personas.update');
        Route::delete('/personas/{id}', [PersonaController::class, 'destroy'])->name('personas.destroy');

        // Gestión de Usuarios
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
        Route::patch('/usuarios/{id}/toggle', [UsuarioController::class, 'toggleActivo'])->name('usuarios.toggle');
    });

    // ───────── GESTIÓN DE CORRESPONDENCIA (AMBOS ROLES) ─────────
    Route::get('/correspondencias', [CorrespondenciaController::class, 'index'])->name('correspondencias.index');
    Route::post('/correspondencias', [CorrespondenciaController::class, 'store'])->name('correspondencias.store');
    Route::get('/correspondencias/{id}', [CorrespondenciaController::class, 'show'])->name('correspondencias.show');
    Route::put('/correspondencias/{id}', [CorrespondenciaController::class, 'update'])->name('correspondencias.update');
    Route::delete('/correspondencias/{id}', [CorrespondenciaController::class, 'destroy'])->name('correspondencias.destroy');
    Route::post('/correspondencias/{id}/asignar', [CorrespondenciaController::class, 'asignar'])->name('correspondencias.asignar');
    Route::post('/correspondencias/{id}/finalizar', [CorrespondenciaController::class, 'finalizar'])->name('correspondencias.finalizar');

    // Ruta específica para visualizar/descargar el archivo (ahora guardado en la DB, BYTEA)
    Route::get('/correspondencias/{id}/archivo', [CorrespondenciaController::class, 'archivo'])->name('correspondencias.archivo');

    // ───────── CATÁLOGOS DEL SISTEMA ─────────

    // Tipos de Documento
    Route::get('/catalogos/tipos', [CatalogoController::class, 'tipos'])->name('tipos.index');
    Route::post('/catalogos/tipos', [CatalogoController::class, 'storeTipo'])->name('tipos.store');
    Route::put('/catalogos/tipos/{id}', [CatalogoController::class, 'updateTipo'])->name('tipos.update');
    Route::delete('/catalogos/tipos/{id}', [CatalogoController::class, 'destroyTipo'])->name('tipos.destroy');

    // Departamentos
    Route::get('/catalogos/departamentos', [CatalogoController::class, 'departamentos'])->name('departamentos.index');
    Route::post('/catalogos/departamentos', [CatalogoController::class, 'storeDepartamento'])->name('departamentos.store');
    Route::put('/catalogos/departamentos/{id}', [CatalogoController::class, 'updateDepartamento'])->name('departamentos.update');
    Route::delete('/catalogos/departamentos/{id}', [CatalogoController::class, 'destroyDepartamento'])->name('departamentos.destroy');

    // Archivadores (Ubicación física)
    Route::get('/catalogos/archivadores', [CatalogoController::class, 'archivadores'])->name('archivos.index');
    Route::post('/catalogos/archivadores', [CatalogoController::class, 'storeArchivador'])->name('archivos.store');
    Route::put('/catalogos/archivadores/{id}', [CatalogoController::class, 'updateArchivador'])->name('archivos.update');
    Route::delete('/catalogos/archivadores/{id}', [CatalogoController::class, 'destroyArchivador'])->name('archivos.destroy');

});