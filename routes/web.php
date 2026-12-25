<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PersonController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/brand/logo', [BrandController::class, 'logo'])->name('brand.logo');
Route::get('/brand/favicon', [BrandController::class, 'favicon'])->name('brand.favicon');
Route::post('/locale', [AuthController::class, 'locale'])->name('locale');
Route::post('/theme', [AuthController::class, 'theme'])->name('theme');
Route::get('/privacy', [ProfileController::class, 'privacy'])->name('privacy');

// First run: no company pack installed yet.
Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'install'])->name('setup.install');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/auth/microsoft', [AuthController::class, 'redirectToMicrosoft'])->name('auth.microsoft');
    Route::get('/auth/microsoft/callback', [AuthController::class, 'microsoftCallback']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [HomeController::class, 'home'])->name('home');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/me/data', [ProfileController::class, 'data'])->name('me.data');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');

    Route::get('/requests', [RequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/new', [RequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [RequestController::class, 'store'])->name('requests.store');
    Route::get('/requests/{access}', [RequestController::class, 'show'])->name('requests.show');
    Route::post('/requests/{access}/cancel', [RequestController::class, 'cancel'])->name('requests.cancel');

    Route::middleware('role:admin')->group(function () {
        Route::post('/requests/{access}/ask-it', [RequestController::class, 'askIt'])->name('requests.ask');
        Route::post('/requests/{access}/decide', [RequestController::class, 'decide'])->name('requests.decide');
    });
    Route::middleware('role:admin,it')->group(function () {
        Route::post('/requests/{access}/opinion', [RequestController::class, 'opinion'])->name('requests.opinion');
        Route::post('/requests/{access}/done', [RequestController::class, 'complete'])->name('requests.done');
    });

    // The register. What each person sees is checked in the controller.
    Route::get('/register', [PersonController::class, 'index'])->name('register.index');
    Route::middleware('role:admin,it,auditor')->group(function () {
        Route::get('/register/export.xlsx', [PersonController::class, 'export'])->name('register.export');
        Route::get('/register/checks', [PersonController::class, 'checks'])->name('register.checks');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/register/new', [PersonController::class, 'create'])->name('register.create');
        Route::post('/register', [PersonController::class, 'store'])->name('register.store');
        Route::get('/register/{person}/edit', [PersonController::class, 'edit'])->name('register.edit');
        Route::put('/register/{person}', [PersonController::class, 'update'])->name('register.update');
        Route::post('/register/{person}/merge', [PersonController::class, 'merge'])->name('register.merge');
        Route::post('/register/{person}/leave', [PersonController::class, 'leave'])->name('register.leave');
        Route::post('/register/{person}/return', [PersonController::class, 'restore'])->name('register.restore');
    });
    Route::get('/register/{person}', [PersonController::class, 'show'])->name('register.show');
    Route::get('/register/{person}/print.pdf', [PersonController::class, 'pdf'])->name('register.pdf');

    Route::middleware('role:admin,auditor')->group(function () {
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{review}/{person}', [ReviewController::class, 'show'])->name('reviews.show');
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('/reviews', [ReviewController::class, 'start'])->name('reviews.start');
        Route::post('/reviews/{review}/{person}', [ReviewController::class, 'decide'])->name('reviews.decide');
    });

    // Admins and auditors read; only admins change.
    Route::prefix('admin')->name('admin.')->middleware('role:admin,auditor')->group(function () {
        Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'admin.users.index' : 'admin.audit'))->name('index');
        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit');

        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
            Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');

            Route::get('/departments', [Admin\DepartmentController::class, 'index'])->name('departments.index');
            Route::post('/departments', [Admin\DepartmentController::class, 'store'])->name('departments.store');
            Route::put('/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('departments.update');
            Route::delete('/departments/{department}', [Admin\DepartmentController::class, 'destroy'])->name('departments.destroy');

            Route::get('/lists', [Admin\CatalogController::class, 'index'])->name('lists.index');
            Route::post('/lists', [Admin\CatalogController::class, 'storeList'])->name('lists.create');
            Route::post('/lists/entries', [Admin\CatalogController::class, 'store'])->name('lists.store');
            Route::put('/lists/entries/{item}', [Admin\CatalogController::class, 'update'])->name('lists.update');

            Route::get('/doors', [Admin\DoorController::class, 'index'])->name('doors.index');
            Route::post('/doors/sites', [Admin\DoorController::class, 'storeSite'])->name('doors.sites.store');
            Route::put('/doors/sites/{site}', [Admin\DoorController::class, 'updateSite'])->name('doors.sites.update');
            Route::post('/doors/doors', [Admin\DoorController::class, 'storeDoor'])->name('doors.doors.store');
            Route::put('/doors/doors/{door}', [Admin\DoorController::class, 'updateDoor'])->name('doors.doors.update');
            Route::post('/doors/groups', [Admin\DoorController::class, 'storeGroup'])->name('doors.groups.store');
            Route::put('/doors/groups/{group}', [Admin\DoorController::class, 'updateGroup'])->name('doors.groups.update');

            Route::get('/import', [Admin\ImportController::class, 'show'])->name('import');
            Route::post('/import', [Admin\ImportController::class, 'upload'])->name('import.upload');
            Route::post('/import/apply', [Admin\ImportController::class, 'apply'])->name('import.apply');

            Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings');
            Route::post('/settings/logo', [Admin\SettingsController::class, 'logo'])->name('settings.logo');
            Route::delete('/settings/logo', [Admin\SettingsController::class, 'logoRemove'])->name('settings.logo.remove');
            Route::post('/settings/favicon', [Admin\SettingsController::class, 'favicon'])->name('settings.favicon');
            Route::delete('/settings/favicon', [Admin\SettingsController::class, 'faviconRemove'])->name('settings.favicon.remove');
            Route::post('/settings/mail', [Admin\SettingsController::class, 'mailToggle'])->name('settings.mail');
            Route::post('/settings/mail/test', [Admin\SettingsController::class, 'mailTest'])->name('settings.mail.test');
            Route::post('/settings/pack', [Admin\SettingsController::class, 'packUpload'])->name('settings.pack');
            Route::put('/settings/hub', [Admin\HubController::class, 'save'])->middleware('throttle:20,1')->name('settings.hub');

            Route::get('/entra', [Admin\EntraController::class, 'pending'])->name('entra.pending');
            Route::post('/entra/approve', [Admin\EntraController::class, 'approve'])->name('entra.approve');
            Route::post('/entra/ignore', [Admin\EntraController::class, 'ignore'])->name('entra.ignore');
            Route::post('/entra/{candidate}/restore', [Admin\EntraController::class, 'restore'])->name('entra.restore');
            Route::post('/entra/settings', [Admin\EntraController::class, 'settings'])->name('entra.settings');
            Route::post('/entra/run', [Admin\EntraController::class, 'run'])->name('entra.run');
        });
    });
});
