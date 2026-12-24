<?php

declare(strict_types=1);

use App\Http\Controllers\ApprovalDelegationController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\IncidentActionController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\KriImportController;
use App\Http\Controllers\MasterData\BrandingController;
use App\Http\Controllers\MasterData\ControlTemplateController;
use App\Http\Controllers\MasterData\EscalationController;
use App\Http\Controllers\MasterData\IncidentTypeController;
use App\Http\Controllers\MasterData\KriLibraryController;
use App\Http\Controllers\MasterData\NotificationSettingsController;
use App\Http\Controllers\MasterData\OrgUnitController;
use App\Http\Controllers\MasterData\ProcessAreaController;
use App\Http\Controllers\MasterData\RiskCategoryController;
use App\Http\Controllers\MasterData\RiskMatrixController;
use App\Http\Controllers\MasterData\RiskPeriodController;
use App\Http\Controllers\MasterData\RiskTeamController;
use App\Http\Controllers\MasterData\RiskTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportScheduleController;
use App\Http\Controllers\RiskAssessmentController;
use App\Http\Controllers\RiskContextController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\RiskImportController;
use App\Http\Controllers\RiskKriController;
use App\Http\Controllers\TeamReportController;
use App\Http\Controllers\TreatmentController;
use App\Http\Controllers\TreatmentExtensionController;
use App\Http\Controllers\TreatmentProgressController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkflowController;
use App\Http\Workflow\WorkflowTransition;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');
Route::get('/branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware(['auth', 'auth.session', 'account.active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/avatars/{user}', [ProfileController::class, 'show'])->name('avatars.show');

    Route::middleware('password.current')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile/avatar', [ProfileController::class, 'update'])->name('profile.avatar.update');
        Route::delete('/profile/avatar', [ProfileController::class, 'destroy'])->name('profile.avatar.destroy');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/username', [UserController::class, 'username'])->name('users.username');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::put('/users/{user}/status', [UserController::class, 'status'])->name('users.status');
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('/inbox', InboxController::class)->name('inbox');
        Route::get('/delegations', [ApprovalDelegationController::class, 'index'])->name('delegations.index');
        Route::post('/delegations', [ApprovalDelegationController::class, 'store'])->name('delegations.store');
        Route::delete('/delegations/{delegation}', [ApprovalDelegationController::class, 'revoke'])->name('delegations.revoke');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
        Route::post('/attachments/{type}/{id}', [AttachmentController::class, 'store'])->whereNumber('id')->name('attachments.store');
        Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

        Route::post('/workflow/{type}/{id}/{action}', WorkflowController::class)
            ->whereNumber('id')->whereIn('action', array_keys(WorkflowTransition::ABILITIES))->name('workflow.transition');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
        Route::post('/reports/schedules', [ReportScheduleController::class, 'store'])->name('reports.schedules.store');
        Route::put('/reports/schedules/{schedule}', [ReportScheduleController::class, 'update'])->name('reports.schedules.update');
        Route::delete('/reports/schedules/{schedule}', [ReportScheduleController::class, 'destroy'])->name('reports.schedules.destroy');
        Route::get('/reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');

        Route::prefix('team-reports')->name('team-reports.')->group(function () {
            Route::get('/', [TeamReportController::class, 'index'])->name('index');
            Route::post('/', [TeamReportController::class, 'store'])->name('store');
            Route::get('/{teamReport}', [TeamReportController::class, 'show'])->name('show');
            Route::put('/{teamReport}', [TeamReportController::class, 'update'])->name('update');
            Route::delete('/{teamReport}', [TeamReportController::class, 'destroy'])->name('destroy');
            Route::post('/{teamReport}/publish', [TeamReportController::class, 'publish'])->name('publish');
            Route::get('/{teamReport}/download/{format}', [TeamReportController::class, 'download'])->name('download');
        });

        Route::prefix('contexts')->name('contexts.')->group(function () {
            Route::get('/', [RiskContextController::class, 'index'])->name('index');
            Route::get('/create', [RiskContextController::class, 'create'])->name('create');
            Route::post('/', [RiskContextController::class, 'store'])->name('store');
            Route::get('/{context}', [RiskContextController::class, 'show'])->name('show');
            Route::get('/{context}/pdf', [RiskContextController::class, 'pdf'])->name('pdf');
            Route::get('/{context}/edit', [RiskContextController::class, 'edit'])->name('edit');
            Route::put('/{context}', [RiskContextController::class, 'update'])->name('update');
            Route::delete('/{context}', [RiskContextController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('risks')->name('risks.')->group(function () {
            Route::get('/', [RiskController::class, 'index'])->name('index');
            Route::get('/export', [RiskController::class, 'export'])->name('export');
            Route::get('/create', [RiskController::class, 'create'])->name('create');
            Route::post('/', [RiskController::class, 'store'])->name('store');
            Route::get('/import', [RiskImportController::class, 'index'])->name('import');
            Route::get('/import/template', [RiskImportController::class, 'template'])->name('import.template');
            Route::post('/import', [RiskImportController::class, 'store'])->name('import.store');
            Route::get('/{risk}', [RiskController::class, 'show'])->name('show');
            Route::get('/{risk}/edit', [RiskController::class, 'edit'])->name('edit');
            Route::put('/{risk}', [RiskController::class, 'update'])->name('update');
            Route::delete('/{risk}', [RiskController::class, 'destroy'])->name('destroy');
            Route::get('/{risk}/assessments/create', [RiskAssessmentController::class, 'create'])->name('assessments.create');
            Route::post('/{risk}/assessments', [RiskAssessmentController::class, 'store'])->name('assessments.store');
            Route::get('/{risk}/treatments/create', [TreatmentController::class, 'create'])->name('treatments.create');
            Route::post('/{risk}/treatments', [TreatmentController::class, 'store'])->name('treatments.store');
            Route::get('/{risk}/kri/create', [RiskKriController::class, 'create'])->name('kri.create');
            Route::post('/{risk}/kri', [RiskKriController::class, 'store'])->name('kri.store');
        });

        Route::prefix('treatments')->name('treatments.')->group(function () {
            Route::get('/', [TreatmentController::class, 'index'])->name('index');
            Route::get('/progress/{progressUpdate}', [TreatmentProgressController::class, 'show'])->name('progress.show');
            Route::put('/progress/{progressUpdate}', [TreatmentProgressController::class, 'update'])->name('progress.update');
            Route::delete('/progress/{progressUpdate}', [TreatmentProgressController::class, 'destroy'])->name('progress.destroy');
            Route::get('/extensions/{extension}', [TreatmentExtensionController::class, 'show'])->name('extensions.show');
            Route::put('/extensions/{extension}', [TreatmentExtensionController::class, 'update'])->name('extensions.update');
            Route::delete('/extensions/{extension}', [TreatmentExtensionController::class, 'destroy'])->name('extensions.destroy');
            Route::get('/{treatment}', [TreatmentController::class, 'show'])->name('show');
            Route::get('/{treatment}/edit', [TreatmentController::class, 'edit'])->name('edit');
            Route::put('/{treatment}', [TreatmentController::class, 'update'])->name('update');
            Route::delete('/{treatment}', [TreatmentController::class, 'destroy'])->name('destroy');
            Route::get('/{treatment}/pdf', [TreatmentController::class, 'pdf'])->name('pdf');
            Route::post('/{treatment}/opinion', [TreatmentController::class, 'storeOpinion'])->name('opinion.store');
            Route::post('/{treatment}/progress', [TreatmentProgressController::class, 'store'])->name('progress.store');
            Route::post('/{treatment}/extensions', [TreatmentExtensionController::class, 'store'])->name('extensions.store');
        });

        Route::prefix('kri')->name('kri.')->group(function () {
            Route::get('/', [RiskKriController::class, 'index'])->name('index');
            Route::get('/import', [KriImportController::class, 'index'])->name('import');
            Route::get('/import/template', [KriImportController::class, 'template'])->name('import.template');
            Route::post('/import', [KriImportController::class, 'store'])->name('import.store');
            Route::get('/{riskKri}', [RiskKriController::class, 'show'])->name('show');
            Route::get('/{riskKri}/edit', [RiskKriController::class, 'edit'])->name('edit');
            Route::put('/{riskKri}', [RiskKriController::class, 'update'])->name('update');
            Route::delete('/{riskKri}', [RiskKriController::class, 'destroy'])->name('destroy');
            Route::post('/{riskKri}/values', [RiskKriController::class, 'storeValue'])->name('values.store');
        });

        Route::prefix('incidents')->name('incidents.')->group(function () {
            Route::get('/', [IncidentController::class, 'index'])->name('index');
            Route::get('/create', [IncidentController::class, 'create'])->name('create');
            Route::post('/', [IncidentController::class, 'store'])->name('store');
            Route::get('/{incident}', [IncidentController::class, 'show'])->name('show');
            Route::get('/{incident}/edit', [IncidentController::class, 'edit'])->name('edit');
            Route::put('/{incident}', [IncidentController::class, 'update'])->name('update');
            Route::delete('/{incident}', [IncidentController::class, 'destroy'])->name('destroy');
            Route::post('/{incident}/close', [IncidentController::class, 'close'])->name('close');
            Route::post('/{incident}/actions', [IncidentActionController::class, 'store'])->name('actions.store');
            Route::scopeBindings()->group(function () {
                Route::put('/{incident}/actions/{action}', [IncidentActionController::class, 'update'])->name('actions.update');
                Route::delete('/{incident}/actions/{action}', [IncidentActionController::class, 'destroy'])->name('actions.destroy');
                Route::post('/{incident}/actions/{action}/complete', [IncidentActionController::class, 'complete'])->name('actions.complete');
            });
        });

        Route::prefix('assessments')->name('assessments.')->group(function () {
            Route::get('/{assessment}', [RiskAssessmentController::class, 'show'])->name('show');
            Route::get('/{assessment}/edit', [RiskAssessmentController::class, 'edit'])->name('edit');
            Route::put('/{assessment}', [RiskAssessmentController::class, 'update'])->name('update');
            Route::delete('/{assessment}', [RiskAssessmentController::class, 'destroy'])->name('destroy');
        });

        Route::redirect('/master-data', '/master-data/org-units')->name('master-data.index');
        Route::prefix('master-data')->name('master-data.')->group(function () {
            Route::get('/org-units', [OrgUnitController::class, 'index'])->name('org-units');
            Route::post('/org-units', [OrgUnitController::class, 'store'])->name('org-units.store');
            Route::put('/org-units/{orgUnit}', [OrgUnitController::class, 'update'])->name('org-units.update');
            Route::delete('/org-units/{orgUnit}', [OrgUnitController::class, 'destroy'])->name('org-units.destroy');

            Route::get('/categories', [RiskCategoryController::class, 'index'])->name('categories');
            Route::post('/categories', [RiskCategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [RiskCategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [RiskCategoryController::class, 'destroy'])->name('categories.destroy');

            Route::get('/process-areas', [ProcessAreaController::class, 'index'])->name('process-areas');
            Route::post('/process-areas', [ProcessAreaController::class, 'store'])->name('process-areas.store');
            Route::put('/process-areas/{processArea}', [ProcessAreaController::class, 'update'])->name('process-areas.update');
            Route::delete('/process-areas/{processArea}', [ProcessAreaController::class, 'destroy'])->name('process-areas.destroy');

            Route::get('/matrix', [RiskMatrixController::class, 'index'])->name('matrix');
            Route::post('/matrix', [RiskMatrixController::class, 'store'])->name('matrix.store');
            Route::put('/matrix/{matrix}', [RiskMatrixController::class, 'update'])->name('matrix.update');
            Route::post('/matrix/{matrix}/activate', [RiskMatrixController::class, 'activate'])->name('matrix.activate');
            Route::delete('/matrix/{matrix}', [RiskMatrixController::class, 'destroy'])->name('matrix.destroy');

            Route::get('/periods', [RiskPeriodController::class, 'index'])->name('periods');
            Route::post('/periods', [RiskPeriodController::class, 'store'])->name('periods.store');
            Route::put('/periods/{period}', [RiskPeriodController::class, 'update'])->name('periods.update');
            Route::post('/periods/{period}/close', [RiskPeriodController::class, 'close'])->name('periods.close');
            Route::post('/periods/{period}/reopen', [RiskPeriodController::class, 'reopen'])->name('periods.reopen');
            Route::delete('/periods/{period}', [RiskPeriodController::class, 'destroy'])->name('periods.destroy');

            Route::get('/kri', [KriLibraryController::class, 'index'])->name('kri');
            Route::post('/kri', [KriLibraryController::class, 'store'])->name('kri.store');
            Route::put('/kri/{kri}', [KriLibraryController::class, 'update'])->name('kri.update');
            Route::delete('/kri/{kri}', [KriLibraryController::class, 'destroy'])->name('kri.destroy');

            Route::get('/incident-types', [IncidentTypeController::class, 'index'])->name('incident-types');
            Route::post('/incident-types', [IncidentTypeController::class, 'store'])->name('incident-types.store');
            Route::put('/incident-types/{incidentType}', [IncidentTypeController::class, 'update'])->name('incident-types.update');
            Route::delete('/incident-types/{incidentType}', [IncidentTypeController::class, 'destroy'])->name('incident-types.destroy');

            Route::get('/branding', [BrandingController::class, 'edit'])->name('branding');
            Route::put('/branding', [BrandingController::class, 'update'])->name('branding.update');
            Route::delete('/branding', [BrandingController::class, 'reset'])->name('branding.reset');
            Route::get('/notifications', [NotificationSettingsController::class, 'edit'])->name('notifications');
            Route::put('/notifications/escalation', [NotificationSettingsController::class, 'updateEscalation'])->name('notifications.escalation');
            Route::put('/notifications/templates', [NotificationSettingsController::class, 'updateTemplates'])->name('notifications.templates');
            Route::get('/library', [RiskTemplateController::class, 'index'])->name('library');
            Route::post('/library/risks', [RiskTemplateController::class, 'store'])->name('risk-templates.store');
            Route::put('/library/risks/{riskTemplate}', [RiskTemplateController::class, 'update'])->name('risk-templates.update');
            Route::delete('/library/risks/{riskTemplate}', [RiskTemplateController::class, 'destroy'])->name('risk-templates.destroy');
            Route::post('/library/controls', [ControlTemplateController::class, 'store'])->name('control-templates.store');
            Route::put('/library/controls/{controlTemplate}', [ControlTemplateController::class, 'update'])->name('control-templates.update');
            Route::delete('/library/controls/{controlTemplate}', [ControlTemplateController::class, 'destroy'])->name('control-templates.destroy');

            Route::get('/incident-escalation', [EscalationController::class, 'edit'])->name('incident-escalation');
            Route::put('/incident-escalation', [EscalationController::class, 'update'])->name('incident-escalation.update');
            Route::get('/risk-team', [RiskTeamController::class, 'edit'])->name('risk-team');
            Route::put('/risk-team', [RiskTeamController::class, 'update'])->name('risk-team.update');
        });
    });
});
