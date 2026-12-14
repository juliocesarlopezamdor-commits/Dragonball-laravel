<?php

use App\Http\Controllers\Auth\CuentaController;
use App\Http\Controllers\DueloController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\PeleadorController;
use App\Http\Controllers\ResultadoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

// -- Público ---------------------------------------------------------------------------
Route::get('/', [InicioController::class, 'home'])->name('inicio');

Route::prefix('cuentas')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('registro', [CuentaController::class, 'registroForm'])->name('registro');
        Route::post('registro', [CuentaController::class, 'registro']);
        Route::get('iniciar-sesion', [CuentaController::class, 'loginForm'])->name('login');
        Route::post('iniciar-sesion', [CuentaController::class, 'login']);
    });
    Route::middleware('auth')->group(function () {
        Route::post('cerrar-sesion', [CuentaController::class, 'logout'])->name('logout');
        Route::get('perfil', [CuentaController::class, 'perfil'])->name('perfil');
        Route::post('perfil', [CuentaController::class, 'actualizarPerfil'])->name('perfil.actualizar');
    });
});

// -- Administradores (el middleware 'admin' responde 403 a usuarios normales) -----------------
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('panel', [InicioController::class, 'dashboard'])->name('dashboard');

    Route::get('peleadores/nuevo', [PeleadorController::class, 'create'])->name('peleadores.create');
    Route::post('peleadores', [PeleadorController::class, 'store'])->name('peleadores.store');
    Route::get('peleadores/{peleador}/editar', [PeleadorController::class, 'edit'])->whereNumber('peleador')->name('peleadores.edit');
    Route::put('peleadores/{peleador}', [PeleadorController::class, 'update'])->whereNumber('peleador')->name('peleadores.update');
    Route::post('peleadores/{peleador}/baja', [PeleadorController::class, 'baja'])->whereNumber('peleador')->name('peleadores.baja');
    Route::post('peleadores/{peleador}/reactivar', [PeleadorController::class, 'reactivar'])->whereNumber('peleador')->name('peleadores.reactivar');
    Route::post('peleadores/{peleador}/imagen-api', [PeleadorController::class, 'imagenApi'])->whereNumber('peleador')->name('peleadores.imagen_api');
    Route::delete('peleadores/{peleador}', [PeleadorController::class, 'destroy'])->whereNumber('peleador')->name('peleadores.destroy');

    Route::get('duelos/nuevo', [DueloController::class, 'create'])->name('duelos.create');
    Route::post('duelos', [DueloController::class, 'store'])->name('duelos.store');
    Route::get('duelos/{duelo}/editar', [DueloController::class, 'edit'])->whereNumber('duelo')->name('duelos.edit');
    Route::put('duelos/{duelo}', [DueloController::class, 'update'])->whereNumber('duelo')->name('duelos.update');
    Route::post('duelos/{duelo}/iniciar', [DueloController::class, 'iniciar'])->whereNumber('duelo')->name('duelos.iniciar');
    Route::post('duelos/{duelo}/cancelar', [DueloController::class, 'cancelar'])->whereNumber('duelo')->name('duelos.cancelar');
    Route::delete('duelos/{duelo}', [DueloController::class, 'destroy'])->whereNumber('duelo')->name('duelos.destroy');

    Route::get('resultados/nuevo', [ResultadoController::class, 'create'])->name('resultados.create');
    Route::post('resultados', [ResultadoController::class, 'store'])->name('resultados.store');
    Route::get('resultados/{resultado}/editar', [ResultadoController::class, 'edit'])->whereNumber('resultado')->name('resultados.edit');
    Route::put('resultados/{resultado}', [ResultadoController::class, 'update'])->whereNumber('resultado')->name('resultados.update');
});

// -- Consulta: cualquier usuario registrado -------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('peleadores', [PeleadorController::class, 'index'])->name('peleadores.index');
    Route::get('peleadores/{peleador}', [PeleadorController::class, 'show'])->whereNumber('peleador')->name('peleadores.show');
    Route::get('duelos', [DueloController::class, 'index'])->name('duelos.index');
    Route::get('duelos/{duelo}', [DueloController::class, 'show'])->whereNumber('duelo')->name('duelos.show');
    Route::get('resultados', [ResultadoController::class, 'index'])->name('resultados.index');
});

// Cualquier otra ruta: 404 personalizado (dentro del grupo web para conservar sesión y usuario).
// Si la URL existe pero con otro método HTTP (p. ej. GET a una acción POST), responde 405 en lugar de 404.
Route::fallback(function (Request $request) {
    foreach (['POST', 'PUT', 'DELETE'] as $metodo) {
        try {
            Route::getRoutes()->match(Request::create($request->getPathInfo(), $metodo));
            $existe = true;
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            $existe = false;
        }
        if ($existe) {
            abort(405);
        }
    }
    abort(404);
});
