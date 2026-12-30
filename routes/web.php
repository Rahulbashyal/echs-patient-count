<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\CounterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->to(auth()->user()->homeRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');
    Route::post('/panel/entry', [PanelController::class, 'entry'])->name('panel.entry');
    Route::post('/panel/submit', [PanelController::class, 'submit'])->name('panel.submit');
    Route::post('/panel/extend', [PanelController::class, 'extend'])->name('panel.extend');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/counter/on', [CounterController::class, 'turnOn'])->name('counter.on');
    Route::post('/counter/off', [CounterController::class, 'turnOff'])->name('counter.off');

    Route::get('/reports/daily/{date?}', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('/reports/daily/{date}/csv', [ReportController::class, 'dailyCsv'])->name('reports.daily.csv');

    Route::get('/reports/weekly', [ReportController::class, 'weeklyIndex'])->name('reports.weekly.index');
    Route::post('/reports/weekly/generate', [ReportController::class, 'weeklyGenerate'])->name('reports.weekly.generate');
    Route::get('/reports/weekly/{weeklyReport}', [ReportController::class, 'weeklyShow'])->name('reports.weekly.show');
    Route::get('/reports/weekly/{weeklyReport}/csv', [ReportController::class, 'weeklyCsv'])->name('reports.weekly.csv');

    Route::post('/reports/close', [ReportController::class, 'closeDay'])->name('reports.close');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('/calendar/{calendarDay}', [CalendarController::class, 'destroy'])->name('calendar.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/password', [AccountController::class, 'update'])->name('account.password');
});

Route::get('/cron/run', CronController::class)->name('cron.run');
