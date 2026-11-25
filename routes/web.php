<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DisciplineAdminController;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TeamAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\FixtureManagementController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('public.home');
Route::get('/posiciones', [PublicController::class, 'standings'])->name('public.standings');
Route::get('/fixture', [PublicController::class, 'fixture'])->name('public.fixture');
Route::get('/ayuda', [PublicController::class, 'help'])->name('public.help');
Route::get('/equipos', [TeamController::class, 'index'])->name('public.teams');
Route::get('/equipos/{team}', [TeamController::class, 'show'])->name('public.team');
Route::get('/participantes/{participant}/foto', [TeamController::class, 'photo'])->name('participants.photo');
Route::get('/publicaciones/archivos/{publicationMedia}', [PublicationController::class, 'media'])->name('publication-media.show');
Route::get('/dashboard', fn () => redirect()->route('public.home'))->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function (): void {
    Route::post('/sesion/volver-admin', [ImpersonationController::class, 'destroy'])->name('impersonation.destroy');

    Route::post('/publicaciones', [PublicationController::class, 'store'])->middleware('throttle:30,1')->name('publications.store');
    Route::delete('/publicaciones/{publication}', [PublicationController::class, 'destroy'])->name('publications.destroy');

    Route::get('/participantes/{participant}/documento', [TeamController::class, 'document'])->name('participants.document');

    Route::post('/equipos/{team}/disciplinas/{discipline}/inscribir', [RosterController::class, 'enroll'])->name('rosters.enroll');
    Route::put('/participantes/{participant}', [RosterController::class, 'update'])->name('participants.update');
    Route::delete('/equipos/{team}/disciplinas/{discipline}/participantes/{participant}', [RosterController::class, 'remove'])->name('rosters.remove');
    Route::post('/equipos/{team}/disciplinas/{discipline}/validar', [RosterController::class, 'validateList'])->name('rosters.validate');
});

Route::middleware(['auth', 'role:organizer,admin'])->group(function (): void {
    Route::post('/participantes/{participant}/revision', [RosterController::class, 'reviewDocument'])->name('participants.review');

    Route::post('/fixture/{discipline}/generar', [FixtureManagementController::class, 'generate'])->name('matches.generate');
    Route::post('/fixture/{discipline}/encuentros', [FixtureManagementController::class, 'storeMatch'])->name('matches.store');
    Route::patch('/encuentros/{match}', [FixtureManagementController::class, 'updateMatch'])->name('matches.update');
    Route::delete('/encuentros/{match}', [FixtureManagementController::class, 'destroyMatch'])->name('matches.destroy');
    Route::post('/fixture/{discipline}/cronometrado/{team}', [FixtureManagementController::class, 'saveTimedRecord'])->name('timed-records.save');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->as('admin.')->group(function (): void {
    Route::get('/configuracion', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/configuracion', [SettingsController::class, 'updateSettings'])->name('settings.update');
    Route::post('/apariencia', [SettingsController::class, 'updateAppearance'])->name('appearance.update');

    Route::post('/equipos', [TeamAdminController::class, 'store'])->name('teams.store');
    Route::put('/equipos/{team}', [TeamAdminController::class, 'update'])->name('teams.update');
    Route::delete('/equipos/{team}', [TeamAdminController::class, 'destroy'])->name('teams.destroy');
    Route::post('/equipos/{team}/toggle-lock', [TeamAdminController::class, 'toggleLock'])->name('teams.toggle-lock');

    Route::post('/disciplinas', [DisciplineAdminController::class, 'store'])->name('disciplines.store');
    Route::put('/disciplinas/{discipline}', [DisciplineAdminController::class, 'update'])->name('disciplines.update');
    Route::delete('/disciplinas/{discipline}', [DisciplineAdminController::class, 'destroy'])->name('disciplines.destroy');
    Route::post('/disciplinas/{discipline}/toggle-status', [DisciplineAdminController::class, 'toggleStatus'])->name('disciplines.toggle-status');
    Route::post('/disciplinas/{discipline}/toggle-roster-lock', [DisciplineAdminController::class, 'toggleRosterLock'])->name('disciplines.toggle-roster-lock');

    Route::post('/usuarios', [UserAdminController::class, 'store'])->name('users.store');
    Route::put('/usuarios/{user}', [UserAdminController::class, 'update'])->name('users.update');
    Route::delete('/usuarios/{user}', [UserAdminController::class, 'destroy'])->name('users.destroy');
    Route::post('/usuarios/{user}/ingresar', [ImpersonationController::class, 'store'])->name('users.impersonate');

    Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit.index');
});

require __DIR__.'/auth.php';
