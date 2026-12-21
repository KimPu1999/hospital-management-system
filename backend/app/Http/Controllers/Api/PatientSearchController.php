<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Query-level authorized search. Private query text never enters URLs or audit metadata. */
final class PatientSearchController
{
    private const CATEGORIES = ['all', 'hospitals', 'doctors', 'appointments', 'records', 'medications', 'diagnostics', 'billing', 'notifications', 'support', 'pages'];

    public function search(Request $request): JsonResponse
    {
        $context = $this->context($request);
        if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['query' => 'required|string|min:1|max:120', 'category' => 'sometimes|in:'.implode(',', self::CATEGORIES), 'status' => 'nullable|string|max:32', 'date_from' => 'nullable|date', 'date_to' => 'nullable|date|after_or_equal:date_from', 'page' => 'sometimes|integer|min:1|max:10000', 'per_page' => 'sometimes|integer|min:1|max:50']);
        $query = trim(preg_replace('/\s+/u', ' ', $data['query']) ?: '');
        if ($query === '') return $this->ok($request, ['results' => [], 'counts' => [], 'query' => '', 'available_categories' => self::CATEGORIES]);
        if ($this->throttled($request, $context['account_id'])) return $this->error($request, 'Search is temporarily throttled. Please try again shortly.', 'SEARCH_THROTTLED', 429);
        $results = $this->collectResults($context, $query, $data['category'] ?? 'all', $data);
        $results = $results->sort(function (array $a, array $b) use ($query): int { $score = ($b['score'] <=> $a['score']); return $score !== 0 ? $score : strcmp((string) $a['title'], (string) $b['title']); })->values();
        $counts = $results->groupBy('category')->map->count()->all();
        $page = max((int) ($data['page'] ?? 1), 1); $perPage = min(max((int) ($data['per_page'] ?? 20), 1), 50); $slice = $results->slice(($page - 1) * $perPage, $perPage)->values();
        $this->saveHistoryIfEnabled($context, $query, $data['category'] ?? 'all');
        return $this->ok($request, ['results' => $slice, 'counts' => $counts, 'query' => $query, 'category' => $data['category'] ?? 'all', 'meta' => ['returned' => $slice->count(), 'total_bounded' => $results->count(), 'page' => $page, 'per_page' => $perPage, 'last_page' => max((int) ceil($results->count() / $perPage), 1), 'count_scope' => 'authorized bounded result set']]);
    }

    public function suggestions(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['query' => 'required|string|min:1|max:80', 'category' => 'sometimes|in:'.implode(',', self::CATEGORIES)]);
        $query = trim(preg_replace('/\s+/u', ' ', $data['query']) ?: '');
        if ($query === '' || mb_strlen($query) < 2) return $this->ok($request, ['suggestions' => []]);
        if ($this->throttled($request, $context['account_id'].'-suggestions')) return $this->error($request, 'Search suggestions are temporarily throttled.', 'SEARCH_THROTTLED', 429);
        $results = $this->collectResults($context, $query, $data['category'] ?? 'all', [])->sortByDesc('score')->unique(fn (array $row) => $row['category'].'-'.$row['reference'])->take(8)->values();
        return $this->ok($request, ['suggestions' => $results->map(fn (array $row) => ['category' => $row['category'], 'reference' => $row['reference'], 'title' => $row['title'], 'href' => $row['href']])->values()]);
    }

    public function categories(Request $request): JsonResponse
    {
        if (! $this->context($request)) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        return $this->ok($request, ['categories' => [
            ['id' => 'all', 'label' => 'All categories', 'label_my' => 'အမျိုးအစားအားလုံး'], ['id' => 'hospitals', 'label' => 'Hospitals', 'label_my' => 'ဆေးရုံများ'], ['id' => 'doctors', 'label' => 'Doctors', 'label_my' => 'ဆရာဝန်များ'], ['id' => 'appointments', 'label' => 'Appointments', 'label_my' => 'ရက်ချိန်းများ'], ['id' => 'records', 'label' => 'Medical records', 'label_my' => 'ဆေးမှတ်တမ်းများ'], ['id' => 'medications', 'label' => 'Prescriptions', 'label_my' => 'ဆေးညွှန်းများ'], ['id' => 'diagnostics', 'label' => 'Diagnostics', 'label_my' => 'စမ်းသပ်စစ်ဆေးမှုများ'], ['id' => 'billing', 'label' => 'Billing', 'label_my' => 'ငွေစာရင်း'], ['id' => 'notifications', 'label' => 'Notifications', 'label_my' => 'အသိပေးချက်များ'], ['id' => 'support', 'label' => 'Support', 'label_my' => 'အကူအညီ'],
        ]]);
    }

    public function navigation(Request $request): JsonResponse
    {
        if (! $this->context($request)) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        return $this->ok($request, ['pages' => $this->pages()]);
    }

    public function history(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $preference = DB::table('patient_search_preferences')->where('portal_account_id', $context['account_id'])->first(['history_enabled']);
        if (! $preference?->history_enabled) return $this->ok($request, ['enabled' => false, 'history' => []]);
        $rows = DB::table('patient_search_history')->where('portal_account_id', $context['account_id'])->orderByDesc('created_at')->limit(30)->get(['id', 'query_ciphertext', 'category', 'created_at']);
        $history = $rows->map(function (object $row): ?array { try { return ['id' => (string) $row->id, 'query' => Crypt::decryptString($row->query_ciphertext), 'category' => $row->category, 'created_at' => $row->created_at]; } catch (\Throwable) { return null; } })->filter()->values();
        return $this->ok($request, ['enabled' => true, 'history' => $history]);
    }

    public function deleteHistory(Request $request, ?string $id = null): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $query = DB::table('patient_search_history')->where('portal_account_id', $context['account_id']); if ($id) $query->where('id', $id); $deleted = $query->delete();
        return $this->ok($request, ['deleted' => $deleted, 'scope' => $id ? 'single' : 'all']);
    }

    public function preferences(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $row = DB::table('patient_search_preferences')->where('portal_account_id', $context['account_id'])->first(['history_enabled', 'updated_at']);
        return $this->ok($request, ['preferences' => ['history_enabled' => (bool) ($row?->history_enabled ?? false), 'updated_at' => $row?->updated_at]]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $context = $this->context($request); if (! $context) return $this->error($request, 'A verified, active patient portal identity is required.', 'PATIENT_PORTAL_FORBIDDEN', 403);
        $data = $request->validate(['history_enabled' => 'required|boolean']);
        DB::table('patient_search_preferences')->updateOrInsert(['portal_account_id' => $context['account_id']], ['tenant_id' => $context['tenant_id'], 'history_enabled' => $data['history_enabled'], 'updated_at' => now()]);
        if (! $data['history_enabled']) DB::table('patient_search_history')->where('portal_account_id', $context['account_id'])->delete();
        return $this->preferences($request);
    }

    private function collectResults(array $context, string $query, string $category, array $filters): \Illuminate\Support\Collection
    {
        $categories = $category === 'all' ? ['pages', 'hospitals', 'doctors', 'appointments', 'records', 'medications', 'diagnostics', 'billing', 'notifications', 'support'] : [$category];
        $results = collect(); foreach ($categories as $type) { $method = 'search'.Str::studly($type); if (method_exists($this, $method)) $results = $results->merge($this->{$method}($context, $query, $filters)); }
        return $results->take(250)->values();
    }

    private function searchPages(array $context, string $query, array $filters): array
    {
        return collect($this->pages())->filter(fn (array $page) => $this->matches($query, [$page['label'], $page['label_my'], implode(' ', $page['aliases'])]))->map(fn (array $page) => ['category' => 'pages', 'reference' => $page['id'], 'title' => $page['label'], 'description' => $page['label_my'], 'date' => null, 'hospital' => null, 'href' => $page['href'], 'score' => $this->score($query, $page['label'].' '.$page['label_my'].' '.implode(' ', $page['aliases']))])->values()->all();
    }

    private function searchHospitals(array $context, string $query, array $filters): array
    {
        $rows = DB::table('hospitals as h')->where('h.tenant_id', $context['tenant_id'])->where(fn ($q) => $this->likeColumns($q, $query, ['h.name', 'h.code'])->orWhereExists(fn ($branch) => $branch->select(DB::raw(1))->from('branches as b')->whereColumn('b.hospital_id', 'h.id')->where('b.tenant_id', $context['tenant_id'])->where(fn ($b) => $this->likeColumns($b, $query, ['b.name', 'b.code']))))->limit(25)->get(['h.id', 'h.name', 'h.code']);
        return $rows->map(fn ($row) => $this->result('hospitals', $row->id, $row->name, 'Published hospital directory entry', null, '/hospitals', $query, $row->name.' '.$row->code))->all();
    }

    private function searchDoctors(array $context, string $query, array $filters): array
    {
        $rows = DB::table('practitioners as p')->leftJoin('hospitals as h', 'h.id', '=', 'p.primary_hospital_id')->where('p.tenant_id', $context['tenant_id'])->where('p.status', 'active')->where(fn ($q) => $this->likeColumns($q, $query, ['p.english_full_name', 'p.myanmar_full_name', 'p.doctor_code', 'p.professional_title']))->limit(25)->get(['p.id', 'p.english_full_name', 'p.myanmar_full_name', 'p.doctor_code', 'h.name as hospital_name']);
        return $rows->map(fn ($row) => $this->result('doctors', $row->id, $row->english_full_name ?: ($row->myanmar_full_name ?: 'Published doctor'), $row->myanmar_full_name ?: ($row->hospital_name ?: 'Verified doctor directory entry'), null, '/doctors', $query, trim($row->english_full_name.' '.$row->myanmar_full_name.' '.$row->doctor_code)))->all();
    }

    private function searchAppointments(array $context, string $query, array $filters): array
    {
        $rows = DB::table('appointments as a')->leftJoin('practitioners as p', 'p.id', '=', 'a.practitioner_id')->leftJoin('hospitals as h', 'h.id', '=', 'a.hospital_id')->where('a.tenant_id', $context['tenant_id'])->whereIn('a.patient_id', $context['patient_ids'])->where(fn ($q) => $this->likeColumns($q, $query, ['a.appointment_reference', 'a.appointment_type', 'a.status', 'p.english_full_name', 'p.myanmar_full_name', 'h.name']))->when($filters['status'] ?? null, fn ($q, $status) => $q->where('a.status', $status))->when($filters['date_from'] ?? null, fn ($q, $date) => $q->where('a.starts_at', '>=', $date))->when($filters['date_to'] ?? null, fn ($q, $date) => $q->where('a.starts_at', '<=', $date))->orderByDesc('a.starts_at')->limit(25)->get(['a.id', 'a.appointment_reference', 'a.appointment_type', 'a.status', 'a.starts_at', 'p.english_full_name', 'h.name as hospital_name']);
        return $rows->map(fn ($row) => $this->result('appointments', $row->id, $row->appointment_reference, trim(($row->appointment_type ?: 'Appointment').' · '.($row->status ?: '')), $row->starts_at, '/appointments', $query, $row->appointment_reference.' '.$row->appointment_type.' '.$row->status.' '.$row->english_full_name.' '.$row->hospital_name))->all();
    }

    private function searchRecords(array $context, string $query, array $filters): array
    {
        $rows = DB::table('encounters as e')->join('clinical_record_releases as r', function ($join): void { $join->on('r.resource_id', '=', 'e.id')->whereIn('r.resource_type', ['encounter', 'opd_encounter'])->where('r.release_status', 'released'); })->leftJoin('hospitals as h', 'h.id', '=', 'e.hospital_id')->where('e.tenant_id', $context['tenant_id'])->whereIn('e.patient_id', $context['patient_ids'])->whereNotIn('e.status', ['entered_in_error', 'cancelled'])->where(fn ($q) => $this->likeColumns($q, $query, ['e.encounter_reference', 'e.encounter_type', 'e.status', 'h.name']))->orderByDesc('e.starts_at')->limit(25)->get(['e.id', 'e.encounter_reference', 'e.encounter_type', 'e.status', 'e.starts_at', 'h.name as hospital_name']);
        return $rows->map(fn ($row) => $this->result('records', $row->id, $row->encounter_reference, 'Released '.($row->encounter_type ?: 'medical').' record · '.$row->status, $row->starts_at, '/medical-history', $query, $row->encounter_reference.' '.$row->encounter_type.' '.$row->status.' '.$row->hospital_name))->all();
    }

    private function searchMedications(array $context, string $query, array $filters): array
    {
        $rows = DB::table('prescriptions as p')->leftJoin('users as u', 'u.id', '=', 'p.prescriber_id')->where('p.tenant_id', $context['tenant_id'])->whereIn('p.patient_id', $context['patient_ids'])->whereNotNull('p.signed_at')->whereNull('p.cancelled_at')->where(fn ($q) => $this->likeColumns($q, $query, ['p.prescription_number', 'p.status', 'u.name'])->orWhereExists(fn ($item) => $item->select(DB::raw(1))->from('prescription_items as pi')->whereColumn('pi.prescription_id', 'p.id')->where('pi.medication_text', 'ilike', '%'.$query.'%')))->orderByDesc('p.signed_at')->limit(25)->get(['p.id', 'p.prescription_number', 'p.status', 'p.signed_at', 'u.name as prescriber_name']);
        return $rows->map(fn ($row) => $this->result('medications', $row->id, $row->prescription_number ?: 'Released prescription', 'Published prescription · '.$row->status, $row->signed_at, '/prescriptions', $query, $row->prescription_number.' '.$row->status.' '.$row->prescriber_name))->all();
    }

    private function searchDiagnostics(array $context, string $query, array $filters): array
    {
        $lab = DB::table('laboratory_diagnostic_reports as r')->where('r.tenant_id', $context['tenant_id'])->whereIn('r.patient_id', $context['patient_ids'])->whereNotNull('r.released_at')->where(fn ($q) => $this->likeColumns($q, $query, ['r.report_number', 'r.status']))->limit(15)->get(['r.id', 'r.report_number', 'r.status', 'r.released_at']);
        $radiology = DB::table('radiology_reports as r')->where('r.tenant_id', $context['tenant_id'])->whereIn('r.patient_id', $context['patient_ids'])->whereNotNull('r.released_at')->whereIn('r.status', ['final', 'amended', 'corrected', 'released'])->where(fn ($q) => $this->likeColumns($q, $query, ['r.report_number', 'r.status']))->limit(15)->get(['r.id', 'r.report_number', 'r.status', 'r.released_at']);
        $results = $lab->map(fn ($row) => $this->result('diagnostics', $row->id, $row->report_number, 'Released laboratory report · '.$row->status, $row->released_at, '/laboratory-results', $query, $row->report_number.' '.$row->status))->merge($radiology->map(fn ($row) => $this->result('diagnostics', $row->id, $row->report_number, 'Released radiology report · '.$row->status, $row->released_at, '/radiology-reports', $query, $row->report_number.' '.$row->status)));
        return $results->values()->all();
    }

    private function searchBilling(array $context, string $query, array $filters): array
    {
        $accounts = DB::table('patient_billing_accounts')->where('tenant_id', $context['tenant_id'])->whereIn('patient_id', $context['patient_ids'])->pluck('id'); if ($accounts->isEmpty()) return [];
        $invoices = DB::table('patient_invoices as i')->where('i.tenant_id', $context['tenant_id'])->whereIn('i.account_id', $accounts)->whereNotIn('i.status', ['draft'])->where(fn ($q) => $this->likeColumns($q, $query, ['i.invoice_number', 'i.status']))->limit(15)->get(['i.id', 'i.invoice_number', 'i.status', 'i.issued_at']);
        $payments = DB::table('payment_transactions as p')->where('p.tenant_id', $context['tenant_id'])->whereIn('p.account_id', $accounts)->where('p.status', 'verified')->where(fn ($q) => $this->likeColumns($q, $query, ['p.payment_reference']))->limit(15)->get(['p.id', 'p.payment_reference', 'p.verified_at']);
        $receipts = DB::table('payment_receipts as r')->join('payment_transactions as p', 'p.id', '=', 'r.payment_id')->where('r.tenant_id', $context['tenant_id'])->whereIn('p.account_id', $accounts)->where('r.status', 'issued')->where('p.status', 'verified')->where(fn ($q) => $this->likeColumns($q, $query, ['r.receipt_number', 'p.payment_reference']))->limit(15)->get(['r.id', 'r.receipt_number', 'p.verified_at']);
        return $invoices->map(fn ($row) => $this->result('billing', $row->id, $row->invoice_number, 'Posted invoice · '.$row->status, $row->issued_at, '/billing/invoices', $query, $row->invoice_number.' '.$row->status))->merge($payments->map(fn ($row) => $this->result('billing', $row->id, $row->payment_reference, 'Verified payment reference', $row->verified_at, '/billing/payments', $query, $row->payment_reference)))->merge($receipts->map(fn ($row) => $this->result('billing', $row->id, $row->receipt_number, 'Issued receipt', $row->verified_at, '/billing/receipts', $query, $row->receipt_number)))->values()->all();
    }

    private function searchNotifications(array $context, string $query, array $filters): array
    {
        $rows = DB::table('notification_recipients as r')->join('notification_events as e', 'e.id', '=', 'r.event_id')->where('r.tenant_id', $context['tenant_id'])->where('r.patient_account_id', $context['account_id'])->whereNull('r.archived_at')->where(fn ($q) => $this->likeColumns($q, $query, ['e.event_type', 'e.source_reference', 'r.status']))->limit(25)->get(['r.id', 'r.status', 'r.created_at', 'e.event_type', 'e.source_reference']);
        return $rows->map(fn ($row) => $this->result('notifications', $row->id, $row->event_type, 'Authorized notification · '.$row->status, $row->created_at, '/notifications', $query, $row->event_type.' '.$row->source_reference.' '.$row->status))->all();
    }

    private function searchSupport(array $context, string $query, array $filters): array
    {
        $rows = DB::table('support_tickets as t')->join('patient_support_ticket_details as d', 'd.ticket_id', '=', 't.id')->where('t.tenant_id', $context['tenant_id'])->where('d.portal_account_id', $context['account_id'])->whereIn('d.patient_id', $context['patient_ids'])->where(fn ($q) => $this->likeColumns($q, $query, ['d.patient_visible_reference', 't.subject', 't.category', 't.status']))->limit(25)->get(['t.id', 't.subject', 't.category', 't.status', 't.created_at', 'd.patient_visible_reference']);
        return $rows->map(fn ($row) => $this->result('support', $row->id, $row->patient_visible_reference, $row->subject, $row->created_at, '/support/tickets', $query, $row->patient_visible_reference.' '.$row->subject.' '.$row->category.' '.$row->status))->all();
    }

    private function result(string $category, string $reference, string $title, string $description, mixed $date, string $href, string $query, string $searchable): array { return ['category' => $category, 'reference' => (string) $reference, 'title' => $title, 'description' => $description, 'date' => $date, 'hospital' => null, 'href' => $href, 'score' => $this->score($query, $searchable)]; }
    private function score(string $query, string $text): int { $query = mb_strtolower($query); $text = mb_strtolower($text); return $text === $query ? 100 : (str_starts_with($text, $query) ? 80 : (str_contains($text, $query) ? 60 : 40)); }
    private function matches(string $query, array $values): bool { $q = mb_strtolower($query); foreach ($values as $value) if (str_contains(mb_strtolower((string) $value), $q)) return true; return false; }
    private function likeColumns($builder, string $query, array $columns): mixed { foreach ($columns as $index => $column) { $index === 0 ? $builder->where($column, 'ilike', '%'.$query.'%') : $builder->orWhere($column, 'ilike', '%'.$query.'%'); } return $builder; }
    private function context(Request $request): ?array { $account = DB::table('patient_portal_accounts')->where('user_id', $request->user()?->getAuthIdentifier())->where('status', 'active')->first(['id', 'tenant_id']); if (! $account) return null; $links = DB::table('patient_account_links')->where('tenant_id', $account->tenant_id)->where('portal_account_id', $account->id)->where('verification_status', 'verified')->where('is_active', true)->get(['patient_id']); if ($links->isEmpty()) $links = DB::table('patient_portal_links')->where('tenant_id', $account->tenant_id)->where('user_id', $request->user()->getAuthIdentifier())->where('status', 'verified')->whereNull('revoked_at')->get(['patient_id']); if ($links->isEmpty()) return null; return ['account_id' => (string) $account->id, 'tenant_id' => (string) $account->tenant_id, 'patient_ids' => $links->pluck('patient_id')->map(fn ($id) => (string) $id)->all()]; }
    private function throttled(Request $request, string $suffix): bool { $key = 'patient-search:'.sha1((string) $request->user()->getAuthIdentifier().'|'.$request->ip().'|'.$suffix); if (RateLimiter::tooManyAttempts($key, 60)) return true; RateLimiter::hit($key, 60); return false; }
    private function saveHistoryIfEnabled(array $context, string $query, string $category): void { $enabled = DB::table('patient_search_preferences')->where('portal_account_id', $context['account_id'])->value('history_enabled'); if (! $enabled) return; DB::table('patient_search_history')->insert(['id' => (string) Str::uuid(), 'tenant_id' => $context['tenant_id'], 'portal_account_id' => $context['account_id'], 'query_ciphertext' => Crypt::encryptString($query), 'category' => $category, 'context_fingerprint' => hash('sha256', implode('|', $context['patient_ids'])), 'created_at' => now()]); }
    private function pages(): array { return [['id' => 'dashboard', 'label' => 'Dashboard', 'label_my' => 'ပင်မစာမျက်နှာ', 'href' => '/dashboard', 'aliases' => ['home', 'workspace']], ['id' => 'profile', 'label' => 'My profile', 'label_my' => 'ကျွန်ုပ်၏ပရိုဖိုင်', 'href' => '/profile', 'aliases' => ['account']], ['id' => 'appointments', 'label' => 'Appointments', 'label_my' => 'ရက်ချိန်းများ', 'href' => '/appointments', 'aliases' => ['booking', 'schedule']], ['id' => 'records', 'label' => 'Medical records', 'label_my' => 'ဆေးမှတ်တမ်းများ', 'href' => '/medical-history', 'aliases' => ['history', 'ehr']], ['id' => 'prescriptions', 'label' => 'Prescriptions', 'label_my' => 'ဆေးညွှန်းများ', 'href' => '/prescriptions', 'aliases' => ['medications']], ['id' => 'billing', 'label' => 'Billing', 'label_my' => 'ငွေစာရင်း', 'href' => '/billing', 'aliases' => ['invoice', 'payment']], ['id' => 'notifications', 'label' => 'Notifications', 'label_my' => 'အသိပေးချက်များ', 'href' => '/notifications', 'aliases' => ['alerts']], ['id' => 'telemedicine', 'label' => 'Telemedicine', 'label_my' => 'အွန်လိုင်းဆေးကုသမှု', 'href' => '/telemedicine', 'aliases' => ['video consultation']], ['id' => 'health', 'label' => 'Personal health', 'label_my' => 'ကိုယ်ပိုင်ကျန်းမာရေး', 'href' => '/health', 'aliases' => ['wellness']], ['id' => 'support', 'label' => 'Help & support', 'label_my' => 'အကူအညီနှင့်ဝန်ဆောင်မှု', 'href' => '/support', 'aliases' => ['help', 'ticket']], ['id' => 'security', 'label' => 'Account security', 'label_my' => 'အကောင့်လုံခြုံရေး', 'href' => '/settings/security', 'aliases' => ['password', 'mfa']], ['id' => 'privacy', 'label' => 'Privacy center', 'label_my' => 'ကိုယ်ရေးအချက်အလက်လုံခြုံရေး', 'href' => '/settings/privacy', 'aliases' => ['sharing', 'consent']]]; }
    private function ok(Request $request, mixed $data, int $status = 200): JsonResponse { return response()->json(['success' => true, 'data' => $data, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
    private function error(Request $request, string $message, string $code, int $status): JsonResponse { return response()->json(['success' => false, 'message' => $message, 'code' => $code, 'meta' => ['request_id' => $request->header('X-Request-ID')]], $status); }
}
