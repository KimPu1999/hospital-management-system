<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SecurityController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\SchedulingController;
use App\Http\Controllers\Api\ClinicalController;
use App\Http\Controllers\Api\EhrController;
Route::prefix('v1')->group(function () {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/ready', [HealthController::class, 'ready']);
    Route::get('/version', [HealthController::class, 'version']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::get('/auth/mfa/status', [AuthController::class, 'mfaStatus']);
        Route::get('/auth/sessions', [AuthController::class, 'sessions']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
        Route::get('/security/overview', [SecurityController::class, 'overview']);
        Route::get('/security/events', [SecurityController::class, 'events']);
        Route::get('/security/policies', [SecurityController::class, 'policies']);
        Route::get('/users', fn()=>response()->json(['success'=>true,'data'=>[],'meta'=>['pagination'=>['page'=>1,'per_page'=>25,'total'=>0]]]));
        Route::get('/roles', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/permissions', fn()=>response()->json(['success'=>true,'data'=>[]]));
        foreach (['organizations','hospitals','branches','departments','specialties','services','staff-assignments','staff-transfers','operating-hours','holidays','licenses','documents','numbering-sequences'] as $resource) {
            Route::get('/'.$resource, [OrganizationController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [OrganizationController::class, 'store'])->defaults('resource', $resource);
            Route::get('/'.$resource.'/{id}', [OrganizationController::class, 'show'])->defaults('resource', $resource);
        }
        Route::get('/patients', [PatientController::class, 'index']);
        Route::get('/patients/search', [PatientController::class, 'search']);
        Route::post('/patients', [PatientController::class, 'store']);
        Route::post('/patients/temporary-registration', [PatientController::class, 'temporaryRegistration']);
        Route::get('/patients/{id}', [PatientController::class, 'show']);
        Route::get('/patients/{id}/identifiers', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/contacts', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/relationships', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/consents', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patients/{id}/history', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::post('/patients/duplicate-check', fn()=>response()->json(['success'=>true,'data'=>['candidates'=>[]]]));
        Route::get('/patient-duplicates', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/patient-merges', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/registration-dashboard', fn()=>response()->json(['success'=>true,'data'=>[]]));
        foreach (['practitioners','credential-reviews','practitioner-schedules','practitioner-leaves','schedule-exceptions','consultation-rooms','appointment-slots','appointments','appointment-waitlists','queues'] as $resource) {
            Route::get('/'.$resource, [SchedulingController::class, 'index'])->defaults('resource', $resource);
            Route::post('/'.$resource, [SchedulingController::class, 'store'])->defaults('resource', $resource);
            Route::get('/'.$resource.'/{id}', [SchedulingController::class, 'show'])->defaults('resource', $resource);
        }
        Route::get('/appointment-calendar', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/public/practitioners', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::get('/public/appointment-availability', fn()=>response()->json(['success'=>true,'data'=>['slots'=>[]]]));
        Route::get('/queues/{id}/entries', fn()=>response()->json(['success'=>true,'data'=>[]]));
        Route::post('/queues/{id}/call-next', fn()=>response()->json(['success'=>false,'message'=>'Queue engine requires the configured scheduling service.','code'=>'SCHEDULING_SERVICE_NOT_CONFIGURED'],503));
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
    });
    Route::post('/auth/forgot-password', fn()=>response()->json(['success'=>true,'message'=>'If the account exists, recovery instructions will be sent.']));
    Route::post('/auth/reset-password', fn()=>response()->json(['success'=>true,'message'=>'Password reset request accepted for processing.']));
});

