<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModulesController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/modules', ModulesController::class)->name('modules');
