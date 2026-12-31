<?php

use App\Http\Controllers\AccountApiController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Care\Api as Care;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\LabResultController;
use App\Http\Controllers\LabResultFileController;
use App\Http\Controllers\MedicalRecordApiController;
use App\Http\Controllers\NotificationApiController;
use App\Http\Controllers\PasswordApiController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\SpecialtyController;
use App\Http\Middleware\ApiActiveProfile;
use App\Http\Middleware\ApiLocale;
use Illuminate\Support\Facades\Route;

// Tum API istekleri Accept-Language basligindaki dilde yanit verir.
Route::middleware(ApiLocale::class)->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/password/forgot', [PasswordApiController::class, 'forgot'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'throttle:api-user', ApiActiveProfile::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/password/change', [PasswordApiController::class, 'change']);

        Route::delete('/account', [AccountApiController::class, 'destroy'])->middleware('throttle:5,1');

        Route::post('/patient/profile', [PatientController::class, 'storeProfile']);
        Route::get('/patient/profile', [PatientController::class, 'myProfile']);

        Route::post('/doctor/profile', [DoctorController::class, 'storeProfile']);
        Route::get('/doctors', [DoctorController::class, 'index']);
        Route::get('/doctors/{doctor}/slots', [SlotController::class, 'index']);
        Route::get('/specialties', [SpecialtyController::class, 'index']);

        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::get('/appointments', [AppointmentController::class, 'myAppointments']);
        Route::patch('/appointments/{appointment}', [AppointmentController::class, 'updateStatus']);

        Route::post('/prescriptions', [PrescriptionController::class, 'store']);
        Route::get('/prescriptions', [PrescriptionController::class, 'myPrescriptions']);
        Route::get('/appointments/{appointment}/prescription', [PrescriptionController::class, 'show']);
        Route::get('/prescriptions/{prescription}/pdf', [PdfController::class, 'prescription']);

        Route::post('/lab-results', [LabResultController::class, 'store']);
        Route::get('/lab-results', [LabResultController::class, 'myResults']);
        Route::get('/lab-results/{labResult}/file', [LabResultFileController::class, 'show']);

        Route::get('/invoices', [InvoiceController::class, 'myInvoices']);
        Route::patch('/invoices/{invoice}/pay', [InvoiceController::class, 'markPaid']);
        Route::post('/invoices/{invoice}/payment', [InvoicePaymentController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/invoices/{invoice}/pdf', [PdfController::class, 'invoice']);

        Route::get('/medical-records', [MedicalRecordApiController::class, 'index']);

        Route::post('/appointments/{appointment}/attendance', [Care\AttendanceController::class, 'confirm']);

        Route::get('/tracking', [Care\TrackingController::class, 'index']);
        Route::post('/tracking', [Care\TrackingController::class, 'store']);
        Route::delete('/tracking/{measurement}', [Care\TrackingController::class, 'destroy']);

        Route::get('/medications', [Care\MedicationController::class, 'index']);
        Route::post('/medications', [Care\MedicationController::class, 'store']);
        Route::patch('/medications/{plan}', [Care\MedicationController::class, 'update']);
        Route::patch('/medications/{plan}/finish', [Care\MedicationController::class, 'finish']);
        Route::patch('/medications/{plan}/take', [Care\MedicationController::class, 'take']);

        Route::get('/family', [Care\FamilyController::class, 'index']);
        Route::post('/family', [Care\FamilyController::class, 'store']);
        Route::delete('/family/{child}', [Care\FamilyController::class, 'destroy']);

        Route::get('/sharing', [Care\SharingController::class, 'index']);
        Route::patch('/sharing', [Care\SharingController::class, 'updateDefault']);
        Route::patch('/sharing/{doctor}', [Care\SharingController::class, 'update']);

        Route::get('/triage', [Care\TriageController::class, 'index']);
        Route::post('/triage', [Care\TriageController::class, 'store']);

        Route::get('/notifications', [NotificationApiController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationApiController::class, 'readAll']);
        Route::post('/notifications/{id}/read', [NotificationApiController::class, 'read']);
    });
});
