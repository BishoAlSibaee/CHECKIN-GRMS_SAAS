<?php

use App\Http\Controllers\MaintenanceController;
use Illuminate\Support\Facades\Route;

/*
| The maintenance requests of a hotel (docs/maintenance.md): the reception makes them and cancels them, the department Installer follows them through.
| The platform installers see the requests of all their hotels on /api/installer/maintenance (routes/installer.php).
*/

Route::post('/create', [MaintenanceController::class, 'create'])->middleware('token:staff,Admin,Reception,Installer');
Route::get('/list', [MaintenanceController::class, 'index'])->middleware('token:staff,Admin,Reception,Installer');
Route::get('/show/{id}', [MaintenanceController::class, 'show'])->middleware('token:staff,Admin,Reception,Installer');
Route::post('/cancel', [MaintenanceController::class, 'cancel'])->middleware('token:staff,Admin,Reception');
Route::post('/update', [MaintenanceController::class, 'update'])->middleware('token:staff,Admin,Installer');
Route::post('/photo', [MaintenanceController::class, 'addPhoto'])->middleware('token:staff,Admin,Reception,Installer');
Route::get('/photo/{id}', [MaintenanceController::class, 'photo'])->middleware('token:staff,Admin,Reception,Installer');
