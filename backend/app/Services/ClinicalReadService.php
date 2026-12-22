<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only clinical boundary for staff workspaces.
 *
 * This service deliberately does not manufacture clinical data or perform
 * writes. Every collection is resolved from canonical PostgreSQL tables and
 * is scoped to the authenticated tenant plus the selected hospital/branch.
 * Patient portal release filtering remains in PatientHealthRecordController;
 * this service must never be used as a portal data shortcut.
 */
final class ClinicalReadService
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function paginate(Request $request, string $resource, array $filters = []): array
    {
        $tenant = $this->tenantContext->id($request);
        if ($tenant === null) return $this->contextRequired();

        $resource = strtolower(trim($resource));
        if (str_starts_with($resource, 'patient-portal/')) {
            return $this->portalBoundary();
        }

        $definition = $this->definitions()[$resource] ?? null;
        if ($definition === null) return $this->notConfigured($resource);
        if (! $this->chainAvailable($definition)) return $this->notConfigured($resource, 'The canonical table or its tenant-scope relation is not available in this database.');

        $columns = array_values(array_intersect($definition['columns'], Schema::getColumnListing($definition['table'])));
        if (! in_array('id', $columns, true)) return $this->notConfigured($resource, 'The canonical table does not expose a safe identifier.');

        $query = DB::table($definition['table']);
        $this->applyScope($query, $definition, $request, $tenant, $filters);
        $this->applyRequestFilters($query, $definition, $request);

        $order = collect(['created_at', 'updated_at', 'recorded_at', 'effective_at', 'ordered_at', 'administered_on', 'id'])
            ->first(fn (string $column): bool => in_array($column, $columns, true));
        $rows = $query->orderByDesc($order)->paginate(min(max($request->integer('per_page', 25), 1), 100), $columns);

        return ['status' => 200, 'definition' => $definition, 'rows' => $rows];
    }

    public function find(Request $request, string $resource, string $id): array
    {
        $result = $this->paginate($request, $resource, ['id' => $id]);
        if ($result['status'] !== 200) return $result;
        $rows = $result['rows'];
        $row = collect($rows->items())->first();
        return $row === null
            ? ['status' => 404, 'message' => $resource.' record is not available.', 'code' => 'NOT_FOUND']
            : ['status' => 200, 'definition' => $result['definition'], 'row' => $row];
    }

    private function applyScope(Builder $query, array $definition, Request $request, string $tenant, array $filters): void
    {
        $columns = Schema::getColumnListing($definition['table']);
        if (in_array('tenant_id', $columns, true)) $query->where($definition['table'].'.tenant_id', $tenant);

        if (isset($definition['parent'], $definition['foreign_key'])) {
            $query->whereIn($definition['table'].'.'.$definition['foreign_key'], $this->scopedIds($definition['parent'], $request, $tenant, $filters));
        }

        foreach (['hospital_id', 'branch_id'] as $contextColumn) {
            $value = $request->attributes->get($contextColumn);
            if (is_string($value) && in_array($contextColumn, $columns, true)) $query->where($definition['table'].'.'.$contextColumn, $value);
        }

        foreach (['id', 'patient_id', 'encounter_id'] as $filter) {
            if (isset($filters[$filter]) && in_array($filter, $columns, true)) $query->where($definition['table'].'.'.$filter, $filters[$filter]);
        }
    }

    private function chainAvailable(array $definition): bool
    {
        if (! Schema::hasTable($definition['table'])) return false;
        if (! isset($definition['parent'])) return true;
        $parent = $this->definitions()[$definition['parent']] ?? null;
        return $parent !== null && $this->chainAvailable($parent);
    }

    private function scopedIds(string $resource, Request $request, string $tenant, array $filters): Builder
    {
        $definition = $this->definitions()[$resource];
        $query = DB::table($definition['table']);
        $columns = Schema::getColumnListing($definition['table']);
        if (in_array('tenant_id', $columns, true)) $query->where($definition['table'].'.tenant_id', $tenant);
        if (isset($definition['parent'], $definition['foreign_key'])) {
            $query->whereIn($definition['table'].'.'.$definition['foreign_key'], $this->scopedIds($definition['parent'], $request, $tenant, $filters));
        }
        foreach (['hospital_id', 'branch_id'] as $contextColumn) {
            $value = $request->attributes->get($contextColumn);
            if (is_string($value) && in_array($contextColumn, $columns, true)) $query->where($definition['table'].'.'.$contextColumn, $value);
        }
        foreach (['patient_id', 'encounter_id'] as $filter) {
            if (isset($filters[$filter]) && in_array($filter, $columns, true)) $query->where($definition['table'].'.'.$filter, $filters[$filter]);
        }
        return $query->select($definition['table'].'.id');
    }

    private function applyRequestFilters(Builder $query, array $definition, Request $request): void
    {
        $columns = Schema::getColumnListing($definition['table']);
        if ($request->filled('status') && in_array('status', $columns, true)) $query->where($definition['table'].'.status', $request->string('status')->toString());
        if (! $request->filled('q')) return;
        $term = '%'.$request->string('q')->toString().'%';
        $search = array_values(array_intersect($definition['search'] ?? [], $columns));
        if ($search === []) return;
        $query->where(function (Builder $builder) use ($search, $term, $definition): void {
            foreach ($search as $index => $column) {
                $index === 0
                    ? $builder->where($definition['table'].'.'.$column, 'ilike', $term)
                    : $builder->orWhere($definition['table'].'.'.$column, 'ilike', $term);
            }
        });
    }

    private function contextRequired(): array
    {
        return ['status' => 403, 'message' => 'Authorized tenant context is required.', 'code' => 'TENANT_CONTEXT_REQUIRED'];
    }

    private function portalBoundary(): array
    {
        return ['status' => 503, 'message' => 'Patient portal data is available only through the release- and patient-authorization boundary.', 'code' => 'PATIENT_PORTAL_RELEASE_BOUNDARY'];
    }

    private function notConfigured(string $resource, string $message = ''): array
    {
        return ['status' => 503, 'message' => $message !== '' ? $message : $resource.' requires a configured canonical clinical read resource; no empty dataset is being inferred.', 'code' => 'CLINICAL_READ_NOT_CONFIGURED'];
    }

    private function definitions(): array
    {
        $encounter = ['table' => 'encounters', 'columns' => ['id','tenant_id','encounter_reference','patient_id','hospital_id','branch_id','department_id','service_id','appointment_id','responsible_practitioner_id','encounter_type','status','disposition','starts_at','ends_at','created_by','version','created_at','updated_at'], 'search' => ['encounter_reference','encounter_type','status']];

        return [
            'encounters' => $encounter,
            'diagnosis-catalog' => ['table' => 'diagnosis_catalog', 'columns' => ['id','code_system_id','code','display_name','localized_name','parent_id','active','effective_from','effective_to'], 'search' => ['code','display_name','localized_name']],
            'chief-complaints' => ['table' => 'chief_complaints', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','complaint_text','onset_text','duration_text','severity_text','information_source','recorded_by','recorded_at'], 'search' => ['complaint_text']],
            'present-illness' => ['table' => 'present_illness_histories', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','narrative','structured_data','recorded_by','recorded_at'], 'search' => ['narrative']],
            'nursing-assessments' => ['table' => 'nursing_assessments', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','status','template_version','data','recorded_by','signed_at','signed_by','version','created_at','updated_at'], 'search' => ['status']],
            'observations' => ['table' => 'clinical_observations', 'columns' => ['id','tenant_id','encounter_id','patient_id','category','code','value_text','value_numeric','unit','effective_at','source','verification_status','recorded_by','version','created_at'], 'search' => ['category','code','value_text']],
            'vital-signs' => ['table' => 'vital_sign_measurements', 'parent' => 'observations', 'foreign_key' => 'observation_id', 'columns' => ['id','observation_id','measurement_type','value_numeric','unit','method','device_source','patient_position','measured_at','recorded_by','correction_of'], 'search' => ['measurement_type','unit']],
            'physical-examinations' => ['table' => 'physical_examinations', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','template_version','findings','narrative','recorded_by','recorded_at'], 'search' => ['narrative']],
            'clinical-assessments' => ['table' => 'clinical_assessments', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','narrative','uncertainty','recorded_by','recorded_at'], 'search' => ['narrative','uncertainty']],
            'diagnoses' => ['table' => 'encounter_diagnoses', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','diagnosis_id','diagnosis_type','description','certainty_status','recorded_by','recorded_at'], 'search' => ['description','diagnosis_type']],
            'clinical-notes' => ['table' => 'clinical_notes', 'columns' => ['id','tenant_id','encounter_id','note_type','status','author_id','current_version','signed_at','signed_by','created_at','updated_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['note_type','status']],
            'clinical-note-versions' => ['table' => 'clinical_note_versions', 'parent' => 'clinical-notes', 'foreign_key' => 'note_id', 'columns' => ['id','note_id','version','subjective','objective','assessment','plan','content_hash','created_by','created_at'], 'search' => ['subjective','objective','assessment','plan']],
            'orders' => ['table' => 'clinical_orders', 'columns' => ['id','tenant_id','encounter_id','patient_id','ordering_practitioner_id','order_type','status','indication','created_at','authorized_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['order_type','status','indication']],
            'clinical-orders' => ['table' => 'clinical_orders', 'columns' => ['id','tenant_id','encounter_id','patient_id','ordering_practitioner_id','order_type','status','indication','created_at','authorized_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['order_type','status','indication']],
            'treatment-plans' => ['table' => 'treatment_plans', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','status','objectives','interventions','education','monitoring','responsible_practitioner_id','review_date','created_by','created_at'], 'search' => ['status','objectives','interventions']],
            'referrals' => ['table' => 'clinical_referrals', 'columns' => ['id','tenant_id','encounter_id','patient_id','referring_practitioner_id','receiving_department_id','reason','urgency','status','created_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['reason','status']],
            'follow-ups' => ['table' => 'clinical_follow_ups', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','recommended_date','service_id','practitioner_id','reason','appointment_id','status'], 'search' => ['reason','status']],
            'clinical-access-events' => ['table' => 'clinical_access_events', 'columns' => ['id','tenant_id','encounter_id','patient_id','actor_id','action','outcome','request_id','created_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['action','outcome']],
            'clinical-problems' => ['table' => 'clinical_problems', 'columns' => ['id','tenant_id','patient_id','diagnosis_id','description','onset_date','status','certainty_status','responsible_practitioner_id','source_encounter_id','resolved_at','review_date','created_at','updated_at'], 'search' => ['description','status']],
            'problems' => ['table' => 'clinical_problems', 'columns' => ['id','tenant_id','patient_id','diagnosis_id','description','onset_date','status','certainty_status','responsible_practitioner_id','source_encounter_id','resolved_at','review_date','created_at','updated_at'], 'search' => ['description','status']],
            'clinical-tasks' => ['table' => 'clinical_tasks', 'columns' => ['id','tenant_id','patient_id','encounter_id','task_type','title','status','priority','assigned_to','due_at','completed_at','created_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['task_type','title','status']],
            'pending-results' => ['table' => 'pending_result_reviews', 'columns' => ['id','tenant_id','patient_id','encounter_id','clinical_order_id','responsible_reviewer_id','result_status','review_status','reviewed_at','follow_up_action'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['result_status','review_status']],
            'clinical-alerts' => ['table' => 'clinical_alert_events', 'columns' => ['id','tenant_id','patient_id','encounter_id','rule_id','category','status','created_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['category','status']],
            'immunizations' => ['table' => 'immunization_records', 'columns' => ['id','tenant_id','patient_id','catalog_id','vaccine_name','administered_on','dose_sequence','lot_number','manufacturer','administration_site','administering_practitioner_id','institution','information_source','verification_status','created_at'], 'search' => ['vaccine_name','manufacturer']],
            'surgical-history' => ['table' => 'patient_surgical_histories', 'columns' => ['id','tenant_id','patient_id','description','procedure_code','surgery_date','institution','performing_practitioner','indication','outcome','complications','information_source','verification_status'], 'search' => ['description','procedure_code']],
            'clinical-documents' => ['table' => 'clinical_document_versions', 'columns' => ['id','document_id','version','tenant_id','patient_id','category','source_institution','author_name','effective_at','verification_status','release_status','confidentiality','integrity_hash','created_at'], 'search' => ['category','source_institution','author_name']],
            'documents' => ['table' => 'clinical_document_versions', 'columns' => ['id','document_id','version','tenant_id','patient_id','category','source_institution','author_name','effective_at','verification_status','release_status','confidentiality','integrity_hash','created_at'], 'search' => ['category','source_institution','author_name']],
            'medications' => ['table' => 'medication_products', 'columns' => ['id','tenant_id','generic_name','brand_name','strength','dosage_form','route','unit','manufacturer','status','catalog_version','source_reference','verified_at','verified_by','created_at','updated_at'], 'search' => ['generic_name','brand_name','manufacturer']],
            'prescriptions' => ['table' => 'prescriptions', 'columns' => ['id','tenant_id','patient_id','encounter_id','prescriber_id','prescription_number','status','version','signed_at','signed_by','cancelled_at','created_at','updated_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['prescription_number','status']],
            'prescription-items' => ['table' => 'prescription_items', 'parent' => 'prescriptions', 'foreign_key' => 'prescription_id', 'columns' => ['id','prescription_id','product_id','medication_text','instructions','quantity','quantity_unit','route','frequency','duration','refills','status','created_at'], 'search' => ['medication_text','instructions','status']],
            'dispensings' => ['table' => 'dispensing_transactions', 'columns' => ['id','tenant_id','prescription_id','pharmacy_location_id','status','idempotency_key','prepared_by','verified_by','handed_over_by','created_at'], 'parent' => 'prescriptions', 'foreign_key' => 'prescription_id', 'search' => ['status']],
            'laboratory-tests' => ['table' => 'laboratory_tests', 'columns' => ['id','tenant_id','internal_code','name','localized_name','category_id','laboratory_section_id','result_type','reporting_unit','status','verification_status','active'], 'search' => ['internal_code','name','localized_name']],
            'laboratory-orders' => ['table' => 'laboratory_orders', 'columns' => ['id','tenant_id','order_number','patient_id','encounter_id','clinical_order_id','ordering_practitioner_id','laboratory_id','hospital_id','branch_id','priority','status','clinical_indication','ordered_at','signed_at','created_at'], 'search' => ['order_number','status','clinical_indication']],
            'laboratory-accessions' => ['table' => 'laboratory_accessions', 'columns' => ['id','tenant_id','order_id','accession_number','laboratory_id','status','created_at'], 'parent' => 'laboratory-orders', 'foreign_key' => 'order_id', 'search' => ['accession_number','status']],
            'specimens' => ['table' => 'specimens', 'columns' => ['id','tenant_id','specimen_identifier','accession_id','patient_id','specimen_type_id','container_id','status','collected_at','collector_id','collection_location','received_at','rejected_at','created_at'], 'search' => ['specimen_identifier','status']],
            'laboratory-test-executions' => ['table' => 'laboratory_test_executions', 'columns' => ['id','tenant_id','order_item_id','specimen_id','aliquot_id','workstation_id','instrument_id','technician_id','method_version','status','started_at','completed_at','created_at'], 'search' => ['status','method_version']],
            'laboratory-results' => ['table' => 'laboratory_observations', 'columns' => ['id','tenant_id','execution_id','component_id','specimen_id','value_text','value_numeric','original_value','unit','method','observed_at','status','interpretation_flag','provenance'], 'search' => ['value_text','status','interpretation_flag']],
            'laboratory-diagnostic-reports' => ['table' => 'laboratory_diagnostic_reports', 'columns' => ['id','tenant_id','report_number','patient_id','encounter_id','accession_id','ordering_practitioner_id','laboratory_id','status','version','signed_by','signed_at','released_at'], 'parent' => 'laboratory-accessions', 'foreign_key' => 'accession_id', 'search' => ['report_number','status']],
            'imaging-orders' => ['table' => 'imaging_orders', 'columns' => ['id','tenant_id','order_number','patient_id','encounter_id','ordering_practitioner_id','department_id','hospital_id','branch_id','priority','clinical_indication','clinical_history','status','signed_at','created_at'], 'search' => ['order_number','status','clinical_indication']],
            'radiology-accessions' => ['table' => 'radiology_accessions', 'columns' => ['id','tenant_id','order_id','accession_number','department_id','status','created_at'], 'parent' => 'imaging-orders', 'foreign_key' => 'order_id', 'search' => ['accession_number','status']],
            'dicom-studies' => ['table' => 'dicom_studies', 'columns' => ['id','tenant_id','study_instance_uid','patient_id','order_id','accession_id','modality_id','study_date','study_description','status','pacs_reference','source_provenance'], 'search' => ['study_instance_uid','study_description','status']],
            'dicom/studies' => ['table' => 'dicom_studies', 'columns' => ['id','tenant_id','study_instance_uid','patient_id','order_id','accession_id','modality_id','study_date','study_description','status','pacs_reference','source_provenance'], 'search' => ['study_instance_uid','study_description','status']],
            'radiology-reports' => ['table' => 'radiology_reports', 'columns' => ['id','tenant_id','report_number','patient_id','order_id','study_id','accession_id','procedure_id','responsible_radiologist_id','status','version','signed_at','signed_by','released_at'], 'parent' => 'imaging-orders', 'foreign_key' => 'order_id', 'search' => ['report_number','status']],
            'nursing-observations' => ['table' => 'nursing_observations', 'columns' => ['id','tenant_id','patient_id','encounter_id','observation_type','value_text','value_numeric','unit','measured_at','recorded_by','status'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['observation_type','value_text','status']],
            'nursing-care-plans' => ['table' => 'nursing_care_plans', 'columns' => ['id','tenant_id','patient_id','encounter_id','assessment_id','status','responsible_staff_id','review_at','approved_by'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['status']],
            'nursing/departments' => ['table' => 'nursing_department_settings', 'columns' => ['id','tenant_id','hospital_id','branch_id','department_id','code','english_name','myanmar_name','director_id','supervisor_id','status'], 'search' => ['code','english_name','myanmar_name']],
            'nursing/stations' => ['table' => 'nursing_stations', 'columns' => ['id','tenant_id','hospital_id','branch_id','nursing_department_id','ward_id','code','name','location','charge_nurse_id','status'], 'search' => ['code','name','location']],
            'nursing/staff' => ['table' => 'nursing_staff_profiles', 'columns' => ['id','tenant_id','user_id','practitioner_id','nursing_identifier','designation','registration_reference','license_status','employment_status','supervisor_id','status'], 'search' => ['nursing_identifier','designation','registration_reference']],
            'nursing/shifts' => ['table' => 'nursing_shifts', 'columns' => ['id','tenant_id','hospital_id','station_id','code','name','starts_at','ends_at','timezone','effective_from','effective_to','supervisor_id','status'], 'search' => ['code','name','status']],
            'nursing/shift-assignments' => ['table' => 'nursing_shift_assignments', 'columns' => ['id','tenant_id','staff_profile_id','shift_id','station_id','duty_date','status','supervisor_id','starts_at','ends_at'], 'search' => ['status']],
            'nursing/assessments' => ['table' => 'nursing_assessments', 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'columns' => ['id','encounter_id','status','template_version','data','recorded_by','signed_at','signed_by','version','created_at','updated_at'], 'search' => ['status']],
            'nursing/care-plans' => ['table' => 'nursing_care_plans', 'columns' => ['id','tenant_id','patient_id','encounter_id','assessment_id','status','responsible_staff_id','review_at','approved_by'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['status']],
            'nursing/tasks' => ['table' => 'nursing_task_occurrences', 'columns' => ['id','tenant_id','patient_id','encounter_id','task_type','source_reference','assigned_staff_id','due_at','status','completion_evidence','completed_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['task_type','source_reference','status']],
            'nursing/handoffs' => ['table' => 'nursing_handoffs', 'columns' => ['id','tenant_id','from_staff_id','to_staff_id','patient_id','encounter_id','content','status','submitted_at','acknowledged_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['status']],
            'nursing/escalations' => ['table' => 'nursing_escalation_events', 'columns' => ['id','tenant_id','patient_id','encounter_id','source_reference','reason','status','raised_by','acknowledged_by','resolved_at'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['reason','status']],
            'nursing/wounds' => ['table' => 'patient_wounds', 'columns' => ['id','tenant_id','patient_id','encounter_id','location_reference','identified_at','status'], 'parent' => 'encounters', 'foreign_key' => 'encounter_id', 'search' => ['location_reference','status']],
        ];
    }
}
