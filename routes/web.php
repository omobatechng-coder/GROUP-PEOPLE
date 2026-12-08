<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CelebrationController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HrModuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserAccessController;
use Illuminate\Support\Facades\Route;

// Public Authentication & External Compliance Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetNotice'])->name('password.email');
    Route::get('/invitations/{token}', [AuthController::class, 'showInvitation'])->name('invitations.show');
    Route::post('/invitations/{token}', [AuthController::class, 'acceptInvitation'])->name('invitations.accept');
});

// Public click-to-acknowledge compliance confirmation & Meta WhatsApp Cloud API Webhook
Route::match(['get', 'post'], '/acknowledge/{token}', [CommunicationController::class, 'acknowledge'])->name('communications.acknowledge');
Route::get('/webhooks/whatsapp', [SettingsController::class, 'whatsappWebhookVerify'])->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [SettingsController::class, 'whatsappWebhookReceive'])->name('webhooks.whatsapp.receive');

// Authenticated TEAMHUB Portal Routes (with strict server-side Tenant + Session + MFA middleware)
Route::middleware(['auth', 'tenant'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // MFA Routes
    Route::get('/mfa/challenge', [AuthController::class, 'showMfaChallenge'])->name('mfa.challenge');
    Route::post('/mfa/challenge', [AuthController::class, 'verifyMfaChallenge'])->name('mfa.verify');
    Route::get('/mfa/setup', [AuthController::class, 'showMfaSetup'])->name('mfa.setup');
    Route::post('/mfa/enable', [AuthController::class, 'enableMfa'])->name('mfa.enable');
    Route::post('/mfa/disable', [AuthController::class, 'disableMfa'])->name('mfa.disable');

    // Dashboard, Company Context Switcher & Global Search
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/context/company', [DashboardController::class, 'switchCompany'])->name('context.company');
    Route::get('/search', [DashboardController::class, 'globalSearch'])->name('search');

    // Company Management
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
    Route::put('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
    Route::post('/companies/{company}/departments', [CompanyController::class, 'storeDepartment'])->name('companies.departments.store');

    // Employee Management & Central Staff Directory
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('/employees/import', [EmployeeController::class, 'bulkImport'])->name('employees.import');
    Route::get('/employees/export', [EmployeeController::class, 'exportDirectory'])->name('employees.export');
    Route::get('/employees/{person}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{person}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{person}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::get('/employees/{person}/photo', [EmployeeController::class, 'photo'])->name('employees.photo');
    Route::post('/employees/{person}/assignments', [EmployeeController::class, 'addAssignment'])->name('employees.assignments.store');
    Route::post('/employees/{person}/transfer', [EmployeeController::class, 'transfer'])->name('employees.transfer');
    Route::post('/employees/{person}/profile-change', [EmployeeController::class, 'requestProfileChange'])->name('employees.profile-change.request');
    Route::post('/profile-changes/{changeRequest}/review', [EmployeeController::class, 'reviewProfileChange'])->name('employees.profile-change.review');

    // Birthday & Celebration Centre
    Route::get('/celebrations', [CelebrationController::class, 'index'])->name('celebrations.index');
    Route::get('/celebrations/approvals', [CelebrationController::class, 'approvals'])->name('celebrations.approvals');
    Route::get('/celebrations/card-studio', [CelebrationController::class, 'cardStudio'])->name('celebrations.card-studio');
    Route::post('/celebrations', [CelebrationController::class, 'store'])->name('celebrations.store');
    Route::post('/celebrations/generate-drafts', [CelebrationController::class, 'generateDrafts'])->name('celebrations.generate-drafts');
    Route::put('/celebrations/{celebration}', [CelebrationController::class, 'update'])->name('celebrations.update');
    Route::post('/celebrations/{celebration}/approve', [CelebrationController::class, 'approve'])->name('celebrations.approve');
    Route::post('/celebrations/{celebration}/reject', [CelebrationController::class, 'reject'])->name('celebrations.reject');
    Route::post('/celebrations/{celebration}/dispatch', [CelebrationController::class, 'dispatchNow'])->name('celebrations.dispatch');

    // Communication Centre & Acknowledgements
    Route::get('/communications', [CommunicationController::class, 'index'])->name('communications.index');
    Route::get('/communications/compose', [CommunicationController::class, 'create'])->name('communications.create');
    Route::get('/communications/audience-preview', [CommunicationController::class, 'audiencePreview'])->name('communications.audience-preview');
    Route::post('/communications', [CommunicationController::class, 'store'])->name('communications.store');
    Route::post('/communications/{message}/approve', [CommunicationController::class, 'approveAndSend'])->name('communications.approve');
    Route::post('/communications/{message}/reject', [CommunicationController::class, 'reject'])->name('communications.reject');
    Route::get('/communications/acknowledgements', [CommunicationController::class, 'acknowledgements'])->name('communications.acknowledgements');
    Route::get('/communications/{message}/acknowledgements/export', [CommunicationController::class, 'exportAcknowledgements'])->name('communications.acknowledgements.export');

    // HR Modules (Onboarding, Private Documents, Leave, Training, Performance, Recognition, Feedback, Offboarding)
    Route::prefix('hr')->name('hr.')->group(function () {
        Route::get('/onboarding', [HrModuleController::class, 'onboarding'])->name('onboarding');
        Route::post('/onboarding/tasks', [HrModuleController::class, 'storeOnboardingTask'])->name('onboarding.tasks.store');
        Route::post('/onboarding/tasks/{task}/toggle', [HrModuleController::class, 'toggleOnboardingTask'])->name('onboarding.tasks.toggle');

        Route::get('/documents', [HrModuleController::class, 'documents'])->name('documents');
        Route::post('/documents', [HrModuleController::class, 'storeDocument'])->name('documents.store');
        Route::get('/documents/{document}/download', [HrModuleController::class, 'downloadDocument'])->name('documents.download');

        Route::get('/leave', [HrModuleController::class, 'leave'])->name('leave');
        Route::post('/leave', [HrModuleController::class, 'storeLeave'])->name('leave.store');
        Route::post('/leave/{leaveRequest}/review', [HrModuleController::class, 'reviewLeave'])->name('leave.review');

        Route::get('/training', [HrModuleController::class, 'training'])->name('training');
        Route::post('/training', [HrModuleController::class, 'storeTraining'])->name('training.store');
        Route::post('/training/{training}/complete', [HrModuleController::class, 'completeTraining'])->name('training.complete');

        Route::get('/performance', [HrModuleController::class, 'performance'])->name('performance');
        Route::post('/performance/cycles', [HrModuleController::class, 'storePerformanceCycle'])->name('performance.cycles.store');
        Route::post('/performance/reviews', [HrModuleController::class, 'storePerformanceReview'])->name('performance.reviews.store');

        Route::get('/recognition', [HrModuleController::class, 'recognition'])->name('recognition');
        Route::post('/recognition', [HrModuleController::class, 'storeRecognition'])->name('recognition.store');
        Route::post('/recognition/{recognition}/approve', [HrModuleController::class, 'approveRecognition'])->name('recognition.approve');
        Route::get('/recognition/{recognition}/certificate', [HrModuleController::class, 'downloadRecognitionCertificate'])->name('recognition.certificate');

        Route::get('/feedback', [HrModuleController::class, 'feedback'])->name('feedback');
        Route::post('/feedback', [HrModuleController::class, 'storeFeedback'])->name('feedback.store');
        Route::put('/feedback/{feedback}', [HrModuleController::class, 'updateFeedback'])->name('feedback.update');

        Route::get('/offboarding', [HrModuleController::class, 'offboarding'])->name('offboarding');
        Route::post('/offboarding', [HrModuleController::class, 'storeOffboarding'])->name('offboarding.store');
        Route::post('/offboarding/{offboardingCase}/finalize', [HrModuleController::class, 'finalizeOffboarding'])->name('offboarding.finalize');
    });

    // Calendar & Events
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    // Users & Access Control
    Route::get('/users', [UserAccessController::class, 'index'])->name('users.index');
    Route::post('/users/invite', [UserAccessController::class, 'invite'])->name('users.invite');
    Route::put('/users/{user}/assignment', [UserAccessController::class, 'updateAssignment'])->name('users.assignment.update');
    Route::put('/roles/{role}/permissions', [UserAccessController::class, 'updateRolePermissions'])->name('roles.permissions.update');

    // Settings, Integrations, NDPA Compliance, Audit Logs & Backups
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/general', [SettingsController::class, 'saveGeneral'])->name('settings.general');
    Route::post('/settings/whatsapp', [SettingsController::class, 'saveWhatsApp'])->name('settings.whatsapp');
    Route::post('/settings/whatsapp/test', [SettingsController::class, 'testWhatsApp'])->name('settings.whatsapp.test');
    Route::post('/settings/email', [SettingsController::class, 'saveEmail'])->name('settings.email');
    Route::post('/settings/email/test', [SettingsController::class, 'testEmail'])->name('settings.email.test');
    Route::post('/settings/dsr', [SettingsController::class, 'storeDsr'])->name('settings.dsr.store');
    Route::put('/settings/dsr/{dsr}', [SettingsController::class, 'resolveDsr'])->name('settings.dsr.resolve');
    Route::put('/settings/retention-policies/{policy}', [SettingsController::class, 'updateRetentionPolicy'])->name('settings.retention.update');
    Route::post('/settings/breaches', [SettingsController::class, 'storeBreach'])->name('settings.breaches.store');
    Route::post('/settings/backups/run', [SettingsController::class, 'runBackup'])->name('settings.backups.run');
    Route::get('/settings/backups/{backup}/download', [SettingsController::class, 'downloadBackup'])->name('settings.backups.download');
});
