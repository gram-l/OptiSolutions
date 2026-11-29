<?php

//admin_acc/web.php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\admin_acc\DoctorController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\admin_acc\UserManagementController;
use App\Http\Controllers\ApiAuthController;
use App\Http\Controllers\admin_acc\AdminDashboardController;
use App\Http\Controllers\admin_acc\ProfileController;
use App\Http\Controllers\admin_acc\SystemSettingsController;
use App\Http\Controllers\admin_acc\ServiceController;
use App\Http\Controllers\admin_acc\FaqController;
use App\Http\Controllers\admin_acc\FeedbackController;
use App\Http\Controllers\admin_acc\DoctorComparisonController;
use App\Http\Controllers\admin_acc\ChatbotInquiryController;
use App\Http\Controllers\ChatbotCommandController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\admin_acc\VisitController;
use App\Http\Controllers\admin_acc\PatientListController;
use App\Http\Controllers\admin_acc\NotificationController;
use App\Http\Controllers\admin_acc\FeebackController;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Support\Facades\Mail;
use App\Mail\AppointmentConfirmation;

Route::get('/sample', function () {
    return view('sample');
});
Route::get('/auth/login', function () {
    return view('auth.login');
});
Route::post('/auth/login', [LoginController::class, 'login'])->name('login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

//sample email route




//forgot password route
//step 1 – Email entry
Route::get('/auth/forgot-password',  [ForgotPasswordController::class, 'showEmailForm'])->name('password.forgot');
Route::post('/auth/forgot-password', [ForgotPasswordController::class, 'sendOtp'])->name('password.otp.send');

//step 2 – OTP verification
Route::get('/auth/verify-otp',  [ForgotPasswordController::class, 'showOtpForm'])->name('password.otp.form');
Route::post('/auth/verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->name('password.otp.verify');
Route::post('/auth/resend-otp', [ForgotPasswordController::class, 'resendOtp'])->name('password.otp.resend');

//Step 3 – New password
Route::get('/auth/reset-password',  [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/auth/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');

//google login route
Route::post('/auth/google', [GoogleAuthController::class, 'webLogin'])
    ->name('auth.google');

// This legacy URL returns the admin review list, not public feedback intake.
Route::get('/feedback', [FeedbackController::class, 'apiIndex'])
    ->middleware(['auth:sanctum', \App\Http\Middleware\RequireActiveAdmin::class]);

// ── Everything below this line is admin-only ──────────────────────────

Route::middleware(['auth', 'admin', PreventBackHistory::class])->group(function () {
    Route::get('/admin_acc/dashboard', [AdminDashboardController::class, 'index']);

    Route::get('/admin_acc/sidebar', function () {
        return view('admin_acc.sidebar');
    });

    Route::get('/admin_acc/appointments', function () {
        return view('admin_acc.appointments');
    });

    Route::get('/admin_acc/appointments/day', [VisitController::class, 'dayJson']);
    Route::get('/admin_acc/appointments/visit-dates', [VisitController::class, 'visitDates']);
    Route::post('/admin_acc/appointments/{id}/visited', [\App\Http\Controllers\VisitCompletionController::class, 'store'])->middleware('throttle:20,1');
    Route::put('/admin_acc/appointments/{id}', [VisitController::class, 'update']);
    Route::get('/admin_acc/appointments/{id}/schedules', [\App\Http\Controllers\VisitRescheduleController::class, 'schedules']);
    Route::post('/admin_acc/appointments/{id}/reschedule', [\App\Http\Controllers\VisitRescheduleController::class, 'store'])->middleware('throttle:10,1');
    Route::delete('/admin_acc/appointments/{id}', [VisitController::class, 'destroy']);

    Route::get('/admin_acc/doctors', [DoctorController::class, 'index']);
    Route::get('/admin_acc/doctors/list', [DoctorController::class, 'listJson']);
    Route::post('/admin_acc/doctors', [DoctorController::class, 'store']);
    Route::put('/admin_acc/doctors/{id}', [DoctorController::class, 'update']); // reached via POST + _method=PUT (Laravel spoofing) so the multipart photo upload still works
    Route::patch('/admin_acc/doctors/{id}/toggle', [DoctorController::class, 'toggleStatus']);
    Route::delete('/admin_acc/doctors/{id}', [DoctorController::class, 'destroy']);

    Route::get('/admin_acc/patients', function () {
        return view('admin_acc.patients');
    });

    Route::middleware(\App\Http\Middleware\RequireActiveAdmin::class)->group(function () {
    Route::get('/admin_acc/user_management', [UserManagementController::class, 'index']);
    Route::get('/admin_acc/user_management/verification-status', [UserManagementController::class, 'verificationStatus']);
    Route::post('/admin_acc/user_management/verify-access', [UserManagementController::class, 'verifyAccess'])->middleware('throttle:30,1');
    Route::post('/admin_acc/user_management/verification-code', [UserManagementController::class, 'sendVerificationCode'])->middleware('throttle:20,1');

    //user management routes
    Route::get('/admin_acc/user_management/accounts', [UserManagementController::class, 'getUsers']);
    Route::middleware(\App\Http\Middleware\RequireUserManagementVerification::class)->group(function () {
    Route::post('/admin_acc/user_management',              [UserManagementController::class, 'store']);
    Route::put('/admin_acc/user_management/{id}',          [UserManagementController::class, 'update']);
    Route::patch('/admin_acc/user_management/{id}/toggle', [UserManagementController::class, 'toggleStatus']);
    Route::delete('/admin_acc/user_management/{id}',       [UserManagementController::class, 'destroy']);
    });
    });

    //admin profile routes
    Route::get('/admin_acc/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/admin_acc/profile', [ProfileController::class, 'update'])->name('profile.update');

    // system settings routes
    Route::prefix('admin_acc/system_settings')->name('system_settings.')->group(function () {
        Route::get('/', [SystemSettingsController::class, 'index'])->name('index');

        Route::post('/{group}', [SystemSettingsController::class, 'updateGroup'])
            ->whereIn('group', ['hours', 'about', 'contact'])
            ->name('update');

        Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
        Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

        // FAQs (admin_acc/FaqController) — names must match faqs-table.blade.php
        Route::post('/faqs', [FaqController::class, 'store'])->name('faqs.store');
        Route::put('/faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
        Route::delete('/faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');
        Route::post('/faqs/{faq}/move', [FaqController::class, 'move'])->name('faqs.move');
    });

    Route::get('/admin_acc/feedback', [FeedbackController::class, 'index'])->name('admin_acc.feedback.index');
    Route::post('/admin_acc/feedback', [FeedbackController::class, 'store'])->name('admin_acc.feedback.store');
    // Doctor-vs-doctor rating comparison and recurring complaints.
    Route::get('/admin_acc/feedback/doctors', [DoctorComparisonController::class, 'index'])->name('admin_acc.feedback.doctors');

    // Chatbot Inquiries — patient messages the bot couldn't answer,
    // forwarded here (and to the Staff web/Flutter apps) for a human reply.
    Route::get('/admin_acc/chatbot_logs', [ChatbotInquiryController::class, 'index'])->name('admin_acc.chatbot_logs');
    Route::post('/admin_acc/chatbot_logs/{id}/reply', [ChatbotInquiryController::class, 'reply'])->name('admin_acc.chatbot_logs.reply');
    Route::post('/admin_acc/chatbot_logs/{id}/resolve', [ChatbotInquiryController::class, 'resolve'])->name('admin_acc.chatbot_logs.resolve');
    Route::post('/admin_acc/chatbot_logs/{id}/unresolve', [ChatbotInquiryController::class, 'unresolve'])->name('admin_acc.chatbot_logs.unresolve');
    Route::post('/admin_acc/chatbot_logs/{id}/typing', [ChatbotInquiryController::class, 'typing'])->name('admin_acc.chatbot_logs.typing');

    // Chatbot Commands — admin-manageable quick-reply commands the bot
    // reads from the database (see ChatbotCommandController).
    Route::resource('admin_acc/chatbot-commands', ChatbotCommandController::class)
        ->parameters(['chatbot-commands' => 'chatbot_command'])
        ->names('admin_acc.chatbot_commands');

    //settings routes
    // The settings modal is a partial included by admin_acc.header, not a page.
    Route::get('/admin_acc/settings', function () {
        return redirect()->route('system_settings.index');
    });

    // Settings > Security — password & session (Settings modal forms)
    Route::put('/admin_acc/profile/password', [AccountSettingsController::class, 'password'])
        ->name('admin.profile.password');

    Route::put('/admin_acc/profile/session', [AccountSettingsController::class, 'session'])
        ->name('admin.profile.session');

    Route::post('/admin_acc/profile/activity', [AccountSettingsController::class, 'activity'])->name('admin.profile.activity');
    Route::post('/admin_acc/profile/cache', [AccountSettingsController::class, 'clearCache'])->name('admin.profile.cache')->middleware('throttle:6,1');

    Route::get('admin_acc/feedback/diagnose', [FeedbackController::class, 'diagnoseRootCauses']);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/data', [AdminDashboardController::class, 'data'])->name('dashboard.data');
        Route::get('/dashboard/diagnostics', [AdminDashboardController::class, 'diagnostics'])->name('dashboard.diagnostics');
        Route::get('/dashboard/diagnostics/report', [AdminDashboardController::class, 'diagnosticReport'])->name('dashboard.diagnostics.report');
    });

    //patient list routes
    Route::get('/admin_acc/patients/list', [PatientListController::class, 'webList']);
    Route::post('/admin_acc/patients', [PatientListController::class, 'store']);
    Route::put('/admin_acc/patients/{id}', [PatientListController::class, 'webUpdate']);
    Route::get('/admin_acc/patients/{id}/visits', [PatientListController::class, 'apiVisits']);

    // Settings > Data & Privacy — patient data export
    Route::get('/admin_acc/patients/export', [PatientListController::class, 'export'])
        ->name('admin.patients.export');

    // notification routes
    Route::get('/admin_acc/notification-preferences', [NotificationController::class, 'preferences']);
    Route::put('/admin_acc/notification-preferences', [NotificationController::class, 'savePreferences']);
    Route::get('/admin_acc/notifications', [NotificationController::class, 'index']);
    Route::get('/admin_acc/notifications/api', [NotificationController::class, 'apiIndex']);
    Route::post('/admin_acc/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/admin_acc/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);


    //chatbot logs bulk delete route
    Route::delete('/admin_acc/chatbot_logs/bulk-delete', [ChatbotInquiryController::class, 'bulkDestroy'])
    ->name('admin_acc.chatbot_logs.bulk_destroy');
});