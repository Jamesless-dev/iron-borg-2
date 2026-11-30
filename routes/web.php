<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MiembroController;
use App\Http\Controllers\MembresiaController;
use App\Http\Controllers\AsistenciaController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\PortalClienteController;

// ============================================================
// 1. Raíz
// ============================================================
Route::get('/', fn () => redirect()->route('login'));

// ============================================================
// 2. Públicas
// ============================================================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ============================================================
// 2b. Portal del cliente (público, sin login): consulta por DNI
//     POST (el DNI no queda en la URL) y limitado a 10 intentos/min por IP
// ============================================================
Route::get('/consultas', [PortalClienteController::class, 'index'])->name('portal.index');
Route::post('/consultas', [PortalClienteController::class, 'consultar'])
    ->middleware('throttle:10,1')
    ->name('portal.consultar');

// ============================================================
// 3. Protegidas (UN SOLO grupo auth + check.inactivity)
// ============================================================
Route::middleware(['auth', 'check.inactivity'])->group(function () {

    // --- Dashboard (P-02) ---
    Route::get('/dashboard', function () {
        $usuario = auth()->user();
        return redirect()->route($usuario->rol === 'Administrador' ? 'admin.dashboard' : 'recepcion.dashboard');
    })->name('dashboard');

    // Estas dos rutas SÍ usan el controlador que calcula los datos
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/recepcion/dashboard', [DashboardController::class, 'index'])->name('recepcion.dashboard');

    // --- Miembros ---
    Route::get('/miembros', [MiembroController::class, 'index'])->name('miembros.index');
    Route::post('/miembros', [MiembroController::class, 'store'])->name('miembros.store');
    Route::put('/miembros/{idMiembro}', [MiembroController::class, 'update'])->name('miembros.update');
    Route::get('/miembros/verificar-dni', [MiembroController::class, 'verificarDni'])->name('miembros.verificarDni');
    Route::get('/miembros/buscar', [MiembroController::class, 'buscar'])->name('miembros.buscar');
    Route::get('/miembros/nuevo', fn () => redirect()->route('miembros.index'))->name('miembros.create');

    // --- Membresías ---
    Route::get('/membresias', [MembresiaController::class, 'index'])->name('membresias.index');
    Route::get('/membresias/buscar', [MembresiaController::class, 'buscar'])->name('membresias.buscar');
    Route::post('/membresias/{id}/renovar', [MembresiaController::class, 'renovar'])->name('membresias.renovar');
    Route::post('/membresias/{id}/cancelar', [MembresiaController::class, 'cancelar'])->name('membresias.cancelar');

    // --- Asistencias ---
    Route::get('/asistencias', [AsistenciaController::class, 'index'])->name('asistencias.index');
    Route::get('/asistencias/dia', [AsistenciaController::class, 'dia'])->name('asistencias.dia');
    Route::get('/asistencias/identificar', [AsistenciaController::class, 'identificar'])->name('asistencias.identificar');
    Route::post('/asistencias/registrar', [AsistenciaController::class, 'registrar'])->name('asistencias.registrar');
    Route::post('/asistencias/{idAsistencia}/salida', [AsistenciaController::class, 'registrarSalida'])->name('asistencias.salida');

    // --- Pagos ---
    Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
    Route::get('/pagos/buscar', [PagoController::class, 'buscar'])->name('pagos.buscar');
    Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');
    Route::get('/pagos/comprobante/{numero}', [PagoController::class, 'comprobante'])->name('pagos.comprobante');
    Route::get('/pagos/comprobante/{numero}/imprimir', [PagoController::class, 'imprimir'])->name('pagos.comprobante.imprimir');
    Route::get('/pagos/nuevo', fn () => redirect()->route('pagos.index'))->name('pagos.create');

    // --- Reportes ---
    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::post('/reportes/generar', [ReporteController::class, 'generar'])->name('reportes.generar');

    // --- Historial ---
    Route::get('/historial', [HistorialController::class, 'index'])->name('historial.index');

    // --- Configuración (solo Administrador) ---
    Route::middleware('role:Administrador')->prefix('configuracion')->name('configuracion.')->group(function () {
        Route::get('/', [ConfiguracionController::class, 'index'])->name('index');
        Route::post('/planes', [ConfiguracionController::class, 'storePlan'])->name('storePlan');
        Route::put('/planes/{idPlan}', [ConfiguracionController::class, 'updatePlan'])->name('updatePlan');
        Route::post('/planes/{idPlan}/toggle', [ConfiguracionController::class, 'togglePlan'])->name('togglePlan');
        Route::post('/parametros', [ConfiguracionController::class, 'updateParametros'])->name('updateParametros');
        Route::post('/usuarios/{idUsuario}/desbloquear', [ConfiguracionController::class, 'desbloquearUsuario'])->name('desbloquearUsuario');
    });
});