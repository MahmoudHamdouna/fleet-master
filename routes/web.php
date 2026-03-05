<?php

use App\Http\Controllers\Central\TenantRegistrationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Tenant\Auth\LoginController;
use App\Http\Controllers\Tenant\ClientController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\DriverController;
use App\Http\Controllers\Tenant\ExpenseCategoryController;
use App\Http\Controllers\Tenant\ExpenseController;
use App\Http\Controllers\Tenant\PaymentController as TenantPaymentController;
use App\Http\Controllers\Tenant\ReportsController;
use App\Http\Controllers\Tenant\VehicleController;
use App\Http\Controllers\Tenant\TripController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::domain(parse_url(config('app.url'), PHP_URL_HOST))->group(function () {
    // --- واجهات النظام المركزي (Central) ---
    Route::get('/register', [TenantRegistrationController::class, 'showRegisterForm']);
    Route::post('/central/register', [TenantRegistrationController::class, 'register']);
});


// --- واجهات المستأجرين (Tenants) ---
Route::middleware(['tenant'])->group(function () {

    // روابط الضيوف (قبل تسجيل الدخول)
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware(['auth'])->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // مسارات المركبات
        Route::resource('vehicles', VehicleController::class)->middleware(['auth', 'tenant']);
        Route::post('vehicles/{id}/restore', [VehicleController::class, 'restore'])->name('vehicles.restore');
        Route::delete('vehicles/{id}/force-delete', [VehicleController::class, 'forceDelete'])->name('vehicles.forceDelete');
        Route::patch('/vehicles/{vehicle}/status', [VehicleController::class, 'updateStatus'])->name('vehicles.update-status');

        Route::resource('drivers', DriverController::class);
        Route::post('drivers/{id}/restore', [DriverController::class, 'restore'])->name('drivers.restore');
        Route::delete('drivers/{id}/force-delete', [DriverController::class, 'forceDelete'])->name('drivers.forceDelete');

        Route::post('/trips/{trip}/status', [TripController::class, 'updateStatus'])->name('trips.status');
        Route::post('/trips/{id}/restore', [TripController::class, 'restore'])->name('trips.restore');
        Route::delete('/trips/{id}/force', [TripController::class, 'forceDelete'])->name('trips.forceDelete');
        Route::resource('trips', TripController::class);
        Route::post('/trips/{id}/complete', [TripController::class, 'complete'])->name('trips.complete');

        Route::resource('clients', ClientController::class);
        Route::post('/clients/{id}/restore', [ClientController::class, 'restore'])->name('clients.restore');
        Route::delete('/clients/{id}/force-delete', [ClientController::class, 'forceDelete'])->name('clients.force-delete');
        Route::get('/clients/{client}/statement', [ClientController::class, 'statement'])->name('clients.statement');
        Route::get('/clients/{client}/print-statement', [ClientController::class, 'printStatement'])->name('clients.print_statement');
        Route::get('/clients/{client}/all-data', [ClientController::class, 'getAllData'])->name('clients.show.all_data');
        Route::get('/clients/{client}/download-pdf', [ClientController::class, 'printStatement'])->name('clients.print');

        // مسار تقرير أرصدة العملاء
        Route::get('/reports/customer-balances', [ReportsController::class, 'customerBalances'])
            ->name('reports.customer-balances');
        Route::get('/reports/statement', [ReportsController::class, 'statement'])->name('reports.statement');
        // هذه الصفحة سترندر Vue وليس Blade
        Route::get('/reports/statement/print', [ReportsController::class, 'printStatement'])->name('reports.statement.print');
        // Route::get('/reports/statement/pdf', [ReportsController::class, 'exportStatementPdf'])->name('reports.statement.pdf');

        Route::resource('payments', TenantPaymentController::class);

        Route::resource('expenses', ExpenseController::class);
        Route::resource('expense-categories', ExpenseCategoryController::class);
        // راوت الحذف - يستخدم معرف التصنيف {category}
        Route::delete('expense-categories/{category}', [ExpenseCategoryController::class, 'destroy'])
            ->name('expense-categories.destroy');


        // Route::get('/dashboard', function () {
        //     return Inertia::render('Tenant/Dashboard', [
        //         'company_name' => config('database.connections.tenant.database'), // مؤقتاً للتجربة
        //         'db_name' => config('database.connections.tenant.database')
        //     ]);
        // });
        // Route::get('/dashboard', function () {
        //     return Inertia::render('Dashboard');
        // })->name('dashboard');
    });
});

// require __DIR__.'/auth.php';
