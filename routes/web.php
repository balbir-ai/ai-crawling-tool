<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuditController;
Route::get('/',[AuditController::class,'index']);
Route::get('/audit',[AuditController::class,'show'])->name('audit.show');
Route::post('/audit',[AuditController::class,'run'])->middleware('throttle:5,1');
