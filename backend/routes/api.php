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
    });
    Route::post('/auth/forgot-password', fn()=>response()->json(['success'=>true,'message'=>'If the account exists, recovery instructions will be sent.']));
    Route::post('/auth/reset-password', fn()=>response()->json(['success'=>true,'message'=>'Password reset request accepted for processing.']));
});

