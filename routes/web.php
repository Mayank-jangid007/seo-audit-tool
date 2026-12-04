<?php

use App\Http\Controllers\AuditController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuditController::class, 'form'])->name('audit.form');
Route::post('/audit', [AuditController::class, 'run'])->name('audit.run');
