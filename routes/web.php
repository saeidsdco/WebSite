<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\TutorialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModulesController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/modules', ModulesController::class)->name('modules');
Route::get('/purchase', [PageController::class, 'purchase'])->name('purchase');
Route::get('/tools', [PageController::class, 'tools'])->name('tools');
Route::get('/training', [PageController::class, 'training'])->name('training');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.store');
    Route::post('/login/otp', [AuthController::class, 'requestLoginOtp'])->middleware('throttle:10,1')->name('login.otp');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');
    Route::get('/verify', [AuthController::class, 'showOtp'])->name('otp.show');
    Route::post('/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:20,1')->name('otp.verify');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'requestReset'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
    Route::post('/verify/resend', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1')->name('otp.resend');
});

Route::get('/panel', PanelController::class)->middleware('auth')->name('panel');
Route::middleware('auth')->prefix('panel')->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->name('panel.settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('panel.settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:6,1')->name('panel.settings.password');
});
// بخش مدیریت (فقط Gate admin)
Route::middleware(['auth', 'can:admin'])->prefix('panel/admin')->name('admin.')->group(function () {
    Route::post('/editor/images', \App\Http\Controllers\Admin\EditorImageController::class)->name('editor.images');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');

    Route::get('/tools', [ToolController::class, 'index'])->name('tools.index');
    Route::post('/tools', [ToolController::class, 'store'])->name('tools.store');
    Route::put('/tools/{tool}', [ToolController::class, 'update'])->name('tools.update');
    Route::patch('/tools/{tool}/toggle', [ToolController::class, 'toggle'])->name('tools.toggle');
    Route::delete('/tools/{tool}', [ToolController::class, 'destroy'])->name('tools.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'status'])->name('tickets.status');

    Route::get('/tutorials', [TutorialController::class, 'index'])->name('tutorials.index');
    Route::post('/tutorials', [TutorialController::class, 'store'])->name('tutorials.store');
    Route::put('/tutorials/{tutorial}', [TutorialController::class, 'update'])->name('tutorials.update');
    Route::patch('/tutorials/{tutorial}/toggle', [TutorialController::class, 'toggle'])->name('tutorials.toggle');
    Route::delete('/tutorials/{tutorial}', [TutorialController::class, 'destroy'])->name('tutorials.destroy');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
