<?php

// =========================================================================
// IMPORTACIÓN DE CONTROLADORES
// =========================================================================
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController; // HU-28
use App\Http\Controllers\Admin\EspecieController; // HU-50
use App\Http\Controllers\Admin\PublicacionController as AdminPublicacionController; // HU-27
use App\Http\Controllers\Admin\RazaController; // HU-50
use App\Http\Controllers\Admin\RefugioController;
use App\Http\Controllers\Admin\UsuarioController; // HU-26
use App\Http\Controllers\Adoptante\DashboardController;
use App\Http\Controllers\Adoptante\NotificacionController;
use App\Http\Controllers\Adoptante\PerfilController;
use App\Http\Controllers\Adoptante\SolicitudController; // HU-07
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Refugio\AdopcionController;
use App\Http\Controllers\Refugio\DashboardController as RefugioDashboardController;
use App\Http\Controllers\Refugio\NotificacionController as RefugioNotificacionController;
use App\Http\Controllers\Refugio\PublicacionController;
use App\Http\Controllers\Refugio\SolicitudRefugioController;
use App\Models\Localidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =========================================================================
// RUTAS PÚBLICAS (HU-14 y HU-15)
// =========================================================================
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/publicaciones/{publicacion}', [HomeController::class, 'show'])->name('publicaciones.show');
Route::get('/localidades', function (Request $request) {
    return Localidad::where('provincia_id', $request->integer('provincia_id'))
        ->orderBy('nombre')
        ->get(['id', 'nombre']);
})->name('localidades.index');

// =========================================================================
// RUTAS GENERALES (Usuarios autenticados)
// =========================================================================
Route::get('/dashboard', function () {
    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'refugio' => redirect()->route('refugio.dashboard'),
        'adoptante' => redirect()->route('adoptante.dashboard'),
        default => redirect('/'),
    };
})->middleware(['auth'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =========================================================================
// RUTAS DE ADOPTANTE (HU-07, HU-16, HU-18 y HU-24)
// =========================================================================
Route::middleware(['auth', 'role:adoptante'])->prefix('mi-perfil')->group(function () {
    // HU-18
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('adoptante.dashboard');
    // HU-16
    Route::post('/publicaciones/{publicacion}/solicitar', [SolicitudController::class, 'store'])->name('solicitudes.store');
    // HU-24
    Route::get('/notificaciones', [NotificacionController::class, 'index'])->name('adoptante.notificaciones.index');
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'markAsRead'])->name('adoptante.notificaciones.leer');
    // HU-07
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('adoptante.perfil.edit');
    Route::patch('/perfil', [PerfilController::class, 'update'])->name('adoptante.perfil.update');
    // HU-08: Dar de baja la cuenta
    Route::delete('/perfil', [PerfilController::class, 'destroy'])->name('adoptante.perfil.destroy');
    // HU-17: Cancelar Solicitud
    Route::patch('/solicitudes/{solicitud}/cancelar', [SolicitudController::class, 'cancelar'])->name('adoptante.solicitudes.cancelar');
});

// =========================================================================
// RUTAS DE ADMINISTRADOR (HU-9, HU-26, HU-27, HU-28)
// =========================================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    // HU-28
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/backup', [BackupController::class, 'descargar'])->name('admin.backup.download');
    Route::post('/backup/importar', [BackupController::class, 'importar'])->name('admin.backup.restore');
    // HU-09
    Route::get('/refugios/crear', [RefugioController::class, 'create'])->name('admin.refugios.create');
    Route::post('/refugios', [RefugioController::class, 'store'])->name('admin.refugios.store');
    // HU-26
    Route::get('/adoptantes', [UsuarioController::class, 'adoptantes'])->name('admin.adoptantes.index');
    Route::get('/refugios', [UsuarioController::class, 'refugios'])->name('admin.refugios.index');
    // HU-51: historial y reactivación de adoptantes dados de baja
    Route::get('/adoptantes/baja', [UsuarioController::class, 'adoptantesBaja'])->name('admin.adoptantes.baja');
    Route::post('/adoptantes/{id}/reactivar', [UsuarioController::class, 'reactivar'])->name('admin.adoptantes.reactivar');
    // HU-27
    Route::get('/publicaciones', [AdminPublicacionController::class, 'index'])->name('admin.publicaciones.index');
    Route::delete('/publicaciones/{publicacion}', [AdminPublicacionController::class, 'destroy'])->name('admin.publicaciones.destroy');
    Route::post('/publicaciones/{id}/restaurar', [AdminPublicacionController::class, 'restore'])->name('admin.publicaciones.restore');
    // HU-10: Editar y Bloquear Refugios
    Route::get('/refugios/{refugio}/editar', [RefugioController::class, 'edit'])->name('admin.refugios.edit');
    Route::patch('/refugios/{refugio}', [RefugioController::class, 'update'])->name('admin.refugios.update');
    Route::patch('/refugios/{refugio}/toggle', [RefugioController::class, 'toggleActivo'])->name('admin.refugios.toggle');

    // HU-50: catálogos de especies y razas
    Route::get('/especies', [EspecieController::class, 'index'])->name('admin.especies.index');
    Route::get('/especies/crear', [EspecieController::class, 'create'])->name('admin.especies.create');
    Route::post('/especies', [EspecieController::class, 'store'])->name('admin.especies.store');
    Route::get('/especies/{especie}/editar', [EspecieController::class, 'edit'])->name('admin.especies.edit');
    Route::patch('/especies/{especie}', [EspecieController::class, 'update'])->name('admin.especies.update');
    Route::patch('/especies/{especie}/toggle', [EspecieController::class, 'toggleActivo'])->name('admin.especies.toggle');

    Route::get('/razas', [RazaController::class, 'index'])->name('admin.razas.index');
    Route::get('/razas/crear', [RazaController::class, 'create'])->name('admin.razas.create');
    Route::post('/razas', [RazaController::class, 'store'])->name('admin.razas.store');
    Route::get('/razas/{raza}/editar', [RazaController::class, 'edit'])->name('admin.razas.edit');
    Route::patch('/razas/{raza}', [RazaController::class, 'update'])->name('admin.razas.update');
    Route::patch('/razas/{raza}/toggle', [RazaController::class, 'toggleActivo'])->name('admin.razas.toggle');
});

// =========================================================================
// RUTAS DE REFUGIO (HU-11, HU-12, HU-19, HU-20, HU-21, HU-22, HU-28)
// =========================================================================
Route::middleware(['auth', 'role:refugio', 'refugio.activo'])->prefix('refugio')->name('refugio.')->group(function () {
    // HU-28
    Route::get('/dashboard', [RefugioDashboardController::class, 'index'])->name('dashboard');

    // HU-42: bandeja de notificaciones del refugio
    Route::get('/notificaciones', [RefugioNotificacionController::class, 'index'])->name('notificaciones.index');
    Route::patch('/notificaciones/{id}/leer', [RefugioNotificacionController::class, 'markAsRead'])->name('notificaciones.leer');

    // HU-11
    Route::get('/publicaciones/crear', [PublicacionController::class, 'create'])->name('publicaciones.create');
    Route::post('/publicaciones', [PublicacionController::class, 'store'])->name('publicaciones.store');

    // HU-12 (Editar Publicación - NUEVO)
    Route::get('/publicaciones/{publicacion}/editar', [PublicacionController::class, 'edit'])->name('publicaciones.edit');
    Route::patch('/publicaciones/{publicacion}', [PublicacionController::class, 'update'])->name('publicaciones.update');

    // HU-19, HU-20, HU-21
    Route::get('solicitudes', [SolicitudRefugioController::class, 'index'])->name('solicitudes.index');
    Route::get('solicitudes/{solicitud}', [SolicitudRefugioController::class, 'show'])->name('solicitudes.show');
    Route::patch('solicitudes/{solicitud}/aceptar', [SolicitudRefugioController::class, 'aceptar'])->name('solicitudes.aceptar');
    Route::patch('solicitudes/{solicitud}/revertir', [SolicitudRefugioController::class, 'revertir'])->name('solicitudes.revertir');
    Route::patch('solicitudes/{solicitud}/rechazar', [SolicitudRefugioController::class, 'rechazar'])->name('solicitudes.rechazar');
    Route::patch('solicitudes/{solicitud}/entrevista', [SolicitudRefugioController::class, 'agendarEntrevista'])->name('solicitudes.entrevista');

    // HU-22 / HU-47
    Route::get('/adopciones', [AdopcionController::class, 'index'])->name('adopciones.index');
    Route::patch('/adopciones/{adopcion}/estado', [AdopcionController::class, 'updateEstado'])->name('adopciones.estado');

    // HU-13: Dar de baja publicación
    Route::delete('/publicaciones/{publicacion}', [PublicacionController::class, 'destroy'])->name('publicaciones.destroy');
});

// =========================================================================
// RUTAS DE AUTENTICACIÓN (Breeze)
// =========================================================================
require __DIR__.'/auth.php';
