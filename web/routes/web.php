<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\TimeOffController;
use App\Http\Controllers\AppointmentBookingController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Care;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Doctor;
use App\Http\Controllers\Doctor\PatientHistoryController;
use App\Http\Controllers\DoctorAppointmentsController;
use App\Http\Controllers\DoctorListController;
use App\Http\Controllers\DoctorProfileController;
use App\Http\Controllers\DoctorRecordsController;
use App\Http\Controllers\EncounterController;
use App\Http\Controllers\HealthToolsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LabResultFileController;
use App\Http\Controllers\LabResultWebController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\MedicalRecordsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientProfileController;
use App\Http\Controllers\PatientTimelineController;
use App\Http\Controllers\PatientVisitsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\PrescriptionWebController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\Staff\StaffAppointmentController;
use App\Http\Controllers\Staff\StaffHomeController;
use App\Http\Controllers\Staff\StaffPatientController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\WaitlistController;
use App\Support\LiveFeed;
use Illuminate\Support\Facades\Route;

Route::get('/locale/{locale}', function ($locale) {
    if (in_array($locale, ['tr', 'en', 'ru', 'ar', 'fr', 'de', 'es', 'it', 'zh', 'ja'])) {
        session(['locale' => $locale]);
    }

    $previous = url()->previous();
    $path = parse_url($previous, PHP_URL_PATH);

    if (str_contains($path, '/triage/analyze') || str_contains($path, '/triage/category') || str_contains($path, '/triage/answers')) {
        return redirect()->route('triage.create');
    }

    return redirect($previous);
})->name('locale.set');

Route::get('/', HomeController::class);

Route::get('/doctors', [DoctorListController::class, 'index'])->name('doctors.index');

Route::get('/gizlilik', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('/kullanim-kosullari', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/health-tools', [HealthToolsController::class, 'index'])->name('health-tools');

    Route::post('/assistant', AssistantController::class)->name('assistant')->middleware('throttle:30,1');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::delete('/profile/sessions', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
    Route::delete('/profile/sessions/{key}', [SessionController::class, 'destroy'])->name('sessions.destroy')->where('key', '[0-9a-f]{64}');
    Route::get('/live', LiveController::class)->name('live')->middleware(['role:' . implode(',', LiveFeed::ROLES), 'throttle:40,1']);
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/patient/complete-profile', [PatientProfileController::class, 'create'])->name('patient.profile.create')->middleware('role:patient');
    Route::post('/patient/complete-profile', [PatientProfileController::class, 'store'])->name('patient.profile.store')->middleware('role:patient');
    Route::get('/patient/profile/edit', [PatientProfileController::class, 'edit'])->name('patient.profile.edit')->middleware('role:patient');
    Route::patch('/patient/profile/edit', [PatientProfileController::class, 'update'])->name('patient.profile.update')->middleware('role:patient');
    Route::get('/patient/profile', [PatientProfileController::class, 'show'])->name('patient.profile.show')->middleware('role:patient');
    Route::get('/patient/visits', [PatientVisitsController::class, 'index'])->name('patient.visits')->middleware('role:patient');

    Route::get('/doctor/complete-profile', [DoctorProfileController::class, 'create'])->name('doctor.profile.create')->middleware('role:doctor');
    Route::post('/doctor/complete-profile', [DoctorProfileController::class, 'store'])->name('doctor.profile.store')->middleware('role:doctor');
    Route::get('/doctor/profile', [DoctorProfileController::class, 'show'])->name('doctor.profile.show')->middleware('role:doctor');
    Route::get('/doctor/profile/edit', [DoctorProfileController::class, 'edit'])->name('doctor.profile.edit')->middleware('role:doctor');
    Route::patch('/doctor/profile/edit', [DoctorProfileController::class, 'update'])->name('doctor.profile.update')->middleware('role:doctor');
    Route::get('/doctor/calendar', [DoctorProfileController::class, 'calendar'])->name('doctor.calendar')->middleware('role:doctor');
    Route::get('/doctor/records', [DoctorRecordsController::class, 'index'])->name('doctor.records')->middleware('role:doctor');
    Route::middleware('role:doctor')->group(function () {
        Route::get('/doctor/patients', [Doctor\PatientListController::class, 'index'])->name('doctor.patients');
        Route::get('/doctor/appointments/export', [ExportController::class, 'csv'])->defaults('type', 'visits')->name('doctor.appointments.export');
        Route::get('/doctor/appointments/export-excel', [ExportController::class, 'excel'])->defaults('type', 'visits')->name('doctor.appointments.export-excel');
        Route::get('/doctor/appointments/export-pdf', [ExportController::class, 'pdf'])->defaults('type', 'visits')->name('doctor.appointments.export-pdf');
        Route::get('/doctor/stats', [Doctor\StatsController::class, 'index'])->name('doctor.stats');
        Route::get('/doctor/templates', [Doctor\TemplateController::class, 'index'])->name('doctor.templates');
        Route::post('/doctor/templates', [Doctor\TemplateController::class, 'store'])->name('doctor.templates.store');
        Route::patch('/doctor/templates/{template}', [Doctor\TemplateController::class, 'update'])->name('doctor.templates.update');
        Route::delete('/doctor/templates/{template}', [Doctor\TemplateController::class, 'destroy'])->name('doctor.templates.destroy');
    });
    Route::get('/doctor/patients/{patient}', [PatientHistoryController::class, 'show'])->name('doctor.patient-history')->middleware('role:doctor');

    Route::get('/appointments/book', [AppointmentBookingController::class, 'create'])->name('appointments.book')->middleware('role:patient');
    Route::get('/appointments/booked-slots', [AppointmentBookingController::class, 'bookedSlots'])->name('appointments.bookedSlots')->middleware('role:patient');
    Route::post('/appointments/book', [AppointmentBookingController::class, 'store'])->name('appointments.store')->middleware('role:patient');
    Route::patch('/appointments/{appointment}/status', [AppointmentBookingController::class, 'updateStatus'])->name('appointments.updateStatus')->middleware('role:doctor');
    Route::patch('/appointments/{appointment}/cancel', [AppointmentBookingController::class, 'cancel'])->name('appointments.cancel')->middleware('role:patient');

    Route::get('/appointments/{appointment}/prescription', [PrescriptionWebController::class, 'create'])->name('prescriptions.create')->middleware(['role:doctor', 'appointment.records']);
    Route::post('/appointments/{appointment}/prescription', [PrescriptionWebController::class, 'store'])->name('prescriptions.store')->middleware(['role:doctor', 'appointment.records']);

    Route::get('/appointments/{appointment}/lab-result', [LabResultWebController::class, 'create'])->name('lab-results.create')->middleware(['role:doctor', 'appointment.records']);
    Route::post('/appointments/{appointment}/lab-result', [LabResultWebController::class, 'store'])->name('lab-results.store')->middleware(['role:doctor', 'appointment.records']);
    Route::get('/appointments/{appointment}/encounter', [EncounterController::class, 'edit'])->name('encounters.edit')->middleware('role:doctor');
    Route::get('/appointments/{appointment}/follow-up-slots', [EncounterController::class, 'slots'])->name('encounters.slots')->middleware('role:doctor');
    Route::put('/appointments/{appointment}/encounter', [EncounterController::class, 'save'])->name('encounters.save')->middleware('role:doctor');

    Route::middleware('role:patient')->group(function () {
        Route::get('/tracking', [Care\TrackingController::class, 'index'])->name('tracking');
        Route::post('/tracking', [Care\TrackingController::class, 'store'])->name('tracking.store')->middleware('throttle:60,1');
        Route::delete('/tracking/{measurement}', [Care\TrackingController::class, 'destroy'])->name('tracking.destroy');

        Route::get('/medications', [Care\MedicationController::class, 'index'])->name('medications');
        Route::post('/medications', [Care\MedicationController::class, 'store'])->name('medications.store');
        Route::patch('/medications/{plan}', [Care\MedicationController::class, 'update'])->name('medications.update');
        Route::patch('/medications/{plan}/finish', [Care\MedicationController::class, 'finish'])->name('medications.finish');
        Route::patch('/medications/{plan}/take', [Care\MedicationController::class, 'take'])->name('medications.take');

        Route::get('/family', [Care\FamilyController::class, 'index'])->name('family');
        Route::post('/family', [Care\FamilyController::class, 'store'])->name('family.store')->middleware('throttle:20,1');
        Route::delete('/family/{child}', [Care\FamilyController::class, 'destroy'])->name('family.destroy');

        Route::get('/sharing', [Care\SharingController::class, 'index'])->name('sharing');
        Route::patch('/sharing', [Care\SharingController::class, 'updateDefault'])->name('sharing.default');
        Route::patch('/sharing/{doctor}', [Care\SharingController::class, 'update'])->name('sharing.update');

        Route::patch('/appointments/{appointment}/attend', [Care\AttendanceController::class, 'confirm'])->name('appointments.attend');
    });

    Route::get('/medical-records', [MedicalRecordsController::class, 'index'])->name('medical-records')->middleware('role:patient');
    Route::get('/medical-records/fhir', [MedicalRecordsController::class, 'fhir'])->name('medical-records.fhir')->middleware(['role:patient', 'throttle:10,1']);
    Route::get('/medical-records/timeline', [PatientTimelineController::class, 'show'])->name('medical-records.timeline')->middleware('role:patient');
    Route::get('/doctor/appointments', [DoctorAppointmentsController::class, 'index'])->name('doctor.appointments')->middleware('role:doctor');

    Route::get('/prescriptions/{prescription}/pdf', [PdfController::class, 'prescription'])->name('prescriptions.pdf');
    Route::get('/lab-results/{labResult}/file', [LabResultFileController::class, 'show'])->name('lab-results.file');

    Route::get('/invoices/{invoice}/pdf', [PdfController::class, 'invoice'])->name('invoices.pdf');

    Route::get('/invoices/{invoice}/pay', [PaymentController::class, 'create'])->name('payments.create')->middleware('role:patient');
    Route::post('/invoices/{invoice}/pay', [PaymentController::class, 'store'])->name('payments.store')->middleware('role:patient');

    Route::post('/doctors/{doctor}/waitlist', [WaitlistController::class, 'join'])->name('waitlist.join')->middleware('role:patient');
    Route::patch('/waitlist/{entry}/leave', [WaitlistController::class, 'leave'])->name('waitlist.leave')->middleware('role:patient');
    Route::patch('/waitlist/{entry}/dismiss', [WaitlistController::class, 'dismiss'])->name('waitlist.dismiss')->middleware('role:patient');
    Route::post('/waitlist/{entry}/book-now', [WaitlistController::class, 'bookNow'])->name('waitlist.bookNow')->middleware('role:patient');

    Route::get('/triage', [TriageController::class, 'create'])->name('triage.create')->middleware('role:patient');
    Route::post('/triage/category', [TriageController::class, 'setCategory'])->name('triage.setCategory')->middleware('role:patient');
    Route::get('/triage/step2', [TriageController::class, 'step2'])->name('triage.step2')->middleware('role:patient');
    Route::post('/triage/answers', [TriageController::class, 'setAnswers'])->name('triage.setAnswers')->middleware('role:patient');
    Route::get('/triage/step3', [TriageController::class, 'step3'])->name('triage.step3')->middleware('role:patient');
    Route::post('/triage/analyze', [TriageController::class, 'analyze'])->name('triage.analyze')->middleware('role:patient');
});

Route::middleware(['auth', 'role:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffHomeController::class, 'index'])->name('home');
    Route::get('/patients', [StaffPatientController::class, 'index'])->name('patients.index');
    Route::post('/patients', [StaffPatientController::class, 'store'])->name('patients.store');
    Route::patch('/patients/{patient}', [StaffPatientController::class, 'update'])->name('patients.update');
    Route::get('/appointments', [StaffAppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/create', [StaffAppointmentController::class, 'create'])->name('appointments.create');
    Route::get('/slots', [StaffAppointmentController::class, 'slots'])->name('slots');
    Route::post('/appointments', [StaffAppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}/cancel', [StaffAppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::post('/invoices/{invoice}/collect', [StaffAppointmentController::class, 'collect'])->name('invoices.collect');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/patients', [AdminDashboardController::class, 'patients'])->name('patients');
    Route::get('/doctors', [AdminDashboardController::class, 'doctors'])->name('doctors');
    Route::get('/appointments', [AdminDashboardController::class, 'appointments'])->name('appointments');
    Route::patch('/invoices/{invoice}/mark-paid', [AdminDashboardController::class, 'markInvoicePaid'])->name('invoices.markPaid');

    Route::post('/doctors', [AdminDashboardController::class, 'storeDoctor'])->name('doctors.store');
    Route::post('/patients', [AdminDashboardController::class, 'storePatient'])->name('patients.store');

    Route::patch('/patients/{patient}', [AdminDashboardController::class, 'updatePatient'])->name('patients.update');
    Route::delete('/patients/{patient}', [AdminDashboardController::class, 'destroyPatient'])->name('patients.destroy');

    Route::patch('/doctors/{doctor}', [AdminDashboardController::class, 'updateDoctor'])->name('doctors.update');
    Route::delete('/doctors/{doctor}', [AdminDashboardController::class, 'destroyDoctor'])->name('doctors.destroy');

    Route::get('/appointments/{appointment}/edit', [AdminDashboardController::class, 'editAppointment'])->name('appointments.edit');
    Route::patch('/appointments/{appointment}', [AdminDashboardController::class, 'updateAppointment'])->name('appointments.update');
    Route::delete('/appointments/{appointment}', [AdminDashboardController::class, 'destroyAppointment'])->name('appointments.destroy');

    Route::get('/payments', [AdminDashboardController::class, 'payments'])->name('payments');

    Route::get('/system', [SystemController::class, 'index'])->name('system');
    Route::post('/system/backup', [SystemController::class, 'backup'])->name('system.backup')->middleware('throttle:6,1');
    Route::patch('/system/errors/{error}', [SystemController::class, 'resolve'])->name('system.resolve');
    Route::get('/trash', [AdminDashboardController::class, 'trash'])->name('trash');

    Route::get('/time-offs', [TimeOffController::class, 'index'])->name('time-offs.index');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::patch('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');
    Route::post('/time-offs', [TimeOffController::class, 'store'])->name('time-offs.store');
    Route::delete('/time-offs/{timeOff}', [TimeOffController::class, 'destroy'])->name('time-offs.destroy');
    Route::patch('/patients/{id}/restore', [AdminDashboardController::class, 'restorePatient'])->name('patients.restore');
    Route::patch('/doctors/{id}/restore', [AdminDashboardController::class, 'restoreDoctor'])->name('doctors.restore');

    foreach (['patients', 'doctors', 'appointments', 'payments'] as $type) {
        Route::get("/{$type}/export", [ExportController::class, 'csv'])->defaults('type', $type)->name("{$type}.export");
        Route::get("/{$type}/export-excel", [ExportController::class, 'excel'])->defaults('type', $type)->name("{$type}.export-excel");
        Route::get("/{$type}/export-pdf", [ExportController::class, 'pdf'])->defaults('type', $type)->name("{$type}.export-pdf");
    }
});

require __DIR__ . '/auth.php';

// Bulunamayan adresler de oturumdaki dilde gosterilir.
Route::fallback(fn () => abort(404));
