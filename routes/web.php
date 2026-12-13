<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModulesController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/modules', ModulesController::class)->name('modules');
Route::get('/purchase', [PageController::class, 'purchase'])->name('purchase');
Route::get('/tools', [PageController::class, 'tools'])->name('tools');
Route::get('/training', [PageController::class, 'training'])->name('training');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
