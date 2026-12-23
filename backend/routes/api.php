<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SecurityController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Controllers\Api\SchedulingController;
use App\Http\Controllers\Api\ClinicalController;
use App\Http\Controllers\Api\EhrController;
use App\Http\Controllers\Api\MedicationController;
use App\Http\Controllers\Api\LaboratoryController;
use App\Http\Controllers\Api\RadiologyController;
use App\Http\Controllers\Api\InpatientController;
use App\Http\Controllers\Api\CriticalCareController;
use App\Http\Controllers\Api\NursingController;
use App\Http\Controllers\Api\PerioperativeController;
use App\Http\Controllers\Api\SpecializedClinicalController;
use App\Http\Controllers\Api\ConnectedCareController;
use App\Http\Controllers\Api\SupplyChainController;
use App\Http\Controllers\Api\RevenueCycleController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\HrController;
use App\Http\Controllers\Api\AssetManagementController;
use App\Http\Controllers\Api\PatientPortalController;
use App\Http\Controllers\Api\StaffMobileController;
use App\Http\Controllers\Api\CommunicationsController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\InteroperabilityController;
use App\Http\Controllers\Api\ReliabilityController;
use App\Http\Controllers\Api\ProductionController;
use App\Http\Controllers\Api\StoredFileController;
use App\Http\Controllers\Api\TenantContextController;
use App\Http\Controllers\Api\PlatformAdminController;
use App\Http\Controllers\Api\PatientQueueController;
use App\Http\Controllers\Api\HospitalQueueController;
use App\Http\Controllers\Api\PatientHealthRecordController;
use App\Http\Controllers\Api\PatientMedicationController;
use App\Http\Controllers\Api\PatientLaboratoryController;
use App\Http\Controllers\Api\PatientRadiologyController;
use App\Http\Controllers\Api\PatientAdmissionController;
use App\Http\Controllers\Api\PatientBillingController;
use App\Http\Controllers\Api\PatientCommunicationsController;
use App\Http\Controllers\Api\PatientTelemedicineController;
use App\Http\Controllers\Api\PatientHealthController;
use App\Http\Controllers\Api\PatientSupportController;
use App\Http\Controllers\Api\PatientSettingsController;
use App\Http\Controllers\Api\PatientSearchController;
use App\Http\Controllers\Api\MobilePatientController;
use App\Http\Controllers\Api\PatientDirectoryController;
Route::prefix('v1')->group(function () {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/ready', [HealthController::class, 'ready']);
    Route::get('/version', [HealthController::class, 'version']);
    Route::middleware('web')->post('/auth/login', [AuthController::class, 'login']);
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/auth/mfa/status', [AuthController::class, 'mfaStatus']);
        Route::get('/auth/sessions', [AuthController::class, 'sessions']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    });
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->get('/auth/contexts', [TenantContextController::class, 'index']);
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->post('/auth/contexts/select', [TenantContextController::class, 'select']);
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->group(function () {
        Route::get('/platform/dashboard/overview', [PlatformAdminController::class, 'overview']);
        Route::get('/platform/workspace/overview', [PlatformAdminController::class, 'workspaceOverview']);
        Route::get('/platform/onboarding/overview', [PlatformAdminController::class, 'onboardingOverview']);
        Route::get('/platform/onboarding/applications', [PlatformAdminController::class, 'onboardingApplications']);
        Route::post('/platform/onboarding/applications', [PlatformAdminController::class, 'createOnboardingApplication']);
        Route::get('/platform/onboarding/applications/{id}', [PlatformAdminController::class, 'showOnboardingApplication'])->whereUuid('id');
        Route::patch('/platform/onboarding/applications/{id}', [PlatformAdminController::class, 'updateOnboardingApplication'])->whereUuid('id');
        Route::post('/platform/onboarding/applications/{id}/submit', [PlatformAdminController::class, 'submitOnboardingApplication'])->whereUuid('id');
        Route::get('/platform/billing/overview', [PlatformAdminController::class, 'billingOverview']);
        Route::get('/platform/modules/overview', [PlatformAdminController::class, 'moduleOverview']);
        Route::get('/platform/identity/overview', [PlatformAdminController::class, 'identityOverview']);
        Route::get('/platform/analytics/overview', [PlatformAdminController::class, 'analyticsOverview']);
        Route::get('/platform/support/overview', [PlatformAdminController::class, 'supportOverview']);
        Route::get('/platform/support/tickets', [PlatformAdminController::class, 'supportTickets']);
        Route::get('/platform/support/tickets/{id}', [PlatformAdminController::class, 'supportTicket'])->whereUuid('id');
        Route::get('/platform/system/overview', [PlatformAdminController::class, 'systemOverview']);
        Route::get('/platform/security/overview', [PlatformAdminController::class, 'securityOverview']);
        Route::get('/platform/settings/overview', [PlatformAdminController::class, 'settingsOverview']);
        Route::get('/platform/users', [PlatformAdminController::class, 'userDirectory']);
        Route::get('/platform/users/{id}', [PlatformAdminController::class, 'userDetails'])->whereUuid('id');
        Route::patch('/platform/users/{id}', [PlatformAdminController::class, 'updateUserProfile'])->whereUuid('id');
        Route::get('/platform/feature-flags', [PlatformAdminController::class, 'featureFlagDirectory']);
        Route::post('/platform/feature-flags', [PlatformAdminController::class, 'createFeatureFlag']);
        Route::patch('/platform/feature-flags/{id}', [PlatformAdminController::class, 'updateFeatureFlag'])->whereUuid('id');
        Route::get('/platform/subscriptions', [PlatformAdminController::class, 'subscriptionDirectory']);
        Route::get('/platform/subscription-plans', [PlatformAdminController::class, 'planDirectory']);
        Route::post('/platform/subscription-plans', [PlatformAdminController::class, 'createPlan']);
        Route::get('/platform/subscription-plans/{id}', [PlatformAdminController::class, 'showPlan'])->whereUuid('id');
        Route::patch('/platform/subscription-plans/{id}', [PlatformAdminController::class, 'updatePlan'])->whereUuid('id');
        Route::post('/platform/subscription-plans/{id}/{action}', [PlatformAdminController::class, 'planLifecycle'])->whereIn('action', ['archive','restore'])->whereUuid('id');
        Route::get('/platform/search', [PlatformAdminController::class, 'search']);
        foreach (['dashboard','tenants','organizations','hospitals','branches','departments','security-events','audit-logs'] as $resource) {
            Route::get('/platform/'.$resource, [PlatformAdminController::class, 'index'])->defaults('resource', $resource);
            if (in_array($resource, ['tenants','organizations','hospitals','branches','departments'], true)) {
                Route::post('/platform/'.$resource, [PlatformAdminController::class, 'store'])->defaults('resource', $resource);
                Route::get('/platform/'.$resource.'/{id}', [PlatformAdminController::class, 'show'])->defaults('resource', $resource)->whereUuid('id');
                Route::patch('/platform/'.$resource.'/{id}', [PlatformAdminController::class, 'update'])->defaults('resource', $resource)->whereUuid('id');
                Route::post('/platform/'.$resource.'/{id}/{action}', [PlatformAdminController::class, 'lifecycle'])->defaults('resource', $resource)->whereIn('action', ['archive','restore'])->whereUuid('id');
            }
        }
    });
    foreach (['register','login','logout','verify','resend-verification','forgot-password','reset-password','mfa/setup','mfa/confirm','mfa/challenge','mfa/recovery','reauthenticate'] as $action) {
        Route::post('/patient/auth/'.$action, [PatientPortalController::class, 'auth'])->defaults('action',$action);
    }
    Route::get('/patient-portal/health', [PatientPortalController::class, 'health']);
    Route::post('/mobile/auth/register', [MobilePatientController::class, 'register']);
    Route::post('/mobile/auth/login', [MobilePatientController::class, 'login']);
    Route::get('/directory/hospitals', [PatientDirectoryController::class, 'hospitals']);
    Route::get('/directory/hospitals/{hospitalId}', [PatientDirectoryController::class, 'showHospital'])->whereUuid('hospitalId');
    Route::get('/directory/hospitals/{hospitalId}/branches', [PatientDirectoryController::class, 'branches'])->whereUuid('hospitalId');
    Route::get('/directory/hospitals/{hospitalId}/departments', [PatientDirectoryController::class, 'departments'])->whereUuid('hospitalId');
    Route::get('/directory/hospitals/{hospitalId}/contacts', [PatientDirectoryController::class, 'contacts'])->whereUuid('hospitalId');
    Route::get('/directory/hospitals/{hospitalId}/schedules', [PatientDirectoryController::class, 'schedules'])->whereUuid('hospitalId');
    Route::get('/directory/hospitals/{hospitalId}/emergency', [PatientDirectoryController::class, 'emergency'])->whereUuid('hospitalId');
    Route::get('/directory/branches/{branchId}', [PatientDirectoryController::class, 'showBranch'])->whereUuid('branchId');
    Route::get('/directory/departments/{departmentId}', [PatientDirectoryController::class, 'showDepartment'])->whereUuid('departmentId');
    Route::get('/directory/specialties', [PatientDirectoryController::class, 'specialties']);
    Route::get('/directory/services', [PatientDirectoryController::class, 'services']);
    Route::get('/directory/doctors', [PatientDirectoryController::class, 'doctors']);
    Route::get('/directory/doctors/{doctorId}', [PatientDirectoryController::class, 'showDoctor'])->whereUuid('doctorId');
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/mobile/auth/logout', [MobilePatientController::class, 'logout']);
        Route::get('/mobile/auth/me', [MobilePatientController::class, 'me']);
        Route::get('/mobile/auth/session', [MobilePatientController::class, 'me']);
        Route::get('/mobile/security/sessions', [MobilePatientController::class, 'sessions']);
        Route::delete('/mobile/security/sessions/{id}', [MobilePatientController::class, 'revokeSession'])->whereUuid('id');
        Route::get('/patient/contexts', [MobilePatientController::class, 'contexts']);
        Route::get('/patient/family', [MobilePatientController::class, 'family']);
        Route::get('/patient/hospital-contexts', [MobilePatientController::class, 'hospitalContexts']);
        Route::get('/patient/profile/summary', [MobilePatientController::class, 'profileSummary']);
        Route::get('/patient/digital-id', [MobilePatientController::class, 'digitalId']);
        Route::get('/patient/dashboard', [MobilePatientController::class, 'dashboard']);
        Route::get('/patient/dashboard/preferences', [MobilePatientController::class, 'dashboardPreferences']);
        Route::put('/patient/dashboard/preferences', [MobilePatientController::class, 'updateDashboardPreferences']);
        Route::get('/patient/notification-capabilities', [MobilePatientController::class, 'notificationCapabilities']);
        Route::get('/mobile/devices', [MobilePatientController::class, 'devices']);
        Route::post('/mobile/devices', [MobilePatientController::class, 'registerDevice']);
        Route::delete('/mobile/devices/{id}', [MobilePatientController::class, 'revokeDevice'])->whereUuid('id');
        Route::get('/mobile/patient/identity', [MobilePatientController::class, 'identity']);
        Route::post('/mobile/patient/identity/requests', [MobilePatientController::class, 'createIdentityRequest']);
        Route::get('/mobile/patient/identity/requests/{id}', [MobilePatientController::class, 'identityRequest'])->whereUuid('id');
        Route::get('/mobile/push-subscriptions', [MobilePatientController::class, 'notificationCapabilities']);
        Route::post('/mobile/push-subscriptions', [MobilePatientController::class, 'pushUnavailable']);
        Route::delete('/mobile/push-subscriptions/{id}', [MobilePatientController::class, 'pushUnavailable'])->whereUuid('id');
        Route::get('/patient/hospitals/favorites', [PatientDirectoryController::class, 'favorites']);
        Route::put('/patient/hospitals/favorites/{hospitalId}', [PatientDirectoryController::class, 'setFavorite'])->whereUuid('hospitalId');
        Route::delete('/patient/hospitals/favorites/{hospitalId}', [PatientDirectoryController::class, 'removeFavorite'])->whereUuid('hospitalId');
        Route::get('/patient/hospitals/recent', [PatientDirectoryController::class, 'recent']);
        Route::post('/patient/hospitals/recent', [PatientDirectoryController::class, 'addRecent']);
        Route::delete('/patient/hospitals/recent', [PatientDirectoryController::class, 'clearRecent']);
    });
    foreach (['email/request','email/verify','phone/request','phone/verify','mfa/verify','mfa/enroll','mfa/confirm','mfa/recovery','forgot-password','reset-password','recovery/request'] as $action) {
        Route::post('/mobile/auth/'.$action, [MobilePatientController::class, 'verificationUnavailable']);
    }
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->prefix('patient-portal')->group(function (): void {
        Route::get('/me', [PatientPortalController::class, 'me']);
        Route::get('/identity-status', [PatientPortalController::class, 'identityStatus']);
        Route::post('/identity-recovery', [PatientPortalController::class, 'requestIdentityRecovery']);
        Route::get('/context', [PatientPortalController::class, 'context']);
        Route::get('/preferences', [PatientPortalController::class, 'preferences']);
        Route::patch('/preferences', [PatientPortalController::class, 'updatePreferences']);
    });
    // Phase 43: account-scoped patient settings. The controller resolves the
    // portal account's tenant and never trusts a client-supplied patient id.
    Route::middleware(['web', 'auth:sanctum', 'revoked.session'])->prefix('patient')->group(function (): void {
        Route::post('/search', [PatientSearchController::class, 'search']);
        Route::post('/search/suggestions', [PatientSearchController::class, 'suggestions']);
        Route::get('/search/categories', [PatientSearchController::class, 'categories']);
        Route::get('/search/history', [PatientSearchController::class, 'history']);
        Route::delete('/search/history', [PatientSearchController::class, 'deleteHistory']);
        Route::delete('/search/history/{id}', [PatientSearchController::class, 'deleteHistory'])->whereUuid('id');
        Route::get('/navigation', [PatientSearchController::class, 'navigation']);
        Route::get('/search/preferences', [PatientSearchController::class, 'preferences']);
        Route::patch('/search/preferences', [PatientSearchController::class, 'updatePreferences']);
        Route::get('/settings', [PatientSettingsController::class, 'summary']);
        Route::get('/settings/preferences', [PatientSettingsController::class, 'preferences']);
        Route::patch('/settings/preferences', [PatientSettingsController::class, 'updatePreferences']);
        Route::post('/security/email/change', [PatientSettingsController::class, 'unavailable']);
        Route::post('/security/email/verify', [PatientSettingsController::class, 'unavailable']);
        Route::post('/security/phone/change', [PatientSettingsController::class, 'unavailable']);
        Route::post('/security/phone/verify', [PatientSettingsController::class, 'unavailable']);
        Route::post('/security/password/change', [PatientSettingsController::class, 'changePassword']);
        Route::get('/security/mfa', [AuthController::class, 'mfaStatus']);
        Route::post('/security/mfa/enroll', [PatientSettingsController::class, 'unavailable']);
        Route::post('/security/mfa/confirm', [PatientSettingsController::class, 'unavailable']);
        Route::delete('/security/mfa/{id}', [PatientSettingsController::class, 'unavailable'])->whereUuid('id');
        Route::post('/security/recovery-codes/regenerate', [PatientSettingsController::class, 'unavailable']);
        Route::get('/security/sessions', [PatientSettingsController::class, 'sessions']);
        Route::delete('/security/sessions/{reference}', [PatientSettingsController::class, 'revokeSession'])->whereUuid('reference');
        Route::post('/security/sessions/revoke-others', [PatientSettingsController::class, 'revokeOthers']);
        Route::get('/security/devices', [PatientSettingsController::class, 'devices']);
        Route::delete('/security/devices/{id}', [PatientSettingsController::class, 'revokeDevice'])->whereUuid('id');
        Route::get('/security/activity', [PatientSettingsController::class, 'activity']);
        Route::get('/privacy/summary', [PatientSettingsController::class, 'privacySummary']);
        Route::get('/privacy/access-history', [PatientSettingsController::class, 'accessHistory']);
        Route::get('/privacy/requests', [PatientSettingsController::class, 'requests']);
        Route::post('/privacy/requests', [PatientSettingsController::class, 'createRequest']);
        Route::get('/privacy/exports', [PatientSettingsController::class, 'exports']);
        Route::post('/privacy/exports', [PatientSettingsController::class, 'createExport']);
        Route::post('/privacy/sharing/{id}/revoke', [PatientSettingsController::class, 'revokeSharing'])->whereUuid('id');
        Route::post('/account/deactivation-request', [PatientSettingsController::class, 'createRequest'])->defaults('request_type', 'account_deactivation');
    });
    foreach (['hospitals','hospitals/{slug}','branches','departments','specialties','services','doctors','doctors/{slug}','appointment-availability','health-education','help-center'] as $resource) {
        Route::get('/public/'.$resource, [PatientPortalController::class, 'publicIndex'])->defaults('resource',$resource);
    }
    foreach (['pages/{slug}','navigation','banners','news','announcements','health-education','faq','knowledge-base','sitemap'] as $resource) {
        Route::get('/public/'.$resource, [CommunicationsController::class, 'publicIndex'])->defaults('resource',$resource);
    }
    Route::middleware(['auth:sanctum', 'revoked.session', 'tenant.context'])->group(function () {
        // Phase 34 patient queue and released health-record boundaries. These
        // explicit routes must precede the generic patient foundation routes.
        Route::get('/patient/appointments/{id}/check-in/eligibility', [PatientQueueController::class, 'eligibility'])->whereUuid('id');
        Route::post('/patient/appointments/{id}/check-ins', [PatientQueueController::class, 'requestCheckIn'])->whereUuid('id');
        Route::get('/patient/appointments/{id}/check-in', [PatientQueueController::class, 'checkIn'])->whereUuid('id');
        Route::get('/patient/appointments/{id}/qr', [PatientQueueController::class, 'qr'])->whereUuid('id');
        Route::post('/patient/appointments/{id}/qr/refresh', [PatientQueueController::class, 'refreshQr'])->whereUuid('id');
        Route::get('/patient/queue/active', [PatientQueueController::class, 'active']);
        Route::get('/patient/queue-history', [PatientQueueController::class, 'history']);
        Route::get('/patient/queue/{id}', [PatientQueueController::class, 'details'])->whereUuid('id');
        Route::get('/patient/queue/{id}/status', [PatientQueueController::class, 'status'])->whereUuid('id');
        Route::get('/patient/queue/{id}/history', [PatientQueueController::class, 'history'])->whereUuid('id');

        Route::post('/hospital/appointment-qr/verify', [HospitalQueueController::class, 'verifyQr']);
        Route::post('/hospital/check-ins/{id}/approve', [HospitalQueueController::class, 'approveCheckIn'])->whereUuid('id');
        Route::post('/hospital/check-ins/{id}/reject', [HospitalQueueController::class, 'rejectCheckIn'])->whereUuid('id');
        Route::post('/hospital/opd/queue/walk-ins', [HospitalQueueController::class, 'walkIn']);
        foreach (['call', 'recall', 'miss', 'requeue'] as $queueAction) {
            Route::post('/hospital/opd/queue/{id}/'.$queueAction, [HospitalQueueController::class, 'transition'])->defaults('action', $queueAction)->whereUuid('id');
        }
        Route::post('/hospital/opd/queue/{id}/transfer', [HospitalQueueController::class, 'transfer'])->whereUuid('id');

        Route::get('/patient/health-records/overview', [PatientHealthRecordController::class, 'overview']);
        Route::get('/patient/health-records/timeline', [PatientHealthRecordController::class, 'timeline']);
        Route::get('/patient/health-records/opd', [PatientHealthRecordController::class, 'opd']);
        Route::get('/patient/health-records/opd/{id}', [PatientHealthRecordController::class, 'opdDetails'])->whereUuid('id');
        Route::get('/patient/health-records/ipd', [PatientHealthRecordController::class, 'ipd']);
        Route::get('/patient/health-records/ipd/{id}', [PatientHealthRecordController::class, 'ipdDetails'])->whereUuid('id');
        Route::get('/patient/health-records/discharge/{id}', [PatientHealthRecordController::class, 'discharge'])->whereUuid('id');
        Route::get('/patient/health-records/consultations/{id}', [PatientHealthRecordController::class, 'consultations'])->whereUuid('id');
        foreach (['diagnoses', 'problems', 'allergies', 'chronic-conditions', 'treatments', 'immunizations', 'procedures'] as $recordResource) {
            Route::get('/patient/health-records/'.$recordResource, [PatientHealthRecordController::class, 'collection'])->defaults('resource', $recordResource);
        }
        Route::get('/patient/health-records/documents', [PatientHealthRecordController::class, 'documents']);
        Route::get('/patient/health-records/documents/{id}', [PatientHealthRecordController::class, 'document'])->whereUuid('id');
        Route::get('/patient/health-records/documents/{id}/preview', [PatientHealthRecordController::class, 'documentBinary'])->whereUuid('id');
        Route::get('/patient/health-records/documents/{id}/download', [PatientHealthRecordController::class, 'documentBinary'])->whereUuid('id');
        Route::post('/patient/health-records/exports', [PatientHealthRecordController::class, 'createExport']);
        Route::get('/patient/health-records/exports/{id}', [PatientHealthRecordController::class, 'export'])->whereUuid('id');
        Route::post('/patient/health-records/correction-requests', [PatientHealthRecordController::class, 'createCorrectionRequest']);
        Route::get('/patient/health-records/correction-requests', [PatientHealthRecordController::class, 'correctionRequests']);

        // Phase 35: patient-facing medication and laboratory views. These
        // routes are read/reported workflows only and require explicit
        // patient identity plus clinical_record_releases.
        Route::get('/patient/medications/overview', [PatientMedicationController::class, 'overview']);
        Route::get('/patient/medications/current', [PatientMedicationController::class, 'current']);
        Route::get('/patient/medications/{id}', [PatientMedicationController::class, 'details'])->whereUuid('id');
        Route::get('/patient/medications/schedule', [PatientMedicationController::class, 'schedule']);
        Route::get('/patient/medications/reminder-preferences', [PatientMedicationController::class, 'reminderPreferences']);
        Route::put('/patient/medications/reminder-preferences', [PatientMedicationController::class, 'updateReminderPreferences']);
        Route::get('/patient/medications/log', [PatientMedicationController::class, 'logs']);
        Route::post('/patient/medications/log', [PatientMedicationController::class, 'createLog']);
        Route::post('/patient/medications/log/{id}/corrections', [PatientMedicationController::class, 'correction'])->whereUuid('id');
        Route::get('/patient/medications/adherence', [PatientMedicationController::class, 'adherence']);
        Route::get('/patient/medications/refills', [PatientMedicationController::class, 'refills']);
        Route::get('/patient/medications/refills/{id}', [PatientMedicationController::class, 'refillDetails'])->whereUuid('id');
        Route::get('/patient/prescriptions', [PatientMedicationController::class, 'prescriptions']);
        Route::get('/patient/prescriptions/history', [PatientMedicationController::class, 'prescriptionHistory']);
        Route::get('/patient/prescriptions/{id}', [PatientMedicationController::class, 'details'])->whereUuid('id');
        Route::get('/patient/prescriptions/{id}/refill-eligibility', [PatientMedicationController::class, 'refillEligibility'])->whereUuid('id');
        Route::post('/patient/prescriptions/{id}/refill-requests', [PatientMedicationController::class, 'createRefillRequest'])->whereUuid('id');
        Route::get('/patient/prescriptions/{id}/document', [PatientMedicationController::class, 'document'])->whereUuid('id');
        Route::get('/patient/prescriptions/{id}/download', [PatientMedicationController::class, 'document'])->whereUuid('id');
        Route::get('/patient/prescriptions/{id}/qr', [PatientMedicationController::class, 'qr'])->whereUuid('id');
        Route::get('/patient/pharmacy/orders', [PatientMedicationController::class, 'pharmacyOrders']);
        Route::get('/patient/pharmacy/orders/{id}', [PatientMedicationController::class, 'pharmacyOrderDetails'])->whereUuid('id');

        Route::get('/patient/laboratory/overview', [PatientLaboratoryController::class, 'overview']);
        Route::get('/patient/laboratory/orders', [PatientLaboratoryController::class, 'orders']);
        Route::get('/patient/laboratory/orders/{id}', [PatientLaboratoryController::class, 'orderDetails'])->whereUuid('id');
        Route::get('/patient/laboratory/orders/{id}/tracking', [PatientLaboratoryController::class, 'tracking'])->whereUuid('id');
        Route::get('/patient/laboratory/results', [PatientLaboratoryController::class, 'results']);
        Route::get('/patient/laboratory/results/{id}', [PatientLaboratoryController::class, 'resultDetails'])->whereUuid('id');
        Route::get('/patient/laboratory/history', [PatientLaboratoryController::class, 'history']);
        Route::get('/patient/laboratory/trends', [PatientLaboratoryController::class, 'trends']);
        Route::get('/patient/laboratory/trends/{testId}', [PatientLaboratoryController::class, 'trendDetails'])->whereUuid('testId');
        Route::get('/patient/laboratory/reports', [PatientLaboratoryController::class, 'reports']);
        Route::get('/patient/laboratory/reports/{id}', [PatientLaboratoryController::class, 'reportDetails'])->whereUuid('id');
        Route::get('/patient/laboratory/reports/{id}/preview', [PatientLaboratoryController::class, 'reportBinary'])->whereUuid('id');
        Route::get('/patient/laboratory/reports/{id}/download', [PatientLaboratoryController::class, 'reportBinary'])->whereUuid('id');
        Route::get('/patient/laboratory/reports/{id}/qr', [PatientLaboratoryController::class, 'reportQr'])->whereUuid('id');

        // Phase 36: patient radiology/RIS/PACS boundary. Report release and
        // image grants are evaluated separately; no generic PACS proxy is
        // exposed to patient accounts.
        Route::get('/patient/radiology/overview', [PatientRadiologyController::class, 'overview']);
        Route::get('/patient/radiology/orders', [PatientRadiologyController::class, 'orders']);
        Route::get('/patient/radiology/orders/{id}', [PatientRadiologyController::class, 'orderDetails'])->whereUuid('id');
        Route::get('/patient/radiology/orders/{id}/instructions', [PatientRadiologyController::class, 'instructions'])->whereUuid('id');
        Route::get('/patient/radiology/orders/{id}/tracking', [PatientRadiologyController::class, 'tracking'])->whereUuid('id');
        Route::get('/patient/radiology/appointments', [PatientRadiologyController::class, 'appointments']);
        Route::get('/patient/radiology/studies', [PatientRadiologyController::class, 'studies']);
        Route::get('/patient/radiology/studies/{id}', [PatientRadiologyController::class, 'studyDetails'])->whereUuid('id');
        Route::get('/patient/radiology/studies/{id}/series', [PatientRadiologyController::class, 'series'])->whereUuid('id');
        Route::post('/patient/radiology/studies/{id}/viewer-sessions', [PatientRadiologyController::class, 'viewerSession'])->whereUuid('id');
        Route::get('/patient/radiology/studies/{id}/metadata', [PatientRadiologyController::class, 'studyMetadata'])->whereUuid('id');
        Route::get('/patient/radiology/studies/{id}/series/{seriesId}/instances', [PatientRadiologyController::class, 'instances'])->whereUuid('id')->whereUuid('seriesId');
        Route::get('/patient/radiology/studies/{id}/series/{seriesId}/instances/{instanceId}/frames/{frame}', [PatientRadiologyController::class, 'frame'])->whereUuid('id')->whereUuid('seriesId')->whereUuid('instanceId');
        Route::get('/patient/radiology/reports', [PatientRadiologyController::class, 'reports']);
        Route::get('/patient/radiology/reports/{id}', [PatientRadiologyController::class, 'reportDetails'])->whereUuid('id');
        Route::get('/patient/radiology/reports/{id}/preview', [PatientRadiologyController::class, 'reportBinary'])->whereUuid('id');
        Route::get('/patient/radiology/reports/{id}/download', [PatientRadiologyController::class, 'reportBinary'])->whereUuid('id');
        Route::get('/patient/radiology/reports/{id}/qr', [PatientRadiologyController::class, 'reportQr'])->whereUuid('id');

        // Phase 37: patient-facing admission/IPD boundary. Canonical Phase 12
        // admission, bed, care, discharge and billing records remain read-only.
        Route::get('/patient/admissions/overview', [PatientAdmissionController::class, 'overview']);
        Route::get('/patient/admissions/current', [PatientAdmissionController::class, 'current']);
        Route::get('/patient/admissions/history', [PatientAdmissionController::class, 'history']);
        Route::get('/patient/admissions/{id}', [PatientAdmissionController::class, 'details'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/location', [PatientAdmissionController::class, 'location'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/care-team', [PatientAdmissionController::class, 'careTeam'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/care-summary', [PatientAdmissionController::class, 'careSummary'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/care-plan', [PatientAdmissionController::class, 'carePlan'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/medications', [PatientAdmissionController::class, 'medications'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/meals', [PatientAdmissionController::class, 'mealRequests'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/services', [PatientAdmissionController::class, 'serviceRequests'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/visitors', [PatientAdmissionController::class, 'visitorInformation'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/guidelines', [PatientAdmissionController::class, 'visitorInformation'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/transfers', [PatientAdmissionController::class, 'transfers'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge', [PatientAdmissionController::class, 'discharge'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge-plan', [PatientAdmissionController::class, 'discharge'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge-summary', [PatientAdmissionController::class, 'dischargeSummary'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge-medications', [PatientAdmissionController::class, 'dischargeMedications'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge-document', [PatientAdmissionController::class, 'dischargeDocument'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/discharge-document/download', [PatientAdmissionController::class, 'dischargeDocument'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/follow-up', [PatientAdmissionController::class, 'followUp'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/billing', [PatientAdmissionController::class, 'billing'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/service-requests', [PatientAdmissionController::class, 'serviceRequests'])->whereUuid('id');
        Route::post('/patient/admissions/{id}/service-requests', [PatientAdmissionController::class, 'createServiceRequest'])->whereUuid('id');
        Route::get('/patient/admissions/{id}/meal-requests', [PatientAdmissionController::class, 'mealRequests'])->whereUuid('id');
        Route::post('/patient/admissions/{id}/meal-requests', [PatientAdmissionController::class, 'createMealRequest'])->whereUuid('id');

        // Phase 38: patient billing/payment/insurance read boundary. Payment
        // creation remains disabled until an official verified provider exists.
        Route::get('/patient/billing/summary', [PatientBillingController::class, 'summary']);
        Route::get('/patient/billing/invoices', [PatientBillingController::class, 'invoices']);
        Route::get('/patient/billing/invoices/{id}', [PatientBillingController::class, 'invoice'])->whereUuid('id');
        Route::get('/patient/billing/invoices/{id}/pdf', [PatientBillingController::class, 'document'])->whereUuid('id');
        Route::get('/patient/billing/outstanding', [PatientBillingController::class, 'invoices']);
        Route::get('/patient/billing/payment-methods', [PatientBillingController::class, 'paymentMethods']);
        Route::post('/patient/billing/payment-intents', [PatientBillingController::class, 'paymentIntent']);
        Route::get('/patient/billing/payments', [PatientBillingController::class, 'payments']);
        Route::get('/patient/billing/payments/{id}', [PatientBillingController::class, 'paymentDetails'])->whereUuid('id');
        Route::get('/patient/billing/deposits', [PatientBillingController::class, 'deposits']);
        Route::get('/patient/billing/receipts', [PatientBillingController::class, 'receipts']);
        Route::get('/patient/billing/receipts/{id}', [PatientBillingController::class, 'receiptDetails'])->whereUuid('id');
        Route::get('/patient/billing/receipts/{id}/pdf', [PatientBillingController::class, 'receiptDocument'])->whereUuid('id');
        Route::get('/patient/billing/insurance', [PatientBillingController::class, 'insurance']);
        Route::get('/patient/billing/insurance/claims', [PatientBillingController::class, 'insurance']);
        Route::get('/patient/billing/refunds', [PatientBillingController::class, 'refunds']);
        Route::post('/patient/billing/refunds', [PatientBillingController::class, 'refundRequest']);

        // Phase 39: patient notification, messaging and announcement boundary.
        Route::get('/patient/notifications', [PatientCommunicationsController::class, 'notifications']);
        Route::get('/patient/notifications/unread-count', [PatientCommunicationsController::class, 'unreadCount']);
        Route::post('/patient/notifications/mark-all-read', [PatientCommunicationsController::class, 'action'])->defaults('action','mark-all-read')->defaults('id','all');
        Route::get('/patient/notifications/{id}', [PatientCommunicationsController::class, 'notification'])->whereUuid('id');
        Route::post('/patient/notifications/{id}/read', [PatientCommunicationsController::class, 'action'])->defaults('action','read')->whereUuid('id');
        Route::post('/patient/notifications/{id}/unread', [PatientCommunicationsController::class, 'action'])->defaults('action','unread')->whereUuid('id');
        Route::post('/patient/notifications/{id}/archive', [PatientCommunicationsController::class, 'action'])->defaults('action','archive')->whereUuid('id');
        Route::get('/patient/notification-preferences', [PatientCommunicationsController::class, 'preferences']);
        Route::put('/patient/notification-preferences', [PatientCommunicationsController::class, 'updatePreferences']);
        Route::get('/patient/conversations', [PatientCommunicationsController::class, 'conversations']);
        Route::post('/patient/conversations', [PatientCommunicationsController::class, 'createConversation']);
        Route::get('/patient/conversations/{id}', [PatientCommunicationsController::class, 'conversation'])->whereUuid('id');
        Route::get('/patient/conversations/{id}/messages', [PatientCommunicationsController::class, 'conversation'])->whereUuid('id');
        Route::post('/patient/conversations/{id}/messages', [PatientCommunicationsController::class, 'sendMessage'])->whereUuid('id');
        Route::post('/patient/conversations/{id}/read', [PatientCommunicationsController::class, 'conversation'])->whereUuid('id');
        Route::get('/patient/announcements', [PatientCommunicationsController::class, 'announcements']);

        // Phase 40: patient telemedicine boundary. Appointment, identity,
        // consent and clinical release checks are server-side. Room access is
        // disabled until an approved media provider is configured.
        Route::get('/patient/telemedicine/dashboard', [PatientTelemedicineController::class, 'dashboard']);
        Route::get('/patient/telemedicine/doctors', [PatientTelemedicineController::class, 'doctors']);
        Route::get('/patient/telemedicine/appointments', [PatientTelemedicineController::class, 'appointments']);
        Route::get('/patient/telemedicine/appointments/{id}', [PatientTelemedicineController::class, 'appointmentDetails'])->whereUuid('id');
        Route::post('/patient/telemedicine/appointments/{id}/check-in', [PatientTelemedicineController::class, 'checkIn'])->whereUuid('id');
        Route::get('/patient/telemedicine/appointments/{id}/consent', [PatientTelemedicineController::class, 'consent'])->whereUuid('id');
        Route::post('/patient/telemedicine/appointments/{id}/consent', [PatientTelemedicineController::class, 'recordConsent'])->whereUuid('id');
        Route::get('/patient/telemedicine/appointments/{id}/waiting-room', [PatientTelemedicineController::class, 'waitingRoom'])->whereUuid('id');
        Route::post('/patient/telemedicine/sessions/{id}/join', [PatientTelemedicineController::class, 'joinSession'])->whereUuid('id');
        Route::post('/patient/telemedicine/sessions/{id}/leave', [PatientTelemedicineController::class, 'leaveSession'])->whereUuid('id');
        Route::get('/patient/telemedicine/consultations/{id}/summary', [PatientTelemedicineController::class, 'summary'])->whereUuid('id');
        Route::get('/patient/telemedicine/consultations/{id}/documents', [PatientTelemedicineController::class, 'documents'])->whereUuid('id');

        // Phase 41: patient-owned health measurements, journal and sharing.
        Route::get('/patient/health/summary', [PatientHealthController::class, 'summary']);
        Route::get('/patient/health/measurements', [PatientHealthController::class, 'measurements']);
        Route::post('/patient/health/measurements', [PatientHealthController::class, 'storeMeasurement']);
        Route::get('/patient/health/measurements/{id}', [PatientHealthController::class, 'measurement'])->whereUuid('id');
        Route::patch('/patient/health/measurements/{id}', [PatientHealthController::class, 'correctMeasurement'])->whereUuid('id');
        Route::get('/patient/health/trends', [PatientHealthController::class, 'trends']);
        Route::get('/patient/health/journal', [PatientHealthController::class, 'journal']);
        Route::post('/patient/health/journal', [PatientHealthController::class, 'storeJournal']);
        Route::get('/patient/health/journal/{id}', [PatientHealthController::class, 'journalDetails'])->whereUuid('id');
        Route::patch('/patient/health/journal/{id}', [PatientHealthController::class, 'journalUpdate'])->whereUuid('id');
        Route::get('/patient/health/symptoms', [PatientHealthController::class, 'symptoms']);
        Route::post('/patient/health/symptoms', [PatientHealthController::class, 'storeSymptom']);
        Route::get('/patient/health/conditions', [PatientHealthController::class, 'conditions']);
        Route::get('/patient/health/goals', [PatientHealthController::class, 'goals']);
        Route::get('/patient/health/adherence', [PatientHealthController::class, 'adherence']);
        Route::get('/patient/health/preventive-care', [PatientHealthController::class, 'preventiveCare']);
        Route::get('/patient/health/sharing', [PatientHealthController::class, 'sharing']);
        Route::post('/patient/health/sharing', [PatientHealthController::class, 'createSharing']);
        Route::post('/patient/health/sharing/{id}/revoke', [PatientHealthController::class, 'revokeSharing'])->whereUuid('id');
        Route::get('/patient/health/devices', [PatientHealthController::class, 'devices']);
        Route::post('/patient/health/devices/connect', [PatientHealthController::class, 'connectDevice']);
        Route::post('/patient/health/devices/{id}/sync', [PatientHealthController::class, 'deviceAction'])->defaults('action','sync')->whereUuid('id');
        Route::post('/patient/health/devices/{id}/disconnect', [PatientHealthController::class, 'deviceAction'])->defaults('action','disconnect')->whereUuid('id');
        Route::post('/patient/health/review-requests', [PatientHealthController::class, 'reviewRequest']);

        // Phase 42: patient support, help content, feedback and complaints.
        Route::get('/patient/support/summary', [PatientSupportController::class, 'summary']);
        Route::get('/patient/support/categories', [PatientSupportController::class, 'categories']);
        Route::get('/patient/support/tickets', [PatientSupportController::class, 'tickets']);
        Route::post('/patient/support/tickets', [PatientSupportController::class, 'createTicket']);
        Route::get('/patient/support/tickets/{id}', [PatientSupportController::class, 'showTicket'])->whereUuid('id');
        Route::get('/patient/support/tickets/{id}/messages', [PatientSupportController::class, 'showTicket'])->whereUuid('id');
        Route::post('/patient/support/tickets/{id}/messages', [PatientSupportController::class, 'message'])->whereUuid('id');
        Route::post('/patient/support/tickets/{id}/attachments', [PatientSupportController::class, 'unsupportedMutation'])->whereUuid('id');
        Route::get('/patient/support/attachments/{id}', [PatientSupportController::class, 'unsupportedMutation'])->whereUuid('id');
        Route::post('/patient/support/tickets/{id}/close', [PatientSupportController::class, 'transition'])->defaults('action','close')->whereUuid('id');
        Route::post('/patient/support/tickets/{id}/reopen', [PatientSupportController::class, 'transition'])->defaults('action','reopen')->whereUuid('id');
        Route::get('/patient/support/help-articles', [PatientSupportController::class, 'helpArticles']);
        Route::get('/patient/support/help-articles/{slug}', [PatientSupportController::class, 'helpArticle']);
        Route::get('/patient/support/faqs', [PatientSupportController::class, 'faqs']);
        Route::get('/patient/support/feedback', [PatientSupportController::class, 'feedback']);
        Route::post('/patient/support/feedback', [PatientSupportController::class, 'createFeedback']);
        Route::get('/patient/support/complaints', [PatientSupportController::class, 'complaints']);
        Route::post('/patient/support/complaints', [PatientSupportController::class, 'createComplaint']);
        Route::get('/patient/support/complaints/{id}', [PatientSupportController::class, 'complaint'])->whereUuid('id');
        Route::post('/patient/support/complaints/{id}/messages', [PatientSupportController::class, 'unsupportedMutation'])->whereUuid('id');
        Route::get('/patient/support/surveys', [PatientSupportController::class, 'surveys']);

        Route::post('/files', [StoredFileController::class, 'store']);
        Route::get('/files/{id}/download', [StoredFileController::class, 'download'])->whereUuid('id');
        Route::get('/files/{id}/preview', [StoredFileController::class, 'preview'])->whereUuid('id');
        Route::get('/security/overview', [SecurityController::class, 'overview']);
        Route::get('/security/events', [SecurityController::class, 'events']);
        Route::get('/security/policies', [SecurityController::class, 'policies']);
        Route::get('/users', fn()=>response()->json(['success'=>true,'data'=>[],'meta'=>['pagination'=>['page'=>1,'per_page'=>25,'total'=>0]]]));
        Route::get('/roles', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/permissions', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/workspace/overview', [WorkspaceController::class, 'overview']);
        Route::get('/workspace/tasks', [WorkspaceController::class, 'tasks']);
        Route::get('/workspace/schedule', [WorkspaceController::class, 'schedule']);
        Route::get('/workspace/activity', [WorkspaceController::class, 'activity']);
        Route::patch('/workspace/tasks/{id}', [WorkspaceController::class, 'updateTask'])->whereUuid('id');
        foreach (['organizations','hospitals','branches','departments','specialties','services','staff-assignments','staff-transfers','operating-hours','holidays','licenses','documents','numbering-sequences'] as $resource) {
            Route::get('/'.$resource, [OrganizationController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [OrganizationController::class, 'store'])->defaults('resource', $resource);
            Route::get('/'.$resource.'/{id}', [OrganizationController::class, 'show'])->defaults('resource', $resource);
        }
        Route::get('/patients', [PatientController::class, 'index']);
        Route::get('/patients/search', [PatientController::class, 'search']);
        Route::post('/patients', [PatientController::class, 'store']);
        Route::post('/patients/temporary-registration', [PatientController::class, 'temporaryRegistration']);
        Route::patch('/patients/{id}', [PatientController::class, 'update'])->whereUuid('id');
        Route::get('/patients/{id}', [PatientController::class, 'show'])->whereUuid('id');
        Route::get('/patients/{id}/identifiers', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/contacts', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/relationships', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/consents', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/history', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::post('/patients/duplicate-check', fn()=>response()->json(['success'=>true,'data'=>['candidates'=>[]]]));
        Route::get('/patient-duplicates', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patient-merges', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/registration-dashboard', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/appointments', [AppointmentController::class, 'index']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
        Route::patch('/appointments/{id}', [AppointmentController::class, 'update'])->whereUuid('id');
        Route::get('/appointments/{id}', [AppointmentController::class, 'show'])->whereUuid('id');
        Route::post('/appointments/{id}/confirm', fn ($request, $id) => app(AppointmentController::class)->transition($request, $id, 'confirmed'))->whereUuid('id');
        Route::post('/appointments/{id}/cancel', fn ($request, $id) => app(AppointmentController::class)->transition($request, $id, 'cancelled'))->whereUuid('id');
        Route::post('/appointments/{id}/check-in', fn ($request, $id) => app(AppointmentController::class)->transition($request, $id, 'checked_in'))->whereUuid('id');
        foreach (['practitioners','credential-reviews','practitioner-schedules','practitioner-leaves','schedule-exceptions','consultation-rooms','appointment-slots','appointment-waitlists','queues'] as $resource) {
            Route::get('/'.$resource, [SchedulingController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [SchedulingController::class, 'store'])->defaults('resource', $resource);
            Route::get('/'.$resource.'/{id}', [SchedulingController::class, 'show'])->defaults('resource', $resource);
        }
        Route::get('/appointment-calendar', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/public/practitioners', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/public/appointment-availability', fn()=>response()->json(['success'=>true,'data'=>['slots'=>[]]]));
        Route::get('/queues/{id}/entries', [SchedulingController::class, 'queueEntries'])->whereUuid('id');
        Route::post('/queues/{id}/entries', [SchedulingController::class, 'issueEntry'])->whereUuid('id');
        Route::post('/queues/{id}/call-next', [SchedulingController::class, 'callNext'])->whereUuid('id');
        Route::get('/encounters', [ClinicalController::class, 'index'])->defaults('resource','encounters');
        Route::post('/encounters', [ClinicalController::class, 'store'])->defaults('resource','encounters');
        Route::get('/encounters/{id}', [ClinicalController::class, 'show']);
        foreach (['nursing-assessments','vital-signs','observations','chief-complaints','present-illness','physical-examinations','clinical-assessments','diagnoses','clinical-notes','orders','treatment-plans','referrals','follow-ups','documents','clinical-orders','clinical-access-events'] as $resource) {
            Route::get('/encounters/{id}/'.$resource, [ClinicalController::class, 'nestedIndex'])->defaults('resource', $resource);
            Route::post('/encounters/{id}/'.$resource, [ClinicalController::class, 'nestedStore'])->defaults('resource', $resource);
        }
        Route::get('/diagnosis-catalog', [ClinicalController::class, 'index'])->defaults('resource','diagnosis-catalog');
        Route::get('/diagnosis-catalog/search', [ClinicalController::class, 'index'])->defaults('resource','diagnosis-catalog');
        Route::get('/patient-portal/encounters', [ClinicalController::class, 'index'])->defaults('resource','patient-portal-encounters');
        foreach (['verify-identity','assign','start-assessment','ready-for-consultation','start-consultation','await-results','request-review','close','reopen','cancel','entered-in-error'] as $action) {
            Route::post('/encounters/{id}/'.$action, [ClinicalController::class, 'transition'])->defaults('resource','encounter')->defaults('action',$action);
        }
        Route::post('/clinical-notes/{id}/sign', [ClinicalController::class, 'transition'])->defaults('resource','clinical-note')->defaults('action','sign');
        Route::post('/clinical-notes/{id}/amend', [ClinicalController::class, 'transition'])->defaults('resource','clinical-note')->defaults('action','amend');
        foreach (['ehr/patients','clinical-problems','chronic-registries','clinical-tasks','pending-results','clinical-alerts','clinical-alert-rules','clinical-confidentiality-policies','clinical-record-sharing-requests','fhir-mappings','fhir-exports','clinical-data-quality/overview'] as $resource) {
            Route::get('/'.$resource, [EhrController::class, 'index'])->defaults('resource', $resource);
        }
        foreach (['overview','timeline','health-summary','encounters','care-team','clinical-tasks','pending-results'] as $resource) {
            Route::get('/ehr/patients/{id}/'.$resource, [EhrController::class, 'nestedIndex'])->defaults('resource', $resource);
        }
        Route::get('/patients/{id}/problems', [EhrController::class, 'nestedIndex'])->defaults('resource','problems');
        Route::get('/patients/{id}/immunizations', [EhrController::class, 'nestedIndex'])->defaults('resource','immunizations');
        Route::get('/patients/{id}/surgical-history', [EhrController::class, 'nestedIndex'])->defaults('resource','surgical-history');
        Route::get('/patients/{id}/clinical-documents', [EhrController::class, 'nestedIndex'])->defaults('resource','clinical-documents');
        Route::get('/patients/{id}/clinical-notes', [EhrController::class, 'nestedIndex'])->defaults('resource','clinical-notes');
        Route::post('/patients/{id}/problems', [EhrController::class, 'nestedStore'])->defaults('resource','problems');
        Route::post('/patients/{id}/immunizations', [EhrController::class, 'nestedStore'])->defaults('resource','immunizations');
        Route::get('/clinical-records/{type}/{id}/provenance', [EhrController::class, 'show'])->defaults('resource','provenance');
        Route::get('/clinical-records/{type}/{id}/access-history', [EhrController::class, 'show'])->defaults('resource','access-history');
        Route::post('/fhir-exports', [EhrController::class, 'store'])->defaults('resource','fhir-exports');
        foreach (['health-record','health-summary','clinical-timeline','diagnoses','allergies','medications','immunizations','clinical-documents','consents'] as $resource) {
            Route::get('/patient-portal/'.$resource, [EhrController::class, 'index'])->defaults('resource','patient-portal-'.$resource);
        }
        foreach (['medications','medication-generics','medication-brands','medication-ingredients','medication-classifications','medication-manufacturers','medication-dosage-forms','medication-routes','medication-units','medication-catalog-imports','formularies','non-formulary-requests','prescriptions','prescription-templates','medication-safety-alerts','medication-safety-rules','medication-knowledge-sources','pharmacist-reviews','dispensings','medication-returns','pharmacies','pharmacy-counters','pharmacy-stock','medication-batches','pharmacy-stock-ledger','pharmacy-stock-receipts','pharmacy-stock-transfers','pharmacy-stock-adjustments','pharmacy-stock-counts','pharmacy-stock-reconciliations','medication-recalls','medication-quarantines','medication-disposals','pharmacy/low-stock','pharmacy/near-expiry','pharmacy/expired-stock','pharmacy/dashboard','pharmacy/reports/dispensing','pharmacy/reports/consumption','pharmacy/reports/stock-balance','pharmacy/reports/stock-valuation','pharmacy/reports/expiry','pharmacy/reports/controlled-medications','pharmacy/reports/medication-safety','pharmacy/reports/recalls','patient-portal/prescriptions','patient-portal/medication-history','patient-portal/dispensings','patient-portal/medication-instructions'] as $resource) {
            Route::get('/'.$resource, [MedicationController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [MedicationController::class, 'store'])->defaults('resource', $resource);
        }
        Route::get('/medications/{id}', [MedicationController::class, 'show'])->defaults('resource','medications');
        Route::get('/prescriptions/{id}', [MedicationController::class, 'show'])->defaults('resource','prescriptions');
        Route::get('/dispensings/{id}', [MedicationController::class, 'show'])->defaults('resource','dispensings');
        Route::get('/medication-batches/{id}', [MedicationController::class, 'show'])->defaults('resource','medication-batches');
        foreach (['validate','sign','amend','cancel','safety-assessment','pharmacist-review','reserve-stock','prepare','verify','handover','reverse','review','approve','reject','activate','complete','release','post','dispatch','receive','submit','reconcile'] as $action) {
            Route::post('/prescriptions/{id}/'.$action, [MedicationController::class, 'action'])->defaults('resource','prescriptions');
            Route::post('/dispensings/{id}/'.$action, [MedicationController::class, 'action'])->defaults('resource','dispensings');
        }
        Route::get('/pharmacy/review-queue', [MedicationController::class, 'index'])->defaults('resource','pharmacy review queue');
        Route::get('/pharmacy/dispensing-queue', [MedicationController::class, 'index'])->defaults('resource','pharmacy dispensing queue');
        Route::get('/pharmacy/stock-ledger', [MedicationController::class, 'index'])->defaults('resource','pharmacy stock ledger');
        foreach (['laboratories','laboratory-sections','laboratory-workstations','laboratory-staff','laboratory-competencies','laboratory-tests','laboratory-test-categories','laboratory-panels','laboratory-terminology-mappings','laboratory-catalog-imports','laboratory-price-lists','laboratory-orders','laboratory-accessions','specimen-types','specimen-containers','specimens','specimen-transports','laboratory/worklists','laboratory-test-executions','laboratory-referral-requests','laboratory-instruments','laboratory-instrument-messages','laboratory-results','laboratory-reference-intervals','laboratory-critical-policies','laboratory-critical-events','laboratory-delta-reviews','laboratory-qc-materials','laboratory-qc-runs','laboratory-quality-holds','laboratory-calibrations','laboratory-nonconformities','laboratory-reagents','laboratory-reagent-lots','laboratory-reagent-stock','laboratory-reagent-consumptions','laboratory-equipment','laboratory-diagnostic-reports','laboratory/pending-results','laboratory/dashboard','laboratory/reports/turnaround-time','laboratory/reports/test-volume','laboratory/reports/specimen-rejections','laboratory/reports/critical-results','laboratory/reports/quality-control','patient-portal/laboratory-orders','patient-portal/laboratory-results'] as $resource) {
            Route::get('/'.$resource, [LaboratoryController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [LaboratoryController::class, 'store'])->defaults('resource', $resource);
        }
        foreach (['laboratories','laboratory-tests','laboratory-orders','laboratory-accessions','specimens','laboratory-test-executions','laboratory-results','laboratory-instruments','laboratory-critical-events','laboratory-diagnostic-reports'] as $resource) {
            Route::get('/'.$resource.'/{id}', [LaboratoryController::class, 'show'])->defaults('resource', $resource);
        }
        foreach (['sign','accept','amend','cancel','verify-identity','collect','labels','reprint','aliquots','dispatch','receive','reject','recollect','quarantine','store','retrieve','disposal-request','assign','start','hold','repeat','complete','reprocess','submit','verify','approve','invalidate','acknowledge','escalate','review','release','publish','archive'] as $action) {
            Route::post('/laboratory-orders/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','laboratory-orders')->defaults('action',$action);
            Route::post('/specimens/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','specimens')->defaults('action',$action);
            Route::post('/laboratory-test-executions/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','laboratory-test-executions')->defaults('action',$action);
            Route::post('/laboratory-results/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','laboratory-results')->defaults('action',$action);
            Route::post('/laboratory-critical-events/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','laboratory-critical-events')->defaults('action',$action);
            Route::post('/laboratory-diagnostic-reports/{id}/'.$action, [LaboratoryController::class, 'action'])->defaults('resource','laboratory-diagnostic-reports')->defaults('action',$action);
        }
        Route::get('/laboratory/collection-queue', [LaboratoryController::class, 'index'])->defaults('resource','laboratory collection queue');
        Route::get('/laboratory/worklists', [LaboratoryController::class, 'index'])->defaults('resource','laboratory worklists');
        foreach (['radiology/departments','radiology/sections','radiology/staff','radiology/competencies','imaging-modalities','imaging-rooms','imaging-procedures','imaging-procedure-categories','imaging-terminology-mappings','imaging-catalog-imports','imaging-price-lists','imaging-orders','radiology-accessions','imaging-availability','imaging-appointments','imaging-calendar','radiology/queue','imaging-safety-templates','imaging-safety-screenings','mri-implant-records','contrast-administrations','radiation-dose-records','radiology/worklists','imaging-performed-procedures','pacs/connections','pacs/devices','pacs/health','dicom/studies','dicom/ingestion-events','dicom/reconciliation-requests','dicom/imports','radiology-reports','radiology-report-templates','radiology-critical-policies','radiology-critical-findings','radiology-follow-up-tasks','radiology-equipment','radiology-qc-runs','radiology-quality-holds','radiology-incidents','radiology/dashboard','radiology/pending-results','radiology/reports/modality-utilization','radiology/reports/turnaround-time','radiology/reports/critical-findings','radiology/reports/quality-control','radiology/reports/storage-utilization','patient-portal/imaging-orders','patient-portal/imaging-appointments','patient-portal/imaging-studies','patient-portal/radiology-reports'] as $resource) {
            Route::get('/'.$resource, [RadiologyController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [RadiologyController::class, 'store'])->defaults('resource', $resource);
        }
        foreach (['radiology/departments','imaging-modalities','imaging-procedures','imaging-orders','radiology-accessions','imaging-appointments','imaging-safety-screenings','imaging-performed-procedures','dicom/studies','radiology-reports','radiology-critical-findings','radiology-equipment'] as $resource) {
            Route::get('/'.$resource.'/{id}', [RadiologyController::class, 'show'])->defaults('resource', $resource);
        }
        foreach (['review','publish','archive','sign','accept','amend','cancel','confirm','reschedule','check-in','submit','clearance','verify-identity','start','complete','hold','repeat-request','review','notify','acknowledge','escalate','approve','release','reprocess'] as $action) {
            foreach (['imaging-orders','imaging-appointments','imaging-safety-screenings','imaging-performed-procedures','radiology-reports','radiology-critical-findings','radiology-equipment','radiology-qc-runs','radiology-quality-holds','dicom-reconciliation-requests'] as $resource) {
                Route::post('/'.$resource.'/{id}/'.$action, [RadiologyController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        Route::get('/radiology/worklists', [RadiologyController::class, 'index'])->defaults('resource','radiology worklists');
        Route::get('/dicom/studies/{id}/series', [RadiologyController::class, 'index'])->defaults('resource','dicom series');
        Route::get('/dicom/series/{id}/instances', [RadiologyController::class, 'index'])->defaults('resource','dicom instances');
        foreach (['ipd/admission-requests','ipd/admissions','ipd/pre-admission-assessments','ipd/wards','ipd/rooms','ipd/room-categories','ipd/room-pricing','ipd/beds','ipd/bed-board','ipd/bed-availability','ipd/bed-reservations','ipd/bed-allocations','ipd/census','ipd/care-teams','ipd/ward-rounds','ipd/progress-notes','ipd/vital-signs','ipd/treatment-plans','ipd/clinical-tasks','ipd/consultations','ipd/diet-orders','ipd/nutrition','ipd/medication-orders','ipd/medication-reconciliation','ipd/medication-administration','ipd/laboratory','ipd/radiology','ipd/pending-results','ipd/transfers','ipd/isolation','ipd/infection-control-holds','ipd/patient-leave','ipd/discharge-planning','ipd/discharge-orders','ipd/discharge-summaries','ipd/discharge-clearance','ipd/dama','ipd/death-records','ipd/housekeeping','ipd/bed-turnover','ipd/maintenance','ipd/billing','ipd/reports','ipd/dashboard','patient-portal/admissions','patient-portal/discharge-summaries'] as $resource) {
            Route::get('/'.$resource, [InpatientController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [InpatientController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['ipd/admission-requests','ipd/admissions','ipd/wards','ipd/rooms','ipd/beds','ipd/bed-reservations','ipd/bed-allocations','ipd/inpatient-encounters','ipd/transfers','ipd/discharge-summaries'] as $resource) {
            Route::get('/'.$resource.'/{id}', [InpatientController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['submit','review','approve','confirm','cancel','reserve','allocate','release','assign','accept','complete','sign','amend','request','approve','hold','clear','authorize','depart','inspect','start','finish','reconcile'] as $action) {
            foreach (['ipd/admission-requests','ipd/admissions','ipd/bed-reservations','ipd/bed-allocations','ipd/transfers','ipd/ward-rounds','ipd/progress-notes','ipd/discharge-planning','ipd/discharge-orders','ipd/discharge-summaries','ipd/housekeeping'] as $resource) {
                Route::post('/'.$resource.'/{id}/'.$action, [InpatientController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        Route::get('/ipd/bed-board', [InpatientController::class, 'index'])->defaults('resource','ipd bed board');
        foreach (['emergency/departments','emergency/encounters','emergency/rapid-registration','emergency/unknown-patients','emergency/ambulance-arrivals','emergency/prearrival-notifications','emergency/triage/protocols','emergency/triage/assessments','emergency/queue','emergency/zones','emergency/bays','emergency/bed-board','emergency/assessments','emergency/observations','emergency/resuscitation-events','emergency/procedures','emergency/observation-episodes','emergency/dispositions','emergency/discharge-summaries','emergency/dashboard','emergency/reports','icu/units','icu/admission-requests','icu/episodes','icu/beds','icu/bed-board','icu/census','icu/care-teams','icu/monitoring/devices','icu/monitoring/associations','icu/monitoring/measurements','icu/monitoring/summary','icu/ventilation','icu/infusions','icu/fluid-balance','icu/clinical-scores','icu/clinical-alerts','icu/rounds','icu/handoffs','icu/transfers','icu/discharge-summaries','icu/dashboard','icu/reports','nicu/units','nicu/newborns','nicu/newborn-registration','nicu/mother-newborn-links','nicu/admission-requests','nicu/episodes','nicu/incubators','nicu/incubator-board','nicu/census','nicu/observations','nicu/weight-records','nicu/feeding-orders','nicu/feeding-records','nicu/fluid-balance','nicu/care-plans','nicu/rounds','nicu/clinical-alerts','nicu/family-communications','nicu/transfers','nicu/discharge-plans','nicu/discharge-summaries','nicu/dashboard','nicu/reports'] as $resource) {
            Route::get('/'.$resource, [CriticalCareController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [CriticalCareController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [CriticalCareController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['verify-identity','assign-team','start-assessment','start-treatment','reassess','override','sign','acknowledge','escalate','resolve','allocate','release','handoff','ack','review','quarantine','associate','disassociate','record','review-dosing-weight','submit','approve','authorize','confirm-departure','admit','transfer','stepdown','discharge','publish'] as $action) {
            foreach (['emergency/encounters','emergency/ambulance-arrivals','emergency/triage/assessments','emergency/bay-allocations','emergency/assessments','emergency/resuscitation-events','emergency/discharge-summaries','icu/admission-requests','icu/episodes','icu/monitoring/measurements','icu/ventilation','icu/infusions','icu/fluid-balance','icu/clinical-scores','icu/clinical-alerts','icu/transfers','icu/discharge-summaries','nicu/newborns','nicu/mother-newborn-links','nicu/episodes','nicu/weight-records','nicu/feeding-orders','nicu/feeding-records','nicu/care-plans','nicu/discharge-plans','nicu/discharge-summaries'] as $resource) {
                Route::post('/'.$resource.'/{id}/'.$action, [CriticalCareController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['nursing/departments','nursing/stations','nursing/staff','nursing/competencies','nursing/shifts','nursing/shift-assignments','nursing/shift-replacements','nursing/patient-assignments','nursing/allocation-board','nursing/workload','nursing/dashboard','nursing/charge-nurse-dashboard','nursing/workspace','nursing/quality-dashboard','nursing/quality-indicators','nursing/reports','nursing/billing','nursing/assessment-templates','nursing/assessments','nursing/problem-catalog','nursing/care-plans','nursing/intervention-catalog','nursing/tasks','nursing/risk-instruments','nursing/risk-assessments','nursing/safety-checklists','nursing/observation-schedules','nursing/rounds','nursing/clinical-alerts','emar/patients','emar/occurrences','emar/administrations','bcma/wristbands','bcma/medication-barcodes','bcma/verification-sessions','emar/medication-incidents','emar/near-miss-reports','emar/downtime-records','nursing/infusions','nursing/fluid-balance','nursing/wounds','nursing/dressing-changes','nursing/catheters','nursing/drains','nursing/device-care','nursing/hygiene','nursing/mobility','nursing/repositioning','nursing/nutrition','nursing/feeding','nursing/infection-control/policies','nursing/infection-control/observations','nursing/infection-control/review-tasks','nursing/handoffs','nursing/sbar-communications','nursing/escalations','nursing/education-topics','nursing/education-records','nursing/discharge-checklists','nursing/discharge-summaries','nursing/report-exports','nursing/billing-reconciliation'] as $resource) {
            Route::get('/'.$resource, [NursingController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [NursingController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [NursingController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['nursing/stations','nursing/staff','nursing/shifts','nursing/shift-assignments','nursing/shift-replacements','nursing/patient-assignments','nursing/assessment-templates','nursing/assessments','nursing/care-plans','nursing/tasks','nursing/risk-instruments','nursing/risk-assessments','nursing/safety-checklists','nursing/rounds','nursing/handoffs','nursing/sbar-communications','nursing/escalations','nursing/discharge-checklists','nursing/discharge-summaries','emar/occurrences','emar/administrations','bcma/wristbands','bcma/medication-barcodes','bcma/verification-sessions','emar/medication-incidents','emar/downtime-records','nursing/wounds','nursing/care-devices','nursing/infusion-records'] as $resource) {
            foreach (['approve','activate','evaluate','amend','assign','start','complete','defer','cancel','transfer','end','archive','restore','review','sign','release','submit','acknowledge','escalate','resolve','administer','partial-administration','refuse','omit','entered-in-error','hold','resume','verify-patient','verify-medication','invalidate','reissue','revoke','reconcile','document-removal'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [NursingController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['nursing-assessments','nursing-problems','nursing-care-plans','nursing-observations','nursing-notes','fluid-intake','fluid-output','fluid-balance','infusion-records','wounds','care-devices','hygiene-records','mobility-assessments','mobility-records','repositioning-records','nutrition-assessments','feeding-records','meal-intake-records','education-records','nursing-discharge-checklist'] as $resource) {
            Route::get('/encounters/{id}/'.$resource, [NursingController::class, 'index'])->defaults('resource',$resource);
            Route::post('/encounters/{id}/'.$resource, [NursingController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['hold','resume'] as $action) {
            Route::post('/medication-orders/{id}/'.$action, [NursingController::class, 'action'])->defaults('resource','medication-orders')->defaults('action',$action);
        }
        foreach (['ot/departments','ot/rooms','ot/occupancy-board','ot/calendar','ot/reservations','ot/equipment','ot/turnover','ot/cleaning','ot/dashboard','surgery/procedures','surgery/procedure-categories','surgery/pricing','surgery/requests','surgery/cases','surgery/scheduling','surgery/emergency-cases','surgery/team-assignments','surgery/coordinator-workspace','surgery/surgeon-workspace','surgery/nurse-workspace','surgery/preoperative-assessments','surgery/preparation','surgery/consents','surgery/site-verification','surgery/readiness-board','surgery/safety-checklists','surgery/checklist-templates','surgery/safety-discrepancies','ot/instruments','ot/instrument-trays','ot/instrument-allocations','cssd','cssd/dashboard','cssd/batches','cssd/monitoring','cssd/release-review','cssd/quarantine','cssd/traceability','cssd/recalls','surgery/preference-cards','surgery/consumables','surgery/implants','surgery/implant-traceability','surgery/implant-recalls','anesthesia/cases','anesthesia/dashboard','anesthesia/workspace','anesthesia/assessments','anesthesia/consents','anesthesia/plans','anesthesia/records','anesthesia/monitoring','anesthesia/medications','anesthesia/infusions','anesthesia/fluid-balance','anesthesia/reconciliation','anesthesia/reports','surgery/intraoperative','surgery/milestones','surgery/counts','surgery/count-discrepancies','surgery/blood-loss','surgery/fluid-balance','surgery/blood-product-requests','surgery/specimens','surgery/histopathology-tracking','surgery/operative-notes','surgery/complications','surgery/incidents','pacu','pacu/dashboard','pacu/occupancy-board','pacu/admissions','pacu/workspace','pacu/recovery-assessments','pacu/clinical-alerts','pacu/discharge-authorizations','surgery/postoperative-care','surgery/handoffs','surgery/transfers','surgery/pending-signatures','surgery/case-closure','surgery/billing','surgery/quality-dashboard','surgery/quality-indicators','surgery/reports','ot/settings','surgery/dashboard'] as $resource) {
            Route::get('/'.$resource, [PerioperativeController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [PerioperativeController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [PerioperativeController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['review','approve','reject','cancel','reschedule','schedule','confirm','release','archive','restore','replace','acknowledge','sign','amend','withdraw','verify-identity','verify-site','sign-in','time-out','sign-out','resolve','allocate','quarantine','reissue','start','complete','verify','authorize-discharge','transfer','accept','close','reopen','turnover','complete-cleaning','authorize-readiness','handoff','document-explantation','reconcile'] as $action) {
            foreach (['ot/rooms','ot/reservations','surgery/requests','surgery/cases','surgery/team-assignments','surgery/preoperative-assessments','surgery/consents','surgery/checklist-versions','surgery/safety-discrepancies','ot/instruments','ot/instrument-trays','cssd/batches','cssd/recalls','surgery/implants','surgery/preanesthesia-assessments','anesthesia/records','surgery/counts','surgery/count-discrepancies','surgery/specimens','surgery/operative-notes','pacu/admissions','surgery/handoffs','surgery/transfers','ot/turnover','surgery/surgical-implants'] as $resource) {
                Route::post('/'.$resource.'/{id}/'.$action, [PerioperativeController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['team','preoperative-assessments','consents','preparation-tasks','readiness','safety-checklists','instrument-allocations','consumables','consumable-reservations','consumable-usage','consumable-returns','implants','preanesthesia-assessments','anesthesia-plan','anesthesia-record','operative-notes','specimens','counts','timeline','fluid-balance','postoperative-care','charge-candidates'] as $resource) {
            Route::get('/surgery/cases/{id}/'.$resource, [PerioperativeController::class, 'index'])->defaults('resource',$resource);
            Route::post('/surgery/cases/{id}/'.$resource, [PerioperativeController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['surgery/cases','surgery/requests','surgery/rooms','anesthesia/cases','pacu/admissions','surgery/specimens','surgery/operative-notes','surgery/transfers'] as $resource) {
            Route::get('/'.$resource.'/{id}/history', [PerioperativeController::class, 'index'])->defaults('resource',$resource.' history');
        }
        foreach (['blood-bank/donors','blood-bank/donations','blood-bank/components','blood-bank/processing-events','blood-bank/units','blood-bank/storage-locations','blood-bank/storage-equipment','blood-bank/temperature-observations','blood-bank/temperature-excursions','blood-bank/inventory','blood-bank/inventory-ledger','blood-bank/expiry-review','blood-bank/requests','blood-bank/crossmatches','blood-bank/issues','blood-bank/returns','blood-bank/recalls','blood-bank/traceability','blood-bank/dashboard','blood-bank/reports','transfusions','hemovigilance/incidents','hemovigilance/investigations','hemovigilance/dashboard','hemovigilance/reports','maternity/departments','maternity/pregnancies','maternity/labor-locations','maternity/labor-occupancy-board','maternity/labor-admissions','maternity/deliveries','maternity/postnatal-visits','maternity/dashboard','maternity/reports','newborns','newborns/dashboard','dialysis/stations','dialysis/patient-registry','dialysis/treatment-plans','dialysis/schedules','dialysis/sessions','dialysis/dashboard','dialysis/reports','oncology/patient-registry','oncology/staging-records','oncology/tumor-boards','oncology/treatment-plans','oncology/protocols','oncology/chemotherapy-cycles','oncology/chemotherapy-sessions','oncology/dashboard','oncology/reports','pediatrics/dashboard','pediatrics/reports','cardiology/ecg-records','cardiology/echocardiography-links','cardiology/monitoring-sessions','cardiology/procedure-links','cardiology/rehabilitation-referrals','cardiology/dashboard','cardiology/reports','endoscopy/rooms','endoscopy/procedures','endoscopy/requests','endoscopy/sessions','endoscopy/reprocessing-records','endoscopy/dashboard','endoscopy/reports'] as $resource) {
            Route::get('/'.$resource, [SpecializedClinicalController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [SpecializedClinicalController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [SpecializedClinicalController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['donors/{id}/consents','donors/{id}/assessments','donors/{id}/deferrals','donations/{id}/adverse-events','units/{id}/label','inventory','cold-chain-dashboard','requests/{id}','transfusions/{id}','transfusions/{id}/observations','transfusions/{id}/reactions','pregnancies/{id}','pregnancies/{id}/dating-records','pregnancies/{id}/history','pregnancies/{id}/anc-visits','pregnancies/{id}/observations','pregnancies/{id}/risk-assessments','pregnancies/{id}/care-plans','pregnancies/{id}/fetal-monitoring','labor-admissions/{id}','deliveries/{id}','newborns/{id}','newborns/{id}/assessments','newborns/{id}/apgar-assessments','newborns/{id}/feeding-records','newborns/{id}/screening-orders','newborns/{id}/birth-documents','dialysis/sessions/{id}','oncology/chemotherapy-sessions/{id}','pediatrics/patients/{id}/growth-records','pediatrics/patients/{id}/development-assessments','endoscopy/sessions/{id}'] as $resource) {
            Route::get('/'.$resource, [SpecializedClinicalController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [SpecializedClinicalController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['review','release','quarantine','transfer','discard','reprint-label','reserve','verify','approve','emergency-release','acknowledge','return','start','interrupt','complete','sign','amend','verify-patient','verify-unit','independent-verification','reactions','authorize-discharge','verify-identity','verify-maternal-link','nicu-referral','pre-assessment','post-assessment','clinical-review','pharmacy-review','adverse-events','schedule','document-procedure','specimens','images','archive','restore'] as $action) {
            foreach (['blood-bank/donors','blood-bank/donations','blood-bank/units','blood-bank/temperature-excursions','blood-bank/requests','blood-bank/crossmatches','blood-bank/issues','blood-bank/returns','blood-bank/recalls','transfusions','hemovigilance/investigations','maternity/pregnancies','maternity/labor-admissions','maternity/deliveries','newborns','dialysis/sessions','oncology/treatment-plans','oncology/protocol-versions','oncology/chemotherapy-sessions','pediatrics/patients','cardiology/ecg-records','endoscopy/sessions','endoscopy/reprocessing-records'] as $resource) {
                Route::post('/'.$resource.'/{id}/'.$action, [SpecializedClinicalController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['ambulance/vehicles','ambulance/stations','ambulance/service-areas','ambulance/drivers','ambulance/crew','ambulance/shifts','ambulance/crew-assignments','ambulance/readiness-checks','ambulance/inspections','ambulance/maintenance','ambulance/fuel-records','ambulance/availability','ambulance/fleet-dashboard','transport-requests','ambulance/dispatch-board','ambulance/trips','ambulance/gps-devices','ambulance/live-locations','ambulance/gps-health','prehospital/encounters','prehospital/dashboard','prearrival-notifications','referral-facilities','referral-practitioners','referrals','referrals/dashboard','patient-transfers','patient-transfers/dashboard','telemedicine/clinics','telemedicine/services','telemedicine/practitioners','telemedicine/availability','telemedicine/appointments','telemedicine/waiting-room','telemedicine/dashboard','video-rooms','video-provider/health','clinical-messages/threads','rehabilitation/services','rehabilitation/therapists','rehabilitation/episodes','rehabilitation/assessment-instruments','rehabilitation/care-plans','rehabilitation/rooms','rehabilitation/sessions','rehabilitation/home-programs','rehabilitation/dashboard','rehabilitation/reports'] as $resource) {
            Route::get('/'.$resource, [ConnectedCareController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [ConnectedCareController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [ConnectedCareController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['transport-requests','ambulance/trips','ambulance/vehicles','prehospital/encounters','prearrival-notifications','transport-handoffs','referrals','referral-sharing-grants','patient-transfers','telemedicine/appointments','video-rooms','clinical-messages/threads','clinical-messages/messages','rehabilitation/episodes','rehabilitation/care-plans','rehabilitation/sessions','rehabilitation/home-programs'] as $resource) {
            foreach (['assess','prioritize','reserve','dispatch','acknowledge','reassign','cancel','depart','arrive-pickup','confirm-patient','start-transport','change-destination','arrive-destination','complete','incidents','route-estimate','verify-identity','escalate','sign','prearrival-notification','hospital-acceptance','handoff','turnover','submit','review','approve','send','accept','decline','schedule','share-documents','revoke','outcomes','followups','close','clinical-review','assign-transport','check-in','consent','suitability-review','admit','start-consultation','join','leave','end','access-token','participants','attachments','check-in','start','interventions','progress-notes','amend','discharge','assign'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [ConnectedCareController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['ambulance/trips/{id}','prehospital/encounters/{id}','telemedicine/appointments/{id}','video-rooms/{id}','clinical-messages/threads/{id}','rehabilitation/episodes/{id}','rehabilitation/sessions/{id}'] as $resource) {
            Route::get('/'.$resource, [ConnectedCareController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['inventory/items','inventory/categories','inventory/brands','inventory/manufacturers','inventory/units','inventory/unit-conversions','inventory/items/packaging','inventory/items/barcodes','inventory/imports','inventory/balances','inventory/availability','inventory/ledger','inventory/movements','inventory/lots','inventory/serials','inventory/low-stock','inventory/expiry','inventory/reorder-policies','inventory/reconciliation/discrepancies','inventory/dashboard','inventory/reports','suppliers','supplier-contracts','purchase-requisitions','procurement/approval-queue','procurement/approval-policies','procurement/budgets','procurement/budget-availability','procurement/reorder-recommendations','rfqs','purchase-orders','goods-receipts','inventory/receiving-worklist','supplier-invoices','procurement/unmatched-invoices','purchase-returns','supplier-credit-notes','warehouses','warehouses/availability','warehouses/capacity','stock-requisitions','stock-returns','stock-transfers','stock-counts','stock-adjustments','inventory/quarantine','inventory/damaged-stock','cold-chain/devices','cold-chain/monitoring','cold-chain/excursions','cold-chain/alerts','product-recalls','inventory/disposals','inventory/costing-policies','inventory/cost-layers','inventory/valuation','inventory/landed-costs','inventory/financial-events','inventory/accounting-reconciliation','procurement/dashboard','procurement/reports'] as $resource) {
            Route::get('/'.$resource, [SupplyChainController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [SupplyChainController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [SupplyChainController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['inventory/items','inventory/categories','inventory/brands','inventory/manufacturers','inventory/units','inventory/reorder-policies','suppliers','supplier-contracts','purchase-requisitions','rfqs','purchase-orders','goods-receipts','supplier-invoices','purchase-returns','warehouses','warehouse-locations','stock-requisitions','stock-returns','stock-transfers','stock-counts','stock-adjustments','inventory/quarantine','cold-chain/excursions','cold-chain/alerts','product-recalls','inventory/disposals','inventory/landed-costs'] as $resource) {
            foreach (['approve','archive','restore','resolve','validate','commit','submit','reject','request-changes','cancel','consolidate','issue','invite-suppliers','evaluate','award','close','acknowledge','amend','confirm','inspect','accept','quarantine','release','putaway','match','resolve-discrepancy','dispatch','reconcile','approve','complete','start','record','recount','post','review','activate','notify','reserve','allocate','pick','issue','receive','verify'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [SupplyChainController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['inventory/items/{id}/packaging','inventory/items/{id}/barcodes','inventory/items/{id}/stock-card','inventory/items/{id}/lots','inventory/lots/{id}/traceability','inventory/serials/{id}/history','suppliers/{id}/contacts','suppliers/{id}/documents','suppliers/{id}/licenses','suppliers/{id}/items','suppliers/{id}/price-lists','suppliers/{id}/evaluations','suppliers/{id}/performance','purchase-orders/{id}/outstanding-items','goods-receipts/{id}/pdf','supplier-invoices/{id}/match-results','warehouses/{id}/locations','warehouses/{id}/hierarchy','warehouses/{id}/stock','warehouses/{id}/assignments','stock-counts/{id}/variances','product-recalls/{id}/traceability'] as $resource) {
            Route::get('/'.$resource, [SupplyChainController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [SupplyChainController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['billing/services','billing/service-categories','billing/price-lists','billing/pricing-approvals','billing/tax-policies','billing/accounts','billing/charge-candidates','billing/charges','billing/unbilled-services','billing/packages','billing/package-enrollments','billing/estimates','billing/invoices','billing/invoice-disputes','billing/discount-policies','billing/discount-requests','billing/financial-assistance','billing/sponsorships','billing/dashboard','billing/reports','cashier/counters','cashier/shifts','cashier/daily-reconciliation','payments','payments/unapplied','payments/reconciliation','payment-methods','payment-intents','payment-gateways/settlements','payment-gateways/reconciliation','billing/deposits','billing/receipts','billing/refunds','billing/credit-notes','insurance/providers','insurance/contracts','insurance/plans','insurance/coverage-rules','insurance/eligibility','insurance/pre-authorizations','insurance/claims','insurance/claim-batches','insurance/denials','insurance/appeals','insurance/settlements','insurance/settlement-discrepancies','insurance/dashboard','insurance/reports','corporate/customers','corporate/contracts','corporate/beneficiaries','corporate/authorizations','corporate/invoices','corporate/settlements','finance/receivables','finance/receivables/aging','finance/receivables/patients','finance/receivables/insurance','finance/receivables/corporate','finance/payment-plans','finance/collection-tasks','finance/write-off-requests','billing/financial-events','billing/financial-reconciliation'] as $resource) {
            Route::get('/'.$resource, [RevenueCycleController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [RevenueCycleController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [RevenueCycleController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['billing/services','billing/price-lists','billing/accounts','billing/charge-candidates','billing/charges','billing/packages','billing/package-enrollments','billing/estimates','billing/invoices','billing/invoice-disputes','billing/discount-requests','billing/financial-assistance','cashier/counters','cashier/shifts','payments','payment-intents','billing/deposits','billing/receipts','billing/refunds','billing/credit-notes','insurance/providers','insurance/contracts','insurance/plans','insurance/coverage-rules','insurance/policies','insurance/eligibility','insurance/pre-authorizations','insurance/claims','insurance/claim-batches','insurance/denials','insurance/appeals','insurance/settlements','corporate/customers','corporate/contracts','corporate/beneficiaries','corporate/authorizations','corporate/invoices','corporate/settlements','finance/payment-plans','finance/collection-tasks','finance/write-off-requests'] as $resource) {
            foreach (['approve','archive','resolve','validate','import','commit','issue','acknowledge','revise','calculate','submit','void','adjust','reverse','match','reject','review','open','close','verify','allocate','cancel','refund','reprint','initiate','record-response','amend','withdraw','resubmit','withdraw','record-adjudication','appeal','reconcile','execute','record-decision','award'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [RevenueCycleController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['billing/accounts/{id}/statement','billing/accounts/{id}/charges','billing/accounts/{id}/invoices','billing/accounts/{id}/payments','billing/accounts/{id}/deposits','billing/accounts/{id}/outstanding','billing/invoices/{id}/pdf','billing/invoices/{id}/payment-history','billing/estimates/{id}/pdf','payments/{id}/allocations','cashier/shifts/{id}/summary','insurance/providers/{id}/performance','insurance/eligibility/{id}','insurance/pre-authorizations/{id}/utilization','insurance/claims/{id}/timeline','insurance/settlements/{id}','corporate/customers/{id}/statement'] as $resource) {
            Route::get('/'.$resource, [RevenueCycleController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['finance/entities','finance/books','finance/accounting-policies','finance/context','finance/account-groups','finance/accounts','finance/account-mappings','finance/account-imports','finance/fiscal-years','finance/periods','finance/opening-balances','finance/journals','finance/recurring-journals','finance/events','finance/failed-events','finance/posting-rules','finance/general-ledger','finance/subledgers','finance/account-balances','finance/trial-balance','finance/statements/profit-loss','finance/statements/balance-sheet','finance/statements/cash-flow','finance/statements/changes-in-equity','finance/statement-templates','finance/statement-runs','finance/receivables','finance/receivables/aging','finance/receivables/patients','finance/receivables/insurance','finance/receivables/corporate','finance/payables','finance/payables/aging','finance/supplier-invoices','finance/supplier-payment-proposals','finance/supplier-payments','finance/supplier-advances','finance/supplier-credit-notes','finance/grni','finance/inventory/valuation','finance/inventory/cost-of-goods-sold','finance/inventory/accounting-events','finance/inventory/account-mappings','finance/inventory/landed-costs','finance/inventory/impairments','finance/bank-accounts','finance/cash-accounts','finance/bank-book','finance/cash-book','finance/receipt-vouchers','finance/payment-vouchers','finance/contra-vouchers','finance/bank-transfers','finance/cash-position','finance/payment-clearing','finance/bank-statements','finance/bank-reconciliations','finance/expense-categories','finance/expenses','finance/expense-claims','finance/employee-advances','finance/prepaid-expenses','finance/accruals','finance/petty-cash/funds','finance/petty-cash/vouchers','finance/petty-cash/replenishments','finance/budgets','finance/budget-commitments','finance/budget-transfers','finance/budget-variances','finance/budget-forecasts','finance/cost-centers','finance/profit-centers','finance/allocation-drivers','finance/allocation-rules','finance/allocation-runs','finance/department-profitability','finance/service-profitability','finance/currencies','finance/exchange-rates','finance/currency-revaluations','finance/tax-codes','finance/tax-exemptions','finance/tax-register','finance/intercompany/relationships','finance/intercompany/transactions','finance/intercompany/settlements','finance/consolidation/groups','finance/consolidation/mappings','finance/consolidation/runs','finance/period-closes','finance/year-end-closes','finance/reconciliations','finance/reconciliation-discrepancies','finance/dashboard','finance/dashboard/cfo','finance/dashboard/controller','finance/dashboard/treasury','finance/dashboard/budget','finance/approvals','finance/reports','finance/report-exports','finance/audit-logs'] as $resource) {
            Route::get('/'.$resource, [FinanceController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [FinanceController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [FinanceController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['finance/entities','finance/entity-settings','finance/books','finance/account-groups','finance/accounts','finance/account-mappings','finance/account-imports','finance/fiscal-years','finance/periods','finance/opening-balances','finance/journals','finance/recurring-journals','finance/events','finance/posting-rules','finance/ledger','finance/statement-runs','finance/receivables','finance/receivable-impairments','finance/supplier-invoices','finance/supplier-payment-proposals','finance/supplier-payments','finance/supplier-advances','finance/supplier-credit-notes','finance/inventory','finance/inventory/account-mappings','finance/inventory/landed-costs','finance/inventory/impairments','finance/inventory/reconciliation','finance/bank-accounts','finance/cash-accounts','finance/receipt-vouchers','finance/payment-vouchers','finance/contra-vouchers','finance/bank-transfers','finance/bank-statement-imports','finance/bank-reconciliations','finance/expenses','finance/expense-claims','finance/employee-advances','finance/prepaid-expenses','finance/accruals','finance/petty-cash/funds','finance/petty-cash/vouchers','finance/petty-cash/replenishments','finance/budgets','finance/budget-transfers','finance/budget-forecasts','finance/allocation-runs','finance/currencies','finance/exchange-rates','finance/currency-revaluations','finance/tax-reconciliation','finance/intercompany','finance/consolidation/groups','finance/consolidation/mappings','finance/consolidation/runs','finance/period-closes','finance/year-end-closes','finance/reconciliations','finance/reconciliation-discrepancies','finance/report-exports'] as $resource) {
            foreach (['approve','archive','restore','validate','commit','open','soft-close','hard-close','request-reopen','approve-reopen','reconcile','submit','reject','post','reverse','adjust','replay','simulate','issue','calculate','match','record-response','verify','allocate','cancel','execute','import','suggest-matches','unmatch','complete','review','revise','transfer','approve','close'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [FinanceController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['finance/context/switch','finance/accounts/tree','finance/accounts/{id}/activity','finance/general-ledger/accounts/{id}','finance/subledgers/{type}','finance/trial-balance/export','finance/statement-runs/{id}/pdf','finance/receivables/reconciliation','finance/payables/suppliers/{id}','finance/grni/aging','finance/bank-reconciliations/{id}','finance/bank-reconciliations/{id}/pdf','finance/budgets/{id}/utilization','finance/consolidation/runs/{id}/statements','finance/period-closes/{id}','finance/reconciliations/{id}','finance/approvals'] as $resource) {
            Route::get('/'.$resource, [FinanceController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['hr/employees','hr/positions','hr/employment-grades','hr/contracts','hr/recruitment/vacancies','hr/recruitment/applicants','hr/recruitment/applications','hr/recruitment/interviews','hr/recruitment/offers','hr/onboarding','hr/probation','hr/transfers','hr/promotions','hr/offboarding','hr/performance-cycles','hr/performance-reviews','hr/training/courses','hr/training/sessions','hr/training/enrollments','hr/credentials','hr/attendance','hr/attendance/devices','hr/attendance/events','hr/attendance/corrections','hr/attendance/reports','hr/shifts','hr/rosters','hr/shift-swaps','hr/on-call','hr/staffing/coverage','hr/leave/types','hr/leave/balances','hr/leave/requests','hr/overtime/requests','hr/payroll/salary-structures','hr/payroll/components','hr/payroll/periods','hr/payroll/runs','hr/payroll/payslips','hr/payroll/payment-batches','hr/payroll/adjustments','hr/payroll/reconciliation','hr/payroll/account-mappings','hr/loans','hr/advances','hr/benefits','hr/final-settlements','employee/me','employee/me/attendance','employee/me/roster','employee/me/leave','employee/me/overtime','employee/me/payslips','employee/me/training','employee/me/loans','employee/me/notifications','hr/dashboard','hr/attendance/dashboard','hr/payroll/dashboard','hr/reports','hr/reports/exports'] as $resource) {
            Route::get('/'.$resource, [HrController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [HrController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [HrController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['hr/employees','hr/positions','hr/employment-grades','hr/contracts','hr/recruitment/vacancies','hr/recruitment/applicants','hr/recruitment/applications','hr/recruitment/interviews','hr/recruitment/offers','hr/onboarding','hr/probation','hr/transfers','hr/promotions','hr/offboarding','hr/performance-reviews','hr/training/courses','hr/training/sessions','hr/training/enrollments','hr/credentials','hr/attendance','hr/attendance/check-in','hr/attendance/check-out','hr/attendance/corrections','hr/shifts','hr/rosters','hr/shift-swaps','hr/on-call','hr/leave/requests','hr/overtime/requests','hr/payroll/salary-structures','hr/payroll/components','hr/payroll/periods','hr/payroll/runs','hr/payroll/payslips','hr/payroll/payment-batches','hr/payroll/adjustments','hr/payroll/reconciliation','hr/loans','hr/advances','hr/benefits','hr/final-settlements','employee/me/attendance','employee/me/leave','employee/me/overtime','employee/me/payslips'] as $resource) {
            foreach (['activate','suspend','archive','submit','approve','reject','cancel','validate','publish','amend','open','close','calculate','post','reverse','reconcile','review','verify','assign','transfer','promote','complete','request-changes'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [HrController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['hr/employees/{id}/history','hr/rosters/{id}/validate','hr/rosters/{id}/submit','hr/rosters/{id}/approve','hr/rosters/{id}/publish','hr/payroll/runs/{id}','hr/payroll/runs/{id}/calculate','hr/payroll/runs/{id}/validate','hr/payroll/runs/{id}/submit','hr/payroll/runs/{id}/approve','hr/payroll/runs/{id}/post','hr/payroll/runs/{id}/reverse','hr/payroll/runs/{id}/close','employee/me'] as $resource) {
            Route::get('/'.$resource, [HrController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['profile','profile/preferences','identity','card','emergency-contacts','appointments','appointment-availability','telemedicine','health-records/summary','health-records/timeline','visits','diagnoses','laboratory-results','laboratory-trends','radiology-reports','allergies','immunizations','surgeries','discharge-summaries','rehabilitation-plans','documents','record-correction-requests','billing/summary','invoices','payments','receipts','deposits','refunds','payment-methods','insurance/policies','insurance/eligibility','insurance/pre-authorizations','insurance/claims','family','family/access-requests','delegates','consents','privacy/data-requests','conversations','notifications','notification-preferences','medication-reminders'] as $resource) {
            Route::get('/patient/'.$resource, [PatientPortalController::class, 'index'])->defaults('resource',$resource);
            Route::post('/patient/'.$resource, [PatientPortalController::class, 'store'])->defaults('resource',$resource);
            Route::get('/patient/'.$resource.'/{id}', [PatientPortalController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['profile/correction-requests','identity/verification-requests','card/reissue','emergency-contacts','documents/upload','documents/{id}/download-grant','record-correction-requests','payment-intents','payment-proofs','refund-requests','insurance/policy-requests','insurance/eligibility-requests','family/access-requests','delegates/invite','context/switch','privacy/data-requests','privacy/account-closure','conversations/{id}/messages','conversations/{id}/attachments','feedback','reviews','devices/push-token','medication-reminders'] as $resource) {
            Route::post('/patient/'.$resource, [PatientPortalController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['appointments','telemedicine','health-records','documents','billing/invoices','billing/payments','insurance/claims','family/access-requests','delegates','notifications','medication-reminders','patient'] as $resource) {
            foreach (['reschedule','cancel','check-in','consent','join','leave','access-grant','progress','read','read-all','acknowledge','accept','withdraw','revoke','close'] as $action) {
                Route::post('/patient/'.$resource.'/{id}/'.$action, [PatientPortalController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['patient/appointments/{id}/queue','patient/telemedicine/{id}/status','patient/telemedicine/{id}/summary','patient/health-records/laboratory-results/{id}','patient/health-records/radiology-reports/{id}','patient/billing/invoices/{id}','patient/billing/payments/{id}','patient/insurance/claims/{id}','patient/conversations/{id}'] as $resource) {
            Route::get('/'.$resource, [PatientPortalController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['staff/context','staff/assignments','staff/assigned-patients','staff/patients/search','staff/mobile/devices','staff/mobile/configuration','staff/mobile/permissions','staff/mobile/clinical-privileges','staff/mobile/sync/status','staff/mobile/sync/conflicts','staff/notifications','staff/notification-preferences','doctor/dashboard','doctor/appointments','doctor/opd-queue','doctor/ward-rounds','doctor/tasks','doctor/critical-results','doctor/telemedicine','doctor/discharge-reviews','nurse/dashboard','nurse/stations','nurse/assigned-patients','nurse/tasks','nursing/assessments','nursing/care-plans','nursing/safety-checklists','employee/profile','employee/duty-roster','employee/attendance','employee/leave-balances','employee/credentials','employee/payslips','equipment/operational-status','maintenance/work-orders','staff/mobile/sync/operations'] as $resource) {
            Route::get('/'.$resource, [StaffMobileController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [StaffMobileController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['staff/context/switch','staff/mobile/devices','staff/mobile/push-tokens','staff/mobile/sync/drafts','staff/patients/resolve-scan','employee/attendance/check-in','employee/attendance/check-out','employee/leave-requests','equipment/resolve-scan','maintenance/breakdown-reports','staff/mobile/sync/conflicts'] as $resource) {
            Route::post('/'.$resource, [StaffMobileController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['staff/mobile/devices','staff/mobile/sessions','staff/notifications','staff/mobile/sync/conflicts','staff/mobile/sync/operations','doctor/appointments','doctor/critical-results','nursing/tasks','nursing/care-plans','emar/administrations','equipment','maintenance/work-orders','clinical-handovers'] as $resource) {
            Route::get('/'.$resource.'/{id}', [StaffMobileController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['staff/mobile/devices','staff/mobile/sync/conflicts','staff/notifications','staff/mobile/sync/operations','doctor/appointments','doctor/critical-results','clinical-notes','prescriptions','laboratory/orders','radiology/orders','nursing/assessments','nursing/care-plans','nursing/tasks','emar/administrations','clinical-handovers','equipment','maintenance/work-orders'] as $resource) {
            foreach (['revoke','switch','resolve','read','sign','cosign','amend','addendum','entered-in-error','validate','cancel','acknowledge','document-action','complete','defer','escalate','verify','record','hold','refuse','correct','close'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [StaffMobileController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['assets','assets/categories','assets/acquisitions','assets/capitalizations','assets/locations','assets/assignments','assets/transfers','assets/verifications','assets/reconciliations','biomedical/equipment','biomedical/recalls','biomedical/calibrations','biomedical/inspections','biomedical/downtime','fixed-assets','fixed-assets/components','fixed-assets/depreciation-policies','fixed-assets/depreciation-runs','fixed-assets/revaluations','fixed-assets/impairments','fixed-assets/disposals','fixed-assets/capital-projects','fixed-assets/reconciliation','maintenance/plans','maintenance/schedules','maintenance/requests','maintenance/work-orders','maintenance/breakdowns','maintenance/spare-parts','maintenance/warranties','maintenance/service-contracts','maintenance/vendor-services','facilities/buildings','facilities/floors','facilities/systems','facilities/inspections','facilities/incidents','facilities/utilities','facilities/meters','facilities/meter-readings','facilities/electrical','facilities/water','facilities/hvac','facilities/medical-gas','facilities/generators','facilities/ups','facilities/fire-safety','facilities/waste-management','facilities/monitoring','assets/dashboard','biomedical/dashboard','maintenance/dashboard','facilities/dashboard','fixed-assets/dashboard','assets/reports','maintenance/reports','facilities/reports'] as $resource) {
            Route::get('/'.$resource, [AssetManagementController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [AssetManagementController::class, 'store'])->defaults('resource',$resource);
            Route::get('/'.$resource.'/{id}', [AssetManagementController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['assets','assets/transfers','assets/verifications','assets/reconciliations','biomedical/equipment','biomedical/recalls','biomedical/calibrations','biomedical/inspections','fixed-assets/depreciation-runs','fixed-assets/revaluations','fixed-assets/impairments','fixed-assets/disposals','fixed-assets/reconciliation','maintenance/requests','maintenance/work-orders','maintenance/breakdowns','maintenance/spare-parts','maintenance/warranties','maintenance/service-contracts','facilities/inspections','facilities/incidents','facilities/meter-readings','facilities/monitoring'] as $resource) {
            foreach (['approve','dispatch','receive','assign','return','commission','quarantine','release','start','complete','inspect','close','calculate','post','reverse','reconcile','verify','schedule','reschedule','acknowledge','resolve','retire'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [AssetManagementController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['assets/{id}','assets/{id}/history','assets/{id}/tags','biomedical/equipment/{id}','biomedical/equipment/{id}/history','maintenance/work-orders/{id}','maintenance/work-orders/{id}/tasks','fixed-assets/depreciation-runs/{id}','facilities/buildings/{id}/history'] as $resource) {
            Route::get('/'.$resource, [AssetManagementController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['notifications','notifications/unread-count','notification-preferences','notification-events','notification-templates','communication/providers','communication/deliveries','communication/schedules','communication/campaigns','clinical-alerts','clinical-escalation-policies','conversations','support/categories','support/teams','support/agents','support/tickets','support/sla-policies','support/analytics','complaints','feedback','reviews','cms/pages','cms/menus','cms/banners','cms/carousels','cms/articles','cms/redirects','cms/media','faq','knowledge-base','knowledge-base/search','communications/dashboard'] as $resource) {
            Route::get('/'.$resource, [CommunicationsController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [CommunicationsController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['notification-preferences','notification-templates','communication/providers','communication/deliveries','communication/schedules','communication/campaigns','clinical-escalation-policies','conversations','support/tickets','support/sla-policies','complaints','feedback','reviews','cms/pages','cms/menus','cms/banners','cms/carousels','cms/articles','cms/redirects','cms/media','cms/faq','cms/knowledge-base'] as $resource) {
            Route::get('/'.$resource.'/{id}', [CommunicationsController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['notifications','notification-templates','communication/providers','communication/deliveries','communication/schedules','communication/campaigns','clinical-alerts','clinical-escalation-policies','conversations','messages','support/tickets','complaints','feedback','reviews','cms/pages','cms/media','knowledge-base'] as $resource) {
            foreach (['read','archive','mark-all-read','preview','submit-review','approve','activate','test','retry','cancel','schedule','acknowledge','document-action','escalate','reassign','resolve','assign','close','reopen','correct','attach','investigate','respond','redact','publish','unpublish','rollback'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [CommunicationsController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['conversations/{id}/participants','conversations/{id}/messages','conversations/{id}/read','support/tickets/{id}/reply','support/tickets/{id}/internal-note','support/tickets/{id}/assign','support/tickets/{id}/escalate','messages/search','webhooks/communications/{provider}'] as $resource) {
            Route::get('/'.$resource, [CommunicationsController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [CommunicationsController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['analytics/overview','analytics/executive','analytics/medical-director','analytics/cfo','analytics/hospital-administrator','analytics/group','analytics/hospitals','analytics/departments','analytics/patients','analytics/opd','analytics/appointments','analytics/queues','analytics/ipd','analytics/beds','analytics/emergency','analytics/icu','analytics/nicu','analytics/clinical-quality','analytics/patient-safety','analytics/infection-control','analytics/doctors','analytics/nursing','analytics/surgery','analytics/pharmacy','analytics/medication-safety','analytics/laboratory','analytics/radiology','analytics/blood-bank','analytics/maternity','analytics/ambulance','analytics/rehabilitation','analytics/telemedicine','analytics/revenue-cycle','analytics/billing','analytics/payments','analytics/insurance','analytics/finance','analytics/profitability','analytics/cost-centers','analytics/inventory','analytics/procurement','analytics/hr','analytics/attendance','analytics/payroll','analytics/equipment','analytics/maintenance','analytics/patient-experience','analytics/communications','analytics/support','analytics/kpis','analytics/targets','analytics/dashboards','analytics/reports','analytics/report-datasets','analytics/report-schedules','analytics/report-history','analytics/warehouse','analytics/pipelines','analytics/data-quality','analytics/reconciliation','analytics/lineage','analytics/forecasts','analytics/forecast-models','ai/capabilities','ai/knowledge/search','ai/assistant/query','ai/analytics/explain','ai/clinical/draft','ai/clinical/summarize','ai/providers','ai/models','ai/prompts','ai/knowledge/documents','ai/evaluations','ai/usage','ai/audit','ai/incidents'] as $resource) {
            Route::get('/'.$resource, [AnalyticsController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [AnalyticsController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['analytics/kpis','analytics/targets','analytics/dashboards','analytics/reports','analytics/report-runs','analytics/report-schedules','analytics/pipelines','analytics/pipeline-runs','analytics/data-quality/issues','analytics/reconciliations','analytics/forecasts','analytics/forecast-models','ai/models','ai/prompts','ai/knowledge/documents','ai/evaluations','ai/requests','ai/drafts','ai/incidents','ai/capabilities'] as $resource) {
            Route::get('/'.$resource.'/{id}', [AnalyticsController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['analytics/kpis','analytics/targets','analytics/dashboards','analytics/reports','analytics/report-runs','analytics/report-schedules','analytics/pipelines','analytics/data-quality/issues','analytics/reconciliations','analytics/forecasts','analytics/forecast-models','ai/models','ai/prompts','ai/knowledge/documents','ai/evaluations','ai/requests','ai/drafts','ai/incidents','ai/capabilities'] as $resource) {
            foreach (['submit-review','approve','activate','archive','duplicate','share','preview','generate','cancel','download','run','backfill','assign','resolve','reconcile','evaluate','suspend','retire','index','accept','reject','record-incident'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [AnalyticsController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['integrations','integration-partners','integration-messages','integration-quarantine','integration-dead-letters','integrations/health','fhir/mappings','fhir/profiles','fhir/imports','fhir/exports','terminology/code-systems','terminology/value-sets','terminology/concept-maps','api-clients','webhooks','webhook-deliveries','security/overview','security/alerts','security/incidents','security/vulnerabilities','security/policies','security/audit-logs','security/certificates','security/key-metadata','security/exceptions','privacy/overview','privacy/consents','privacy/sharing-history','privacy/requests','privacy/assessments','privacy/retention-policies','privacy/legal-holds','privacy/dlp-events','compliance/frameworks','compliance/requirements','compliance/controls','compliance/evidence','compliance/risks','compliance/clinical-hazards','compliance/reports'] as $resource) {
            Route::get('/'.$resource, [InteroperabilityController::class, 'index'])->defaults('resource',$resource);
            Route::post('/'.$resource, [InteroperabilityController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['integrations','integration-partners','integration-messages','integration-quarantine','fhir/mappings','fhir/profiles','fhir/imports','fhir/exports','terminology/concept-maps','api-clients','webhooks','webhook-deliveries','security/alerts','security/incidents','privacy/requests','privacy/assessments','privacy/retention-policies','privacy/legal-holds','compliance/controls','compliance/risks','compliance/clinical-hazards'] as $resource) {
            Route::get('/'.$resource.'/{id}', [InteroperabilityController::class, 'show'])->defaults('resource',$resource);
        }
        foreach (['integrations','integration-messages','integration-quarantine','fhir/mappings','fhir/profiles','fhir/imports','fhir/exports','terminology/concept-maps','api-clients','webhooks','webhook-deliveries','security/incidents','privacy/requests','privacy/retention-policies','privacy/legal-holds','compliance/controls','compliance/risks','compliance/clinical-hazards'] as $resource) {
            foreach (['test','submit-review','approve','activate','suspend','health','replay','assign','resolve','release','rotate','revoke','retry','import','export','validate','translate','assess','contain','close','dry-run'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [InteroperabilityController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        Route::get('/fhir/r4/metadata', [InteroperabilityController::class, 'capability'])->defaults('version','r4');
        Route::get('/fhir/r5/metadata', [InteroperabilityController::class, 'capability'])->defaults('version','r5');
        foreach (['system/reliability/overview','system/audits','system/defects','system/performance','system/incidents','system/backups','system/backups/policies','system/backups/verifications','system/restores','system/disaster-recovery','system/recovery-objectives','system/recovery-exercises','system/alerts','system/downtime-events','system/health','system/readiness','system/metrics'] as $resource) {
            Route::get('/'.$resource, [ReliabilityController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['system/audits','system/defects','system/performance','system/incidents','system/backups/requests','system/backups/policies','system/restores/requests','system/disaster-recovery','system/recovery-objectives','system/recovery-exercises','system/alerts'] as $resource) {
            Route::post('/'.$resource, [ReliabilityController::class, 'store'])->defaults('resource',$resource);
        }
        foreach (['system/audits','system/defects','system/performance','system/incidents','system/backups','system/backups/verifications','system/restores','system/recovery-exercises','system/alerts'] as $resource) {
            foreach (['acknowledge','resolve','verify','request','restore','cancel','approve','contain','close','complete'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [ReliabilityController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
        foreach (['system/deployments','system/releases','system/environments','system/infrastructure','system/services','system/certificates','system/migrations','system/mobile-releases','system/production-readiness','system/production-approvals'] as $resource) {
            Route::get('/'.$resource, [ProductionController::class, 'index'])->defaults('resource',$resource);
        }
        foreach (['system/deployments','system/releases','system/production-approvals','system/mobile-releases'] as $resource) {
            foreach (['approve','verify','prepare','rollback','revoke','submit','reject'] as $action) {
                Route::post('/'.$resource.'/{id}/'.$action, [ProductionController::class, 'action'])->defaults('resource',$resource)->defaults('action',$action);
            }
        }
    });
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
});

