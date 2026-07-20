<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentSeriesController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// -----------------------------------------------------------------------
// Public self-booking — no auth, no permissions. Anyone with a company's
// booking link (its slug) can book themselves in. Write actions are rate
// limited since this is the only unauthenticated write surface in the app.
// -----------------------------------------------------------------------
Route::prefix('book/{company:slug}')->name('public-booking.')->group(function () {
    Route::get('/', [PublicBookingController::class, 'show'])->name('show');
    Route::post('/', [PublicBookingController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('store');
    Route::get('/confirmation/{token}', [PublicBookingController::class, 'confirmation'])->name('confirmation');
    Route::post('/cancel/{token}', [PublicBookingController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('cancel');
});

// -----------------------------------------------------------------------
// Guest / authentication routes
// -----------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // ---------------------------------------------------------------
    // Companies — platform level. Only Super Admin holds companies.*.
    // ---------------------------------------------------------------
    Route::middleware('permission:companies.view')->group(function () {
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    });
    Route::middleware('permission:companies.create')->group(function () {
        Route::get('companies-create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
    });
    Route::middleware('permission:companies.update')->group(function () {
        Route::get('companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
    });
    Route::delete('companies/{company}', [CompanyController::class, 'destroy'])
        ->middleware('permission:companies.delete')
        ->name('companies.destroy');

    // ---------------------------------------------------------------
    // Branches — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:branches.view')->group(function () {
        Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
    });
    Route::middleware('permission:branches.create')->group(function () {
        Route::get('branches-create', [BranchController::class, 'create'])->name('branches.create');
        Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
    });
    Route::middleware('permission:branches.update')->group(function () {
        Route::get('branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
        Route::put('branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
    });
    Route::delete('branches/{branch}', [BranchController::class, 'destroy'])
        ->middleware('permission:branches.delete')
        ->name('branches.destroy');

    // ---------------------------------------------------------------
    // Users — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::get('users-create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users.update')->group(function () {
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    });
    Route::delete('users/{user}', [UserController::class, 'destroy'])
        ->middleware('permission:users.delete')
        ->name('users.destroy');

    // ---------------------------------------------------------------
    // Roles — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
    });
    Route::middleware('permission:roles.create')->group(function () {
        Route::get('roles-create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
    });
    Route::middleware('permission:roles.update')->group(function () {
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles.delete')
        ->name('roles.destroy');

    // ---------------------------------------------------------------
    // Permissions
    // ---------------------------------------------------------------
    Route::get('permissions', [PermissionController::class, 'index'])
        ->middleware('permission:permissions.view')
        ->name('permissions.index');
    Route::post('permissions/assign', [PermissionController::class, 'assign'])
        ->middleware('permission:permissions.assign')
        ->name('permissions.assign');

    // ---------------------------------------------------------------
    // Service Categories — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:service_categories.view')->group(function () {
        Route::get('service-categories', [ServiceCategoryController::class, 'index'])->name('service-categories.index');
    });
    Route::middleware('permission:service_categories.create')->group(function () {
        Route::get('service-categories-create', [ServiceCategoryController::class, 'create'])->name('service-categories.create');
        Route::post('service-categories', [ServiceCategoryController::class, 'store'])->name('service-categories.store');
    });
    Route::middleware('permission:service_categories.update')->group(function () {
        Route::get('service-categories/{serviceCategory}/edit', [ServiceCategoryController::class, 'edit'])->name('service-categories.edit');
        Route::put('service-categories/{serviceCategory}', [ServiceCategoryController::class, 'update'])->name('service-categories.update');
    });
    Route::delete('service-categories/{serviceCategory}', [ServiceCategoryController::class, 'destroy'])
        ->middleware('permission:service_categories.delete')
        ->name('service-categories.destroy');

    // ---------------------------------------------------------------
    // Services — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:services.view')->group(function () {
        Route::get('services', [ServiceController::class, 'index'])->name('services.index');
    });
    Route::middleware('permission:services.create')->group(function () {
        Route::get('services-create', [ServiceController::class, 'create'])->name('services.create');
        Route::post('services', [ServiceController::class, 'store'])->name('services.store');
    });
    Route::middleware('permission:services.update')->group(function () {
        Route::get('services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('services/{service}', [ServiceController::class, 'update'])->name('services.update');
    });
    Route::delete('services/{service}', [ServiceController::class, 'destroy'])
        ->middleware('permission:services.delete')
        ->name('services.destroy');

    // ---------------------------------------------------------------
    // POS / Sales — company + branch scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:pos.access')->group(function () {
        Route::get('pos', [SaleController::class, 'create'])->name('pos.create');
    });
    Route::middleware('permission:sales.create')->group(function () {
        Route::post('sales', [SaleController::class, 'store'])->name('sales.store');
    });
    Route::middleware('permission:sales.view')->group(function () {
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });
    Route::post('sales/{sale}/refund', [SaleController::class, 'refund'])
        ->middleware('permission:sales.refund')
        ->name('sales.refund');

    // ---------------------------------------------------------------
    // Staff — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:staff.view')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
    });
    Route::middleware('permission:staff.update')->group(function () {
        Route::get('staff/{staffMember}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::put('staff/{staffMember}', [StaffController::class, 'update'])->name('staff.update');
    });

    // ---------------------------------------------------------------
    // Schedules — self-service always allowed; managing someone else's
    // schedule requires schedules.manage (enforced inside the controller).
    // ---------------------------------------------------------------
    Route::middleware('permission:schedules.view')->group(function () {
        Route::get('staff/{staffMember}/schedule', [ScheduleController::class, 'edit'])->name('schedules.edit');
        Route::put('staff/{staffMember}/schedule', [ScheduleController::class, 'updateWorkingHours'])->name('schedules.update-hours');
        Route::post('staff/{staffMember}/time-off', [ScheduleController::class, 'storeTimeOff'])->name('schedules.time-off.store');
        Route::delete('staff/{staffMember}/time-off/{timeOff}', [ScheduleController::class, 'destroyTimeOff'])->name('schedules.time-off.destroy');
    });

    // ---------------------------------------------------------------
    // Appointments — company scoped; self-view always allowed, further
    // detail enforced per-action inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:appointments.view')->group(function () {
        Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    });
    Route::middleware('permission:appointments.create')->group(function () {
        Route::get('appointments-create', [AppointmentController::class, 'create'])->name('appointments.create');
        Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    });
    Route::put('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
        ->middleware('permission:appointments.update')
        ->name('appointments.update-status');
    Route::post('appointments/{appointment}/checkout', [AppointmentController::class, 'checkout'])
        ->middleware('permission:appointments.checkout')
        ->name('appointments.checkout');

    // ---------------------------------------------------------------
    // Recurring appointment series — reuses the appointments.* permissions
    // rather than introducing new ones: creating a series is still
    // "creating appointments", pausing/cancelling is still "updating" one.
    // ---------------------------------------------------------------
    Route::middleware('permission:appointments.view')->group(function () {
        Route::get('appointment-series', [AppointmentSeriesController::class, 'index'])->name('appointment-series.index');
        Route::get('appointment-series/{appointmentSeries}', [AppointmentSeriesController::class, 'show'])->name('appointment-series.show');
    });
    Route::middleware('permission:appointments.create')->group(function () {
        Route::get('appointment-series-create', [AppointmentSeriesController::class, 'create'])->name('appointment-series.create');
        Route::post('appointment-series', [AppointmentSeriesController::class, 'store'])->name('appointment-series.store');
    });
    Route::put('appointment-series/{appointmentSeries}/status', [AppointmentSeriesController::class, 'updateStatus'])
        ->middleware('permission:appointments.update')
        ->name('appointment-series.update-status');

    // ---------------------------------------------------------------
    // Customers — company scoped inside the controller.
    // ---------------------------------------------------------------
    Route::middleware('permission:customers.view')->group(function () {
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    });
    Route::middleware('permission:customers.create')->group(function () {
        Route::get('customers-create', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    });
    Route::middleware('permission:customers.update')->group(function () {
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    });
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])
        ->middleware('permission:customers.delete')
        ->name('customers.destroy');
});
