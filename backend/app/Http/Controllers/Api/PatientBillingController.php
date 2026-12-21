<?php

namespace App\Http\Controllers\Api;

use App\Services\PatientPortalScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Patient financial read boundary; payment posting remains canonical staff/provider workflow. */
final class PatientBillingController
{
    public function __construct(private readonly PatientPortalScope $scope) {}

    public function summary(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->forbidden($request);
        $accounts = $this->accounts($context)->get(['id','account_number','currency','status']);
        if ($accounts->isEmpty()) return $this->ok($request, ['available'=>false,'reason'=>'NO_AUTHORIZED_BILLING_ACCOUNT','summary'=>null]);
        $ids = $accounts->pluck('id')->all();
        $invoices = DB::table('patient_invoices')->where('tenant_id',$context['tenant_id'])->whereIn('account_id',$ids)->whereNotIn('status',['draft','voided'])->get(['id','total_amount','currency','status']);
        $payments = DB::table('payment_transactions')->where('tenant_id',$context['tenant_id'])->whereIn('account_id',$ids)->where('status','verified')->get(['amount','currency']);
        $deposits = DB::table('patient_deposits')->where('tenant_id',$context['tenant_id'])->whereIn('account_id',$ids)->whereIn('status',['held','available','partially_applied'])->get(['amount','currency','status']);
        return $this->ok($request, ['available'=>true,'accounts'=>$accounts,'summary'=>['invoice_count'=>$invoices->count(),'posted_total'=>$invoices->groupBy('currency')->map(fn($rows)=>(string)$rows->sum('total_amount')),'verified_payment_total'=>$payments->groupBy('currency')->map(fn($rows)=>(string)$rows->sum('amount')),'available_deposit_total'=>$deposits->groupBy('currency')->map(fn($rows)=>(string)$rows->sum('amount')),'currencies'=>$accounts->pluck('currency')->unique()->values()], 'financial_state'=>'canonical_posted_records_only']);
    }

    public function invoices(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $query = $this->invoiceQuery($context)->whereNotIn('i.status',['draft']);
        if ($request->filled('status')) $query->where('i.status',$request->string('status')->toString());
        if ($request->filled('q')) $query->where('i.invoice_number','ilike','%'.$request->string('q')->toString().'%');
        $rows = $query->orderByDesc('i.issued_at')->paginate($this->perPage($request), ['i.id','i.invoice_number','i.total_amount','i.tax_amount','i.currency','i.status','i.issued_at','a.account_number']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function invoice(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $invoice = $this->invoiceQuery($context)->where('i.id',$id)->whereNotIn('i.status',['draft'])->first(['i.id','i.invoice_number','i.total_amount','i.tax_amount','i.currency','i.status','i.issued_at','a.id as billing_account_id','a.account_number']);
        if (! $invoice) return $this->error($request,'Invoice is not available in this verified financial context.','NOT_FOUND',404);
        $items = DB::table('patient_invoice_items')->where('tenant_id',$context['tenant_id'])->where('invoice_id',$id)->get(['id','description','quantity','amount']);
        $allocations = DB::table('payment_allocations as a')->join('payment_transactions as p','p.id','=','a.payment_id')->where('a.tenant_id',$context['tenant_id'])->where('a.invoice_id',$id)->where('p.status','verified')->get(['a.id','a.amount','a.status','p.payment_reference','p.verified_at']);
        $insurance = DB::table('invoice_payer_allocations')->where('tenant_id',$context['tenant_id'])->where('invoice_id',$id)->where('status','verified')->get(['payer_type','payer_reference','amount','status']);
        return $this->ok($request,['invoice'=>$invoice,'items'=>$items,'verified_payment_allocations'=>$allocations,'verified_insurance_allocations'=>$insurance,'document'=>['available'=>false,'reason'=>'PRIVATE_INVOICE_PDF_SERVICE_NOT_CONFIGURED']]);
    }

    public function payments(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = $this->paymentQuery($context)->where('p.status','verified')->orderByDesc('p.verified_at')->paginate($this->perPage($request), ['p.id','p.payment_reference','p.amount','p.currency','p.status','p.verified_at','m.name as method_name','a.account_number']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function paymentDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = $this->paymentQuery($context)->where('p.id',$id)->where('p.status','verified')->first(['p.id','p.payment_reference','p.amount','p.currency','p.status','p.verified_at','m.name as method_name','a.account_number']);
        if (! $row) return $this->error($request,'Verified payment is not available in this financial context.','NOT_FOUND',404);
        $allocations = DB::table('payment_allocations')->where('tenant_id',$context['tenant_id'])->where('payment_id',$id)->whereIn('status',['allocated','applied','posted','verified','confirmed'])->get(['invoice_id','amount','status']);
        return $this->ok($request,['payment'=>$row,'allocations'=>$allocations,'receipt_available'=>DB::table('payment_receipts')->where('tenant_id',$context['tenant_id'])->where('payment_id',$id)->where('status','issued')->exists()]);
    }

    public function paymentMethods(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        return $this->ok($request,['available'=>false,'methods'=>[],'providers'=>['kbzpay'=>['status'=>'not_configured'],'wavepay'=>['status'=>'not_configured'],'ayapay'=>['status'=>'not_configured']],'message'=>'Live checkout is disabled until official merchant contracts, credentials and server-side verification are configured.']);
    }

    public function receipts(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = DB::table('payment_receipts as r')->join('payment_transactions as p','p.id','=','r.payment_id')->join('patient_billing_accounts as a','a.id','=','p.account_id')->where('r.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->where('r.status','issued')->where('p.status','verified')->orderByDesc('r.id')->paginate($this->perPage($request),['r.id','r.receipt_number','r.amount','r.currency','r.status','p.payment_reference','p.verified_at']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function receiptDetails(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $row = DB::table('payment_receipts as r')->join('payment_transactions as p','p.id','=','r.payment_id')->join('patient_billing_accounts as a','a.id','=','p.account_id')->where('r.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->where('r.id',$id)->where('r.status','issued')->where('p.status','verified')->first(['r.id','r.receipt_number','r.amount','r.currency','r.status','p.payment_reference','p.verified_at']);
        if (! $row) return $this->error($request,'Official receipt is not available in this financial context.','NOT_FOUND',404);
        return $this->ok($request,['receipt'=>$row,'document'=>['available'=>false,'reason'=>'PRIVATE_RECEIPT_PDF_SERVICE_NOT_CONFIGURED']]);
    }

    public function receiptDocument(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $exists = DB::table('payment_receipts as r')->join('payment_transactions as p','p.id','=','r.payment_id')->join('patient_billing_accounts as a','a.id','=','p.account_id')->where('r.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->where('r.id',$id)->where('r.status','issued')->where('p.status','verified')->exists();
        if (! $exists) return $this->error($request,'Official receipt is not available in this financial context.','NOT_FOUND',404);
        return $this->error($request,'Private payment receipt PDF streaming is not configured for this environment.','RECEIPT_PDF_NOT_CONFIGURED',503);
    }

    public function deposits(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = DB::table('patient_deposits as d')->join('patient_billing_accounts as a','a.id','=','d.account_id')->where('d.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->orderByDesc('d.id')->paginate($this->perPage($request),['d.id','d.deposit_reference','d.amount','d.currency','d.status','a.account_number']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function insurance(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $policies = DB::table('patient_insurance_policies as p')->join('insurance_providers as i','i.id','=','p.provider_id')->where('p.tenant_id',$context['tenant_id'])->whereIn('p.patient_id',$context['patient_ids'])->get(['p.id','i.name as provider_name','p.policy_number','p.status','p.priority']);
        $claims = DB::table('insurance_claims as c')->leftJoin('insurance_providers as i','i.id','=','c.provider_id')->leftJoin('patient_billing_accounts as a','a.id','=','c.account_id')->where('c.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->get(['c.id','c.claim_number','i.name as provider_name','c.amount','c.currency','c.status','c.created_at']);
        return $this->ok($request,['available'=>($policies->isNotEmpty()||$claims->isNotEmpty()),'policies'=>$policies,'claims'=>$claims,'message'=>'Eligibility and claim status are shown from canonical insurance records; pending claims do not reduce patient responsibility.']);
    }

    public function refunds(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $rows = DB::table('refund_requests as r')->leftJoin('patient_billing_accounts as a','a.id','=','r.account_id')->where('r.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids'])->orderByDesc('r.id')->paginate($this->perPage($request),['r.id','r.amount','r.currency','r.reason','r.status']);
        return $this->paginated($request,$rows->items(),$rows);
    }

    public function refundRequest(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        return $this->error($request,'Refund submission is disabled until the approved financial refund workflow and idempotency controls are configured. No refund request was created.','REFUND_WORKFLOW_NOT_CONFIGURED',503);
    }

    public function paymentIntent(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        return $this->error($request,'No verified KBZPay, WavePay or AYA Pay merchant integration is configured. No payment intent was created.','PAYMENT_PROVIDER_NOT_CONFIGURED',503);
    }

    public function document(Request $request, string $id): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->forbidden($request);
        $exists = $this->invoiceQuery($context)->where('i.id',$id)->whereNotIn('i.status',['draft'])->exists();
        if (! $exists) return $this->error($request,'Invoice is not available in this verified financial context.','NOT_FOUND',404);
        return $this->error($request,'Private invoice PDF streaming is not configured for this environment.','INVOICE_PDF_NOT_CONFIGURED',503);
    }

    private function context(Request $request): ?array { return $this->scope->resolve($request); }
    private function accounts(array $context) { return DB::table('patient_billing_accounts')->where('tenant_id',$context['tenant_id'])->whereIn('patient_id',$context['patient_ids']); }
    private function invoiceQuery(array $context) { return DB::table('patient_invoices as i')->join('patient_billing_accounts as a','a.id','=','i.account_id')->where('i.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids']); }
    private function paymentQuery(array $context) { return DB::table('payment_transactions as p')->join('patient_billing_accounts as a','a.id','=','p.account_id')->leftJoin('payment_methods as m','m.id','=','p.method_id')->where('p.tenant_id',$context['tenant_id'])->whereIn('a.patient_id',$context['patient_ids']); }
    private function perPage(Request $request): int { return min(max($request->integer('per_page',25),1),100); }
    private function paginated(Request $request,mixed $data,mixed $rows): JsonResponse { return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>$rows->currentPage(),'per_page'=>$rows->perPage(),'total'=>$rows->total(),'last_page'=>$rows->lastPage()]]]); }
    private function ok(Request $request,mixed $data,int $status=200): JsonResponse { return response()->json(['success'=>true,'data'=>$data,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
    private function error(Request $request,string $message,string $code,int $status): JsonResponse { return response()->json(['success'=>false,'message'=>$message,'code'=>$code,'meta'=>['request_id'=>$request->header('X-Request-ID')]],$status); }
    private function forbidden(Request $request): JsonResponse { return $this->error($request,'A verified, active patient portal identity is required.','PATIENT_PORTAL_FORBIDDEN',403); }
}
