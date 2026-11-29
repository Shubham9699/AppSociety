<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\SocietyMemberController;
use App\Http\Controllers\SocietyRegistrationController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Role shorthand
|--------------------------------------------------------------------------
| managers  = admin, secretary, chairman (full administration in their society)
| team      = managers + staff
| Every permission below is enforced here on the backend; hiding a button
| in a view is never the security boundary.
*/
$managers = 'role:admin,secretary,chairman';
$team = 'role:admin,secretary,chairman,staff';
$teamOrSuper = 'role:super_admin,admin,secretary,chairman,staff';
$managersOrSuper = 'role:super_admin,admin,secretary,chairman';
$managersOrResident = 'role:admin,secretary,chairman,resident';

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    // Public resident signup is intentionally disabled.
    Route::match(['get', 'post'], '/register', [AuthController::class, 'registerDisabled'])->name('register');

    Route::get('/register-society', [SocietyRegistrationController::class, 'create'])->name('society.register');
    Route::post('/register-society', [SocietyRegistrationController::class, 'store'])
        ->middleware('throttle:10,1')->name('society.register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'no-cache'])->group(function () use ($managers, $teamOrSuper, $managersOrSuper, $managersOrResident) {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* ---------- Platform (Super Admin) ---------- */
    Route::middleware('role:super_admin')->prefix('super-admin')->name('super.')->group(function () {
        Route::patch('/societies/{society}/status', [SuperAdminController::class, 'updateStatus'])->name('societies.status');
        Route::post('/societies/{society}/workspace', [SuperAdminController::class, 'openWorkspace'])->name('workspace.open');
        Route::delete('/workspace', [SuperAdminController::class, 'leaveWorkspace'])->name('workspace.leave');
    });

    Route::get('/activity', [ActivityController::class, 'index'])->middleware($managersOrSuper)->name('activity.index');

    /* ---------- Society workspace ---------- */
    Route::middleware('society')->group(function () use ($managers, $teamOrSuper, $managersOrSuper, $managersOrResident) {
        // Directory and people
        Route::get('/directory', [DirectoryController::class, 'index'])->middleware($teamOrSuper)->name('directory.index');
        Route::post('/society-members', [SocietyMemberController::class, 'store'])->middleware($managersOrSuper)->name('members.store');
        Route::post('/residents', [ResidentController::class, 'store'])->middleware($managers)->name('residents.store');
        Route::post('/residents/import', [ResidentController::class, 'import'])->middleware($managers)->name('residents.import');
        Route::get('/residents/template/{type}', [ResidentController::class, 'template'])
            ->whereIn('type', ['blank', 'sample'])->middleware($managers)->name('residents.template');

        // Notices
        Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
        Route::post('/notices', [NoticeController::class, 'store'])->middleware($teamOrSuper)->name('notices.store');
        Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->middleware($managersOrSuper)->name('notices.destroy');

        // Complaints
        Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::post('/complaints', [ComplaintController::class, 'store'])->middleware('role:resident')->name('complaints.store');
        Route::patch('/complaints/{complaint}', [ComplaintController::class, 'update'])->middleware($teamOrSuper)->name('complaints.update');

        // Billing and payment review
        Route::get('/billing', [BillController::class, 'index'])->middleware($managersOrResident)->name('billing.index');
        Route::post('/bills/generate', [BillController::class, 'generate'])->middleware($managers)->name('bills.generate');
        Route::post('/bills/generate-flat', [BillController::class, 'generateForFlat'])->middleware($managers)->name('bills.generate-flat');
        Route::post('/bills/import', [BillController::class, 'import'])->middleware($managers)->name('bills.import');
        Route::get('/bills/template/{type}', [BillController::class, 'template'])
            ->whereIn('type', ['blank', 'sample'])->middleware($managers)->name('bills.template');
        Route::get('/bills/{bill}/pdf', [BillController::class, 'pdf'])->middleware($managersOrResident)->name('bills.pdf');
        Route::get('/bills/{bill}/proof', [BillController::class, 'proof'])->middleware($managersOrResident)->name('bills.proof');
        Route::post('/bills/{bill}/payment', [BillController::class, 'submitPayment'])->middleware('role:resident')->name('bills.payment');
        Route::patch('/bills/{bill}/review', [BillController::class, 'review'])->middleware($managers)->name('bills.review');

        // Tenant contact records (no tenant logins; Super Admin has no access)
        Route::get('/tenants', [TenantController::class, 'index'])->middleware($managersOrResident)->name('tenants.index');
        Route::post('/tenants', [TenantController::class, 'store'])->middleware('role:resident')->name('tenants.store');
        Route::delete('/tenants/{tenant}', [TenantController::class, 'destroy'])->middleware('role:resident')->name('tenants.destroy');
        Route::get('/tenants/{tenant}/agreement', [TenantController::class, 'agreement'])->middleware($managersOrResident)->name('tenants.agreement');
    });
});
