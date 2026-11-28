<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee\AttendanceController as EmployeeAttendanceController;
use App\Http\Controllers\Employee\AttendanceHistoryController as EmployeeAttendanceHistoryController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route(Auth::user()->dashboardRouteName())
        : redirect()->route('login');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('reports/monthly', [AdminReportController::class, 'monthly'])->name('reports.monthly');
        Route::get('reports/monthly/export', [AdminReportController::class, 'export'])->name('reports.monthly.export');

        Route::resource('attendances', AdminAttendanceController::class)->except('show');

        Route::patch('employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])
            ->name('employees.reset-password');

        Route::resource('employees', EmployeeController::class)->except('show');
    });

Route::middleware(['auth', 'role:karyawan'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {
        Route::get('/dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');

        Route::get('/attendance/history', [EmployeeAttendanceHistoryController::class, 'index'])
            ->name('attendance.history');

        Route::post('/attendance/check-in', [EmployeeAttendanceController::class, 'checkIn'])
            ->name('attendance.checkin');
        Route::post('/attendance/check-out', [EmployeeAttendanceController::class, 'checkOut'])
            ->name('attendance.checkout');
    });

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
