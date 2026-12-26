<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductSessionController;
use App\Http\Controllers\Admin\PromoController;
use App\Http\Controllers\Admin\ReleaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\TicketTemplateController;
use App\Http\Controllers\Admin\ToolController;
use App\Http\Controllers\Admin\TutorialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserProductController;
use App\Http\Controllers\Admin\OtherSoftwareController;
use App\Http\Controllers\Admin\SmsController;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\CountSiteVisit;
use App\Http\Middleware\EnsureHasActiveProduct;
use App\Http\Controllers\Panel\TicketController as PanelTicketController;
use App\Http\Controllers\Panel\ToolController as PanelToolController;
use App\Http\Controllers\Panel\TutorialController as PanelTutorialController;
use App\Http\Controllers\ModulesController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// صفحه‌های عمومی سایت (بازدیدشان برای «گزارشات و آمار» شمرده می‌شود)
Route::middleware(CountSiteVisit::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/modules', ModulesController::class)->name('modules');
    Route::get('/purchase', [PageController::class, 'purchase'])->name('purchase');
    Route::get('/tools', [PageController::class, 'tools'])->name('tools');
    Route::get('/training', [PageController::class, 'training'])->name('training');
    Route::get('/faq', [PageController::class, 'faq'])->name('faq');
    Route::get('/contact', [PageController::class, 'contact'])->name('contact');
});
Route::get('/other-software/{otherSoftware}/download', [OtherSoftwareController::class, 'download'])->name('other-software.download');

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
    Route::post('/demo', [PanelController::class, 'activateDemo'])->name('panel.demo');
    Route::get('/license', fn () => view('panel.license'))->name('panel.license');
    Route::get('/products/{userProduct}/installer', [PanelController::class, 'downloadInstaller'])->name('panel.installer');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('panel.settings');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('panel.settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->middleware('throttle:6,1')->name('panel.settings.password');

    // دانلود امن پیوست پیام تیکت (برای صاحب تیکت و مدیر)
    Route::get('/ticket-messages/{message}/attachment', [PanelTicketController::class, 'attachment'])->name('panel.tickets.attachment');

    // بخش‌های مخصوص مشتری (فقط مدیر یا کاربر دارای حداقل یک محصول فعال)
    Route::middleware(EnsureHasActiveProduct::class)->name('panel.')->group(function () {
        Route::get('/tickets', [PanelTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/create', [PanelTicketController::class, 'create'])->name('tickets.create');
        Route::get('/tickets/{ticket}', [PanelTicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
        Route::post('/tickets', [PanelTicketController::class, 'store'])->name('tickets.store');
        Route::post('/tickets/{ticket}/reply', [PanelTicketController::class, 'reply'])->name('tickets.reply');
        Route::patch('/tickets/{ticket}/close', [PanelTicketController::class, 'close'])->name('tickets.close');

        Route::get('/tools', PanelToolController::class)->name('tools.index');
        Route::get('/tutorials', PanelTutorialController::class)->name('tutorials.index');
    });
});
// بخش مدیریت (مدیر و پشتیبان؛ مسیرهای حساس با Gate admin.full محدود می‌شوند)
Route::middleware(['auth', 'can:admin'])->prefix('panel/admin')->name('admin.')->group(function () {
    Route::post('/editor/images', \App\Http\Controllers\Admin\EditorImageController::class)->name('editor.images');

    Route::get('/other-software', [OtherSoftwareController::class, 'index'])->name('other-software.index')->middleware('can:admin.full');
    Route::post('/other-software', [OtherSoftwareController::class, 'store'])->name('other-software.store')->middleware('can:admin.full');
    Route::put('/other-software/{otherSoftware}', [OtherSoftwareController::class, 'update'])->name('other-software.update')->middleware('can:admin.full');
    Route::delete('/other-software/{otherSoftware}', [OtherSoftwareController::class, 'destroy'])->name('other-software.destroy')->middleware('can:admin.full');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index')->middleware('can:admin.full');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store')->middleware('can:admin.full');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update')->middleware('can:admin.full');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy')->middleware('can:admin.full');

    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
    Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
    Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');

    Route::get('/tools', [ToolController::class, 'index'])->name('tools.index');
    Route::post('/tools', [ToolController::class, 'store'])->name('tools.store');
    Route::put('/tools/{tool}', [ToolController::class, 'update'])->name('tools.update');
    Route::patch('/tools/{tool}/toggle', [ToolController::class, 'toggle'])->name('tools.toggle');
    Route::delete('/tools/{tool}', [ToolController::class, 'destroy'])->name('tools.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index')->middleware('can:admin.full');
    Route::post('/users', [UserController::class, 'store'])->name('users.store')->middleware('can:admin.full');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update')->middleware('can:admin.full');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('can:admin.full');

    // محصولات هر کاربر و نشست‌های هر محصول (نام‌ها زیر users.* تا آیتم «کاربران» سایدبار فعال بماند)
    Route::get('/users/{user}/products', [UserProductController::class, 'index'])->name('users.products')->middleware('can:admin.full');
    Route::post('/users/{user}/products', [UserProductController::class, 'store'])->name('users.products.store')->middleware('can:admin.full');
    Route::put('/user-products/{userProduct}', [UserProductController::class, 'update'])->name('users.products.update')->middleware('can:admin.full');
    Route::delete('/user-products/{userProduct}', [UserProductController::class, 'destroy'])->name('users.products.destroy')->middleware('can:admin.full');
    Route::get('/user-products/{userProduct}/sessions', [ProductSessionController::class, 'index'])->name('users.sessions')->middleware('can:admin.full');
    Route::patch('/product-sessions/{productSession}/toggle', [ProductSessionController::class, 'toggle'])->name('users.sessions.toggle')->middleware('can:admin.full');
    Route::delete('/product-sessions/{productSession}', [ProductSessionController::class, 'destroy'])->name('users.sessions.destroy')->middleware('can:admin.full');

    Route::get('/sms', [SmsController::class, 'index'])->middleware('can:admin.full')->name('sms.index');
    Route::post('/sms', [SmsController::class, 'send'])->middleware('can:admin.full')->name('sms.send');

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/templates', [TicketTemplateController::class, 'index'])->name('tickets.templates.index');
    Route::post('/tickets/templates', [TicketTemplateController::class, 'store'])->name('tickets.templates.store');
    Route::put('/tickets/templates/{ticketTemplate}', [TicketTemplateController::class, 'update'])->whereNumber('ticketTemplate')->name('tickets.templates.update');
    Route::delete('/tickets/templates/{ticketTemplate}', [TicketTemplateController::class, 'destroy'])->whereNumber('ticketTemplate')->name('tickets.templates.destroy');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'status'])->name('tickets.status');

    Route::get('/tutorials', [TutorialController::class, 'index'])->name('tutorials.index');
    Route::post('/tutorials', [TutorialController::class, 'store'])->name('tutorials.store');
    Route::put('/tutorials/{tutorial}', [TutorialController::class, 'update'])->name('tutorials.update');
    Route::patch('/tutorials/{tutorial}/toggle', [TutorialController::class, 'toggle'])->name('tutorials.toggle');
    Route::delete('/tutorials/{tutorial}', [TutorialController::class, 'destroy'])->name('tutorials.destroy');

    Route::get('/promo', [PromoController::class, 'index'])->name('promo.index')->middleware('can:admin.full');
    Route::put('/promo', [PromoController::class, 'update'])->name('promo.update')->middleware('can:admin.full');
    Route::delete('/promo', [PromoController::class, 'reset'])->name('promo.reset')->middleware('can:admin.full');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::put('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');

    Route::get('/reports', ReportController::class)->name('reports.index')->middleware('can:admin.full');

    Route::get('/releases', [ReleaseController::class, 'index'])->name('releases.index')->middleware('can:admin.full');
    Route::get('/releases/{product}', [ReleaseController::class, 'files'])->name('releases.files')->middleware('can:admin.full');
    Route::post('/releases/{product}/files', [ReleaseController::class, 'storeFile'])->name('releases.files.store')->middleware('can:admin.full');
    Route::put('/release-files/{file}', [ReleaseController::class, 'updateFile'])->name('releases.files.update')->middleware('can:admin.full');
    Route::delete('/release-files/{file}', [ReleaseController::class, 'destroyFile'])->name('releases.files.destroy')->middleware('can:admin.full');
    Route::get('/release-files/{file}/download', [ReleaseController::class, 'downloadFile'])->name('releases.files.download')->middleware('can:admin.full');
    Route::get('/release-files/{file}/updates', [ReleaseController::class, 'updates'])->name('releases.updates')->middleware('can:admin.full');
    Route::post('/release-files/{file}/updates', [ReleaseController::class, 'storeUpdate'])->name('releases.updates.store')->middleware('can:admin.full');
    Route::put('/release-updates/{update}', [ReleaseController::class, 'updateUpdate'])->name('releases.updates.update')->middleware('can:admin.full');
    Route::delete('/release-updates/{update}', [ReleaseController::class, 'destroyUpdate'])->name('releases.updates.destroy')->middleware('can:admin.full');
    Route::get('/release-updates/{update}/download', [ReleaseController::class, 'downloadUpdate'])->name('releases.updates.download')->middleware('can:admin.full');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
