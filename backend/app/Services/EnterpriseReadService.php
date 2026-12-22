<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Tenant-scoped enterprise catalog access and governed master-data creation. */
class EnterpriseReadService
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function paginate(Request $request, string $resource): array
    {
        $tenant = $this->tenantContext->id($request);
        if ($tenant === null) return ['status' => 403, 'message' => 'Authorized tenant context is required.', 'code' => 'WORKSPACE_CONTEXT_REQUIRED'];
        $definition = $this->definitions()[$resource] ?? null;
        if ($definition === null) return ['status' => 503, 'message' => "{$resource} requires the configured enterprise service; no empty dataset is being inferred.", 'code' => 'ENTERPRISE_SERVICE_NOT_CONFIGURED'];

        $query = DB::table($definition['table'])->where('tenant_id', $tenant);
        if (($definition['workspace'] ?? false) && is_string($request->attributes->get('hospital_id'))) {
            $query->where('hospital_id', $request->attributes->get('hospital_id'));
        }
        if (($definition['workspace'] ?? false) && is_string($request->attributes->get('branch_id')) && in_array('branch_id', $definition['columns'], true)) {
            $query->where('branch_id', $request->attributes->get('branch_id'));
        }
        if ($request->filled('status') && in_array('status', $definition['columns'], true)) $query->where('status', $request->string('status')->toString());
        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $searchable = array_intersect($definition['search'], $definition['columns']);
            $query->where(function ($builder) use ($searchable, $term): void {
                foreach ($searchable as $index => $column) $index === 0 ? $builder->where($column, 'ilike', $term) : $builder->orWhere($column, 'ilike', $term);
            });
        }
        $order = in_array('created_at', $definition['columns'], true) ? 'created_at' : $definition['columns'][1];
        /** @var LengthAwarePaginator $rows */
        $rows = $query->orderByDesc($order)->paginate(min(max($request->integer('per_page', 25), 1), 100), $definition['columns']);
        return ['status' => 200, 'definition' => $definition, 'rows' => $rows];
    }

    public function find(Request $request, string $resource, string $id): array
    {
        $tenant = $this->tenantContext->id($request);
        if ($tenant === null) return ['status' => 403, 'message' => 'Authorized tenant context is required.', 'code' => 'WORKSPACE_CONTEXT_REQUIRED'];
        $definition = $this->definitions()[$resource] ?? null;
        if ($definition === null) return ['status' => 503, 'message' => "{$resource} requires the configured enterprise service; no record lookup is inferred.", 'code' => 'ENTERPRISE_SERVICE_NOT_CONFIGURED'];
        $query = DB::table($definition['table'])->where('tenant_id', $tenant)->where('id', $id);
        if (($definition['workspace'] ?? false) && is_string($request->attributes->get('hospital_id'))) $query->where('hospital_id', $request->attributes->get('hospital_id'));
        $row = $query->first($definition['columns']);
        return $row === null ? ['status' => 404, 'message' => "{$resource} record is not available.", 'code' => 'NOT_FOUND'] : ['status' => 200, 'definition' => $definition, 'row' => $row];
    }

    /** Create only governed master data; transactional writes remain behind approval workflows. */
    public function create(Request $request, string $resource): array
    {
        $tenant = $this->tenantContext->id($request);
        if ($tenant === null) return ['status' => 403, 'message' => 'Authorized tenant context is required.', 'code' => 'WORKSPACE_CONTEXT_REQUIRED'];
        $definition = $this->writeDefinitions()[$resource] ?? null;
        if ($definition === null) return ['status' => 503, 'message' => "{$resource} requires an approved transactional workflow; no record was created.", 'code' => 'ENTERPRISE_WRITE_NOT_CONFIGURED'];
        $values = $request->only($definition['fields']);
        foreach ($definition['required'] as $field) {
            if (!array_key_exists($field, $values) || $values[$field] === null || $values[$field] === '') return ['status' => 422, 'message' => "The {$field} field is required.", 'code' => 'VALIDATION_ERROR'];
        }
        if (array_key_exists('status', $values) && !in_array($values['status'], ['draft', 'active', 'inactive'], true)) return ['status' => 422, 'message' => 'New master records may only start in draft, active or inactive status.', 'code' => 'INVALID_STATUS'];
        try {
            $id = (string) Str::uuid();
            DB::transaction(fn () => DB::table($definition['table'])->insert(['id' => $id, 'tenant_id' => $tenant] + $values));
            return ['status' => 201, 'row' => DB::table($definition['table'])->where('tenant_id', $tenant)->where('id', $id)->first()];
        } catch (\Illuminate\Database\QueryException $exception) {
            $duplicate = str_contains(strtolower($exception->getMessage()), 'duplicate') || str_contains(strtolower($exception->getMessage()), 'unique');
            return ['status' => $duplicate ? 409 : 422, 'message' => $duplicate ? 'A record with the same tenant-scoped identifier already exists.' : 'The record could not be created.', 'code' => $duplicate ? 'DUPLICATE_RECORD' : 'DATABASE_VALIDATION_ERROR'];
        }
    }

    /** Return database aggregates only; missing data is represented as zero. */
    public function dashboard(Request $request, string $domain): array
    {
        $tenant = $this->tenantContext->id($request);
        if ($tenant === null) return ['status' => 403, 'message' => 'Authorized tenant context is required.', 'code' => 'WORKSPACE_CONTEXT_REQUIRED'];
        $count = fn (string $table, array $where = []) => (int) DB::table($table)->where('tenant_id', $tenant)->where($where)->count();
        $sum = fn (string $table, string $column, array $where = []) => (string) (DB::table($table)->where('tenant_id', $tenant)->where($where)->sum($column) ?? '0');
        $data = match ($domain) {
            'billing' => $this->billingDashboard($tenant),
            'finance' => ['posted_journals' => $count('accounting_journal_entries', ['status' => 'posted']), 'ledger_debits' => $sum('accounting_ledger_entries', 'debit_amount'), 'ledger_credits' => $sum('accounting_ledger_entries', 'credit_amount'), 'open_periods' => $count('accounting_periods', ['status' => 'open']), 'accounts' => $count('accounting_accounts', ['status' => 'active'])],
            'hr' => ['employees' => $count('employees'), 'active_employees' => $count('employees', ['employment_status' => 'active']), 'attendance_records' => $count('attendance_daily_records'), 'open_leave_requests' => $count('employee_leave_requests', ['status' => 'requested']), 'payroll_runs' => $count('payroll_runs')],
            'inventory' => ['active_items' => $count('inventory_items', ['status' => 'active']), 'on_hand_quantity' => $sum('inventory_balance_projections', 'on_hand_quantity'), 'available_quantity' => $sum('inventory_balance_projections', 'available_quantity'), 'low_stock_items' => $count('inventory_reorder_policies', ['status' => 'active']), 'pending_receipts' => $count('goods_receipts', ['status' => 'draft']), 'expired_lots' => (int) DB::table('inventory_lots')->where('tenant_id', $tenant)->where('expiry_at', '<', now())->count()],
            default => null,
        };
        return $data === null ? ['status' => 404, 'message' => 'Dashboard is not available for this domain.', 'code' => 'DASHBOARD_NOT_FOUND'] : ['status' => 200, 'data' => $data];
    }

    private function writeDefinitions(): array
    {
        return [
            'inventory/items' => ['table' => 'inventory_items', 'fields' => ['code','name','category_id','item_type_id','base_unit_id','clinical_link_reference','tracking_policy','status'], 'required' => ['code','name']],
            'suppliers' => ['table' => 'suppliers', 'fields' => ['supplier_number','legal_name','status','verification_status'], 'required' => ['supplier_number','legal_name']],
            'warehouses' => ['table' => 'warehouses', 'fields' => ['hospital_id','branch_id','code','name','warehouse_type','status'], 'required' => ['code','name']],
            'billing/services' => ['table' => 'billing_services', 'fields' => ['category_id','code','english_name','myanmar_name','billing_unit','trigger_reference','status'], 'required' => ['code','english_name']],
            'billing/price-lists' => ['table' => 'billing_price_lists', 'fields' => ['code','name','currency','status'], 'required' => ['code','name','currency']],
            'insurance/providers' => ['table' => 'insurance_providers', 'fields' => ['code','name','status','verification_status'], 'required' => ['code','name']],
            'finance/entities' => ['table' => 'accounting_entities', 'fields' => ['code','legal_name','functional_currency','status'], 'required' => ['code','legal_name','functional_currency']],
            'finance/books' => ['table' => 'accounting_books', 'fields' => ['entity_id','code','name','status'], 'required' => ['entity_id','code','name']],
            'finance/accounts' => ['table' => 'accounting_accounts', 'fields' => ['book_id','group_id','code','name','account_class','normal_balance','status'], 'required' => ['book_id','code','name','account_class','normal_balance']],
            'hr/employees' => ['table' => 'employees', 'fields' => ['employee_number','user_id','practitioner_id','english_name','myanmar_name','preferred_name','employment_status','joining_date','department_reference','position_id','primary_hospital_id','primary_branch_id','status'], 'required' => ['employee_number','english_name']],
        ];
    }

    /**
     * Calculate invoice state from posted invoices and verified allocations.
     * Counting every `issued` invoice as unpaid was incorrect once an invoice
     * had a verified payment allocation, and could expose an overstated AR
     * metric to staff dashboards.
     */
    private function billingDashboard(string $tenant): array
    {
        $posted = DB::table('patient_invoices as i')
            ->where('i.tenant_id', $tenant)
            ->whereNotIn('i.status', ['draft', 'voided']);
        $allocationStatuses = ['allocated', 'applied', 'posted', 'verified', 'confirmed'];
        $verifiedAllocations = DB::table('payment_allocations as a')
            ->join('payment_transactions as p', 'p.id', '=', 'a.payment_id')
            ->where('a.tenant_id', $tenant)
            ->where('p.tenant_id', $tenant)
            ->where('p.status', 'verified')
            ->whereIn('a.status', $allocationStatuses)
            ->whereNotNull('a.invoice_id')
            ->select('a.invoice_id', DB::raw('SUM(a.amount) AS allocated_amount'))
            ->groupBy('a.invoice_id');

        $unpaid = (clone $posted)
            ->leftJoinSub($verifiedAllocations, 'pa', 'pa.invoice_id', '=', 'i.id')
            ->whereRaw('i.total_amount > COALESCE(pa.allocated_amount, 0)')
            ->count('i.id');
        $partiallyPaid = (clone $posted)
            ->leftJoinSub($verifiedAllocations, 'pa', 'pa.invoice_id', '=', 'i.id')
            ->whereRaw('COALESCE(pa.allocated_amount, 0) > 0')
            ->whereRaw('COALESCE(pa.allocated_amount, 0) < i.total_amount')
            ->count('i.id');

        return [
            'total_billed' => (string) ((clone $posted)->sum('i.total_amount') ?? '0'),
            'payments_received' => (string) (DB::table('payment_transactions')->where('tenant_id', $tenant)->where('status', 'verified')->sum('amount') ?? '0'),
            'unpaid_invoices' => $unpaid,
            'partially_paid_invoices' => $partiallyPaid,
            'pending_refunds' => (int) DB::table('refund_requests')->where('tenant_id', $tenant)->where('status', 'requested')->count(),
            'insurance_receivables' => (string) (DB::table('insurance_claims')->where('tenant_id', $tenant)->where('status', 'submitted')->sum('amount') ?? '0'),
            'financial_basis' => 'posted invoices minus verified payment allocations',
        ];
    }

    private function definitions(): array
    {
        return [
            'inventory/items' => ['table' => 'inventory_items', 'columns' => ['id','tenant_id','code','name','category_id','item_type_id','base_unit_id','status','version'], 'search' => ['code','name']],
            'inventory/categories' => ['table' => 'inventory_item_categories', 'columns' => ['id','tenant_id','code','name','status'], 'search' => ['code','name']],
            'inventory/units' => ['table' => 'inventory_units', 'columns' => ['id','tenant_id','code','name','status'], 'search' => ['code','name']],
            'inventory/lots' => ['table' => 'inventory_lots', 'columns' => ['id','tenant_id','item_id','lot_number','expiry_at','status'], 'search' => ['lot_number']],
            'suppliers' => ['table' => 'suppliers', 'columns' => ['id','tenant_id','supplier_number','legal_name','status','verification_status'], 'search' => ['supplier_number','legal_name']],
            'warehouses' => ['table' => 'warehouses', 'columns' => ['id','tenant_id','hospital_id','branch_id','code','name','warehouse_type','status'], 'search' => ['code','name'], 'workspace' => true],
            'purchase-requisitions' => ['table' => 'purchase_requisitions', 'columns' => ['id','tenant_id','requisition_number','requested_by','budget_id','status','created_at'], 'search' => ['requisition_number']],
            'purchase-orders' => ['table' => 'purchase_orders', 'columns' => ['id','tenant_id','po_number','supplier_id','requisition_id','currency','total_amount','status'], 'search' => ['po_number']],
            'goods-receipts' => ['table' => 'goods_receipts', 'columns' => ['id','tenant_id','receipt_number','purchase_order_id','warehouse_id','status','received_at'], 'search' => ['receipt_number']],
            'supplier-invoices' => ['table' => 'supplier_invoices', 'columns' => ['id','tenant_id','supplier_id','purchase_order_id','invoice_number','amount','currency','status'], 'search' => ['invoice_number']],
            'billing/services' => ['table' => 'billing_services', 'columns' => ['id','tenant_id','category_id','code','english_name','myanmar_name','billing_unit','status'], 'search' => ['code','english_name','myanmar_name']],
            'billing/price-lists' => ['table' => 'billing_price_lists', 'columns' => ['id','tenant_id','code','name','currency','status'], 'search' => ['code','name']],
            'billing/accounts' => ['table' => 'patient_billing_accounts', 'columns' => ['id','tenant_id','account_number','patient_id','currency','status'], 'search' => ['account_number']],
            'billing/charges' => ['table' => 'billing_charges', 'columns' => ['id','tenant_id','account_id','service_id','quantity','amount','currency','status','posted_at'], 'search' => []],
            'billing/invoices' => ['table' => 'patient_invoices', 'columns' => ['id','tenant_id','account_id','invoice_number','total_amount','tax_amount','currency','status','issued_at'], 'search' => ['invoice_number']],
            'payments' => ['table' => 'payment_transactions', 'columns' => ['id','tenant_id','intent_id','account_id','payment_reference','method_id','amount','currency','status','verified_at'], 'search' => ['payment_reference']],
            'insurance/providers' => ['table' => 'insurance_providers', 'columns' => ['id','tenant_id','code','name','status','verification_status'], 'search' => ['code','name']],
            'insurance/plans' => ['table' => 'insurance_plans', 'columns' => ['id','tenant_id','provider_id','plan_code','name','status'], 'search' => ['plan_code','name']],
            'insurance/claims' => ['table' => 'insurance_claims', 'columns' => ['id','tenant_id','claim_number','provider_id','account_id','invoice_id','amount','currency','status','created_at'], 'search' => ['claim_number']],
            'corporate/customers' => ['table' => 'corporate_customers', 'columns' => ['id','tenant_id','code','legal_name','status'], 'search' => ['code','legal_name']],
            'finance/entities' => ['table' => 'accounting_entities', 'columns' => ['id','tenant_id','code','legal_name','status'], 'search' => ['code','legal_name']],
            'finance/books' => ['table' => 'accounting_books', 'columns' => ['id','tenant_id','entity_id','code','name','status'], 'search' => ['code','name']],
            'finance/accounts' => ['table' => 'accounting_accounts', 'columns' => ['id','tenant_id','book_id','code','name','account_class','status'], 'search' => ['code','name']],
            'finance/periods' => ['table' => 'accounting_periods', 'columns' => ['id','tenant_id','fiscal_year_id','code','starts_on','ends_on','status'], 'search' => ['code','status']],
            'finance/journals' => ['table' => 'accounting_journal_entries', 'columns' => ['id','tenant_id','book_id','journal_number','journal_date','status','created_at'], 'search' => ['journal_number']],
            'finance/general-ledger' => ['table' => 'accounting_ledger_entries', 'columns' => ['id','tenant_id','journal_id','journal_line_id','entity_id','book_id','period_id','account_id','debit_amount','credit_amount','posted_at'], 'search' => []],
            'hr/employees' => ['table' => 'employees', 'columns' => ['id','tenant_id','employee_number','english_name','myanmar_name','employment_status','status','joining_date'], 'search' => ['employee_number','english_name','myanmar_name']],
            'hr/positions' => ['table' => 'job_positions', 'columns' => ['id','tenant_id','code','title','status'], 'search' => ['code','title']],
            'hr/attendance' => ['table' => 'attendance_daily_records', 'columns' => ['id','tenant_id','employee_id','duty_date','status','created_at'], 'search' => ['status']],
            'hr/shifts' => ['table' => 'shift_templates', 'columns' => ['id','tenant_id','code','name','status'], 'search' => ['code','name']],
            'hr/rosters' => ['table' => 'duty_rosters', 'columns' => ['id','tenant_id','roster_number','hospital_id','department_reference','period_start','period_end','status'], 'search' => ['roster_number','status'], 'workspace' => true],
            'hr/leave/requests' => ['table' => 'employee_leave_requests', 'columns' => ['id','tenant_id','employee_id','leave_type_id','starts_on','ends_on','status'], 'search' => ['status']],
            'hr/payroll/periods' => ['table' => 'payroll_periods', 'columns' => ['id','tenant_id','period_code','starts_on','ends_on','status'], 'search' => ['period_code','status']],
            'hr/payroll/runs' => ['table' => 'payroll_runs', 'columns' => ['id','tenant_id','period_id','status','created_at'], 'search' => ['status']],
            'hr/payroll/payslips' => ['table' => 'payroll_payslips', 'columns' => ['id','tenant_id','employee_record_id','payslip_number','status'], 'search' => ['payslip_number']],
            'assets' => ['table' => 'assets', 'columns' => ['id','tenant_id','category_id','asset_number','name','asset_type','status','serial_number','manufacturer','model','acquired_on','created_at'], 'search' => ['asset_number','name','serial_number']],
            'biomedical/equipment' => ['table' => 'medical_equipment', 'columns' => ['id','tenant_id','asset_id','device_class','risk_level','clinical_use','safety_status','commissioning_status'], 'search' => ['device_class','clinical_use']],
            'maintenance/work-orders' => ['table' => 'maintenance_work_orders', 'columns' => ['id','tenant_id','asset_id','equipment_id','request_reference','priority','status','description','created_at'], 'search' => ['request_reference','description']],
            'facilities/buildings' => ['table' => 'facility_buildings', 'columns' => ['id','tenant_id','branch_id','code','name','status'], 'search' => ['code','name']],
            'fixed-assets' => ['table' => 'fixed_asset_records', 'columns' => ['id','tenant_id','asset_id','capitalization_status','book_value','currency_code','accounting_reference'], 'search' => ['accounting_reference']],
        ];
    }
}
