<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\AdminPermissionController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PharmacyCatalogController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ClinicServiceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'public.home')->name('home');
Route::get('/robots.txt', function () {
    $robots = implode("\n", [
        'User-agent: *',
        'Allow: /',
        'Disallow: /api/',
        'Disallow: /dashboard',
        'Disallow: /profile',
        'Disallow: /admin/',
        'Disallow: /patients/',
        'Disallow: /doctors/',
        'Disallow: /appointments',
        'Disallow: /consultations/',
        'Disallow: /prescriptions/',
        'Disallow: /pharmacy',
        'Disallow: /billing',
        'Disallow: /reports',
        'Disallow: /settings',
        'Disallow: /activity',
        'Disallow: /notifications',
        'Sitemap: '.route('sitemap'),
        '',
    ]);

    return response($robots, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');
Route::get('/sitemap.xml', fn () => response()->view('seo.sitemap')->header('Content-Type', 'application/xml; charset=UTF-8'))->name('sitemap');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:8,1')->name('login.store');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->middleware('throttle:10,1')->name('invitations.accept');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])->middleware('throttle:5,1')->name('invitations.accept.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'clinic.active', 'verified', 'throttle:120,1'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::middleware('permission:patients.view,patients.manage')->group(function (): void {
        Route::resource('patients', PatientController::class);
    });
    Route::post('/patients/{patient}/documents', [PatientController::class, 'uploadDocument'])->name('patients.documents.store');
    Route::get('/patients/{patient}/documents/{document}', [PatientController::class, 'downloadDocument'])->name('patients.documents.download');
    Route::resource('doctors', DoctorController::class)->except(['destroy', 'show']);
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments/available-slots', [AppointmentController::class, 'availableSlots'])->name('appointments.available-slots');
    Route::get('/appointments/calendar/events', [AppointmentController::class, 'calendarEvents'])->name('appointments.calendar.events');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show');
    Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])->name('appointments.edit');
    Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'status'])->name('appointments.status');
    Route::delete('/appointments/{appointment}', [AppointmentController::class, 'destroy'])->name('appointments.destroy');

    Route::get('/appointments/{appointment}/consultation/create', [ConsultationController::class, 'create'])->name('consultations.create');
    Route::post('/appointments/{appointment}/consultation', [ConsultationController::class, 'store'])->name('consultations.store');
    Route::get('/consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
    Route::get('/consultations/{consultation}/prescriptions/create', [PrescriptionController::class, 'create'])->name('prescriptions.create');
    Route::post('/consultations/{consultation}/prescriptions', [PrescriptionController::class, 'store'])->name('prescriptions.store');
    Route::get('/prescriptions/{prescription}/edit', [PrescriptionController::class, 'edit'])->name('prescriptions.edit');
    Route::put('/prescriptions/{prescription}', [PrescriptionController::class, 'update'])->name('prescriptions.update');
    Route::get('/prescriptions', [PrescriptionController::class, 'index'])->name('prescriptions.index');
    Route::get('/prescriptions/{prescription}', [PrescriptionController::class, 'show'])->name('prescriptions.show');
    Route::get('/prescriptions/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->name('prescriptions.pdf');

    Route::get('/pharmacy', [PharmacyController::class, 'index'])->name('pharmacy.index');
    Route::post('/pharmacy/categories', [PharmacyCatalogController::class, 'category'])->name('pharmacy.categories.store');
    Route::put('/pharmacy/categories/{category}', [PharmacyCatalogController::class, 'updateCategory'])->name('pharmacy.categories.update');
    Route::delete('/pharmacy/categories/{category}', [PharmacyCatalogController::class, 'destroyCategory'])->name('pharmacy.categories.destroy');
    Route::post('/pharmacy/suppliers', [PharmacyCatalogController::class, 'supplier'])->name('pharmacy.suppliers.store');
    Route::put('/pharmacy/suppliers/{supplier}', [PharmacyCatalogController::class, 'updateSupplier'])->name('pharmacy.suppliers.update');
    Route::delete('/pharmacy/suppliers/{supplier}', [PharmacyCatalogController::class, 'destroySupplier'])->name('pharmacy.suppliers.destroy');
    Route::get('/pharmacy/create', [PharmacyController::class, 'create'])->name('pharmacy.create');
    Route::post('/pharmacy', [PharmacyController::class, 'store'])->name('pharmacy.store');
    Route::get('/pharmacy/receive', [PharmacyController::class, 'receiveForm'])->name('pharmacy.receive.create');
    Route::post('/pharmacy/receive', [PharmacyController::class, 'receive'])->name('pharmacy.receive');
    Route::get('/pharmacy/adjust', [PharmacyController::class, 'adjustmentForm'])->name('pharmacy.adjust.create');
    Route::post('/pharmacy/adjust', [PharmacyController::class, 'adjustment'])->name('pharmacy.adjust');
    Route::get('/pharmacy/{medicine}/edit', [PharmacyController::class, 'edit'])->name('pharmacy.edit');
    Route::put('/pharmacy/{medicine}', [PharmacyController::class, 'update'])->name('pharmacy.update');
    Route::get('/pharmacy/{medicine}/batches', [PharmacyController::class, 'batches'])->name('pharmacy.batches');
    Route::post('/pharmacy/prescriptions/{prescription}/dispense', [PharmacyController::class, 'dispense'])->name('pharmacy.dispense');

    Route::get('/billing', [InvoiceController::class, 'index'])->name('billing.index');
    Route::get('/billing/create', [InvoiceController::class, 'create'])->name('billing.create');
    Route::post('/billing', [InvoiceController::class, 'store'])->name('billing.store');
    Route::get('/billing/{invoice}', [InvoiceController::class, 'show'])->name('billing.show');
    Route::post('/billing/{invoice}/payments', [InvoiceController::class, 'payment'])->name('billing.payment');
    Route::post('/billing/{invoice}/payments/{payment}/refund', [InvoiceController::class, 'refund'])->name('billing.refund');
    Route::get('/billing/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('billing.pdf');
    Route::get('/billing/receipts/{payment}', [InvoiceController::class, 'receipt'])->name('billing.receipt');

    Route::middleware('permission:reports.view')->group(function (): void {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/reports/appointments.csv', [ReportController::class, 'csv'])->name('reports.csv');
        Route::get('/reports/payments.csv', [ReportController::class, 'paymentsCsv'])->name('reports.payments.csv');
    });
    Route::middleware('permission:settings.manage')->group(function (): void {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
    Route::get('/settings/services', [ClinicServiceController::class, 'index'])->name('settings.services.index');
    Route::post('/settings/services', [ClinicServiceController::class, 'store'])->name('settings.services.store');
    Route::put('/settings/services/{clinicService}', [ClinicServiceController::class, 'update'])->name('settings.services.update');
    Route::resource('staff', StaffController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::middleware('role:super_admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/resend-invitation', [AdminUserController::class, 'resendInvitation'])->name('users.invitation.resend');
        Route::post('/users/{user}/password-reset', [AdminUserController::class, 'sendPasswordReset'])->name('users.password-reset');
        Route::get('/permissions', [AdminPermissionController::class, 'index'])->name('permissions.index');
        Route::put('/permissions/{role}', [AdminPermissionController::class, 'update'])->name('permissions.update');
    });
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
});
