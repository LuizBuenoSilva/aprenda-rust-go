<?php

use App\Http\Controllers\CursoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CursoController::class, 'home'])->name('home');

Route::post('/api/executar', [CursoController::class, 'executar'])->name('executar');
Route::post('/api/verificar', [CursoController::class, 'verificar'])->name('verificar');
Route::post('/progresso/resetar', [CursoController::class, 'resetar'])->name('resetar');

Route::get('/{lang}', [CursoController::class, 'trilha'])->whereIn('lang', ['go', 'rust'])->name('trilha');
Route::get('/{lang}/playground', [CursoController::class, 'playground'])->whereIn('lang', ['go', 'rust'])->name('playground');
Route::get('/{lang}/{slug}', [CursoController::class, 'licao'])->whereIn('lang', ['go', 'rust'])->name('licao');
Route::post('/{lang}/{slug}/lida', [CursoController::class, 'marcarLida'])->whereIn('lang', ['go', 'rust'])->name('lida');
