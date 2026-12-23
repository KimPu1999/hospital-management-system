<?php

namespace App\Console\Commands;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProvisionDevelopmentAccounts extends Command
{
    protected $signature = 'medicore:provision-dev-accounts {--force-local : Allow provisioning when APP_ENV is not local/testing}';
    protected $description = 'Provision explicitly configured, idempotent local development accounts and scoped workspaces';

    private const DEVELOPMENT_PATIENT_EMAIL = 'patient@example.test';

    private const ACCOUNT_SPECS = [
        'platform_admin' => ['name' => 'MEDICORE Platform Administrator', 'role' => 'platform_administrator', 'email' => 'MEDICORE_DEV_PLATFORM_ADMIN_EMAIL', 'password' => 'MEDICORE_DEV_PLATFORM_ADMIN_PASSWORD'],
        'hospital_admin' => ['name' => 'MEDICORE Hospital Administrator', 'role' => 'hospital_administrator', 'email' => 'MEDICORE_DEV_HOSPITAL_ADMIN_EMAIL', 'password' => 'MEDICORE_DEV_HOSPITAL_ADMIN_PASSWORD'],
        'doctor' => ['name' => 'MEDICORE Development Doctor', 'role' => 'doctor', 'email' => 'MEDICORE_DEV_DOCTOR_EMAIL', 'password' => 'MEDICORE_DEV_DOCTOR_PASSWORD'],
        'nurse' => ['name' => 'MEDICORE Development Nurse', 'role' => 'nurse', 'email' => 'MEDICORE_DEV_NURSE_EMAIL', 'password' => 'MEDICORE_DEV_NURSE_PASSWORD'],
        'receptionist' => ['name' => 'MEDICORE Development Receptionist', 'role' => 'receptionist', 'email' => 'MEDICORE_DEV_RECEPTIONIST_EMAIL', 'password' => 'MEDICORE_DEV_RECEPTIONIST_PASSWORD'],
        'pharmacist' => ['name' => 'MEDICORE Development Pharmacist', 'role' => 'pharmacist', 'email' => 'MEDICORE_DEV_PHARMACIST_EMAIL', 'password' => 'MEDICORE_DEV_PHARMACIST_PASSWORD'],
        'laboratory_technician' => ['name' => 'MEDICORE Development Laboratory Technician', 'role' => 'laboratory_technician', 'email' => 'MEDICORE_DEV_LAB_TECH_EMAIL', 'password' => 'MEDICORE_DEV_LAB_TECH_PASSWORD'],
        'accountant' => ['name' => 'MEDICORE Development Accountant', 'role' => 'accountant', 'email' => 'MEDICORE_DEV_ACCOUNTANT_EMAIL', 'password' => 'MEDICORE_DEV_ACCOUNTANT_PASSWORD'],
        'patient' => ['name' => 'MEDICORE Development Patient', 'role' => 'patient', 'email' => 'MEDICORE_DEV_PATIENT_EMAIL', 'password' => 'MEDICORE_DEV_PATIENT_PASSWORD'],
    ];

    public function handle(): int
    {
        if (! $this->option('force-local') && ! in_array((string) env('APP_ENV', 'production'), ['local', 'testing'], true)) {
            $this->error('Refusing to provision accounts outside APP_ENV=local/testing.');
            return self::FAILURE;
        }

        $configured = [];
        foreach (self::ACCOUNT_SPECS as $key => $spec) {
            $email = trim((string) env($spec['email'], ''));
            $password = (string) env($spec['password'], '');
            if ($email === '' && $password === '') continue;
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || strlen($password) > 12) {
                $this->error("{$key} requires a valid email and a password between 8 and 12 characters in the environment.");
                return self::FAILURE;
            }
            $configured[$key] = [$spec, $email, $password];
        }

        // Older local fixtures created the synthetic patient with only the
        // legacy patient_portal_links row. Keep that fixture recoverable even
        // when no patient password is configured: existing credentials are
        // never changed and no real account is selected by this fallback.
        if (! isset($configured['patient'])) {
            $developmentPatientEmail = strtolower(trim((string) env('MEDICORE_DEV_PATIENT_EMAIL', self::DEVELOPMENT_PATIENT_EMAIL)));
            $existingDevelopmentPatient = User::where('email', $developmentPatientEmail)
                ->where('name', 'MEDICORE Development Patient')
                ->exists();
            if ($existingDevelopmentPatient) {
                $configured['patient'] = [self::ACCOUNT_SPECS['patient'], $developmentPatientEmail, null];
            }
        }
        if ($configured === []) {
            $this->error('No development account credentials are configured. Set MEDICORE_DEV_*_EMAIL and MEDICORE_DEV_*_PASSWORD.');
            return self::FAILURE;
        }

        try {
            $result = DB::transaction(function () use ($configured): array {
                $tenant = DB::table('tenants')->where('slug', 'medicore-dev')->first();
                $tenantId = $tenant?->id ?? (string) Str::uuid();
                DB::table('tenants')->updateOrInsert(['slug' => 'medicore-dev'], ['id' => $tenantId, 'name' => 'MEDICORE Development Workspace', 'is_active' => true, 'status' => 'active', 'updated_at' => now(), 'created_at' => $tenant?->created_at ?? now()]);
                $organizationId = $this->upsertId('organizations', ['tenant_id' => $tenantId, 'name' => 'MEDICORE Development Organization'], ['code' => 'MEDICORE-DEV', 'organization_type' => 'hospital_group', 'status' => 'active']);
                $hospitalId = $this->upsertId('hospitals', ['tenant_id' => $tenantId, 'code' => 'MED-DEV'], ['name' => 'MEDICORE Development Hospital', 'organization_id' => $organizationId]);
                $branchId = $this->upsertId('branches', ['tenant_id' => $tenantId, 'code' => 'MAIN'], ['name' => 'Main Development Branch', 'hospital_id' => $hospitalId]);
                $created = [];
                foreach ($configured as $key => [$spec, $email, $password]) {
                    $user = User::where('email', strtolower($email))->first();
                    if (! $user) {
                        if ($password === null) {
                            throw new \RuntimeException('The synthetic development patient does not exist and MEDICORE_DEV_PATIENT_PASSWORD is not configured.');
                        }
                        $user = User::forceCreate(['id' => (string) Str::uuid(), 'name' => $spec['name'], 'email' => strtolower($email), 'password' => Hash::make($password), 'is_active' => true, 'status' => 'active', 'email_verified_at' => now()]);
                        $created[] = $key;
                    }
                    // Configured development accounts are explicit local fixtures. Existing
                    // fixtures may have been left pending by an earlier verification workflow,
                    // which prevents the role-protected workspaces from being opened.
                    if ($user->is_active !== true || $user->status !== 'active' || $user->email_verified_at === null) {
                        $user->forceFill([
                            'is_active' => true,
                            'status' => 'active',
                            'email_verified_at' => $user->email_verified_at ?? now(),
                        ])->save();
                    }
                    $roleId = $this->upsertId('roles', ['tenant_id' => $tenantId, 'name' => $spec['role']], [], false);
                    DB::table('user_tenant_memberships')->updateOrInsert(['user_id' => $user->id, 'tenant_id' => $tenantId], ['role_id' => $roleId]);
                    DB::table('user_role_assignments')->updateOrInsert(['user_id' => $user->id, 'role_id' => $roleId, 'tenant_id' => $tenantId, 'hospital_id' => $hospitalId, 'branch_id' => $branchId], ['created_at' => now()]);
                    if ($key !== 'platform_admin' && $key !== 'patient') DB::table('user_hospital_memberships')->updateOrInsert(['user_id' => $user->id, 'hospital_id' => $hospitalId], ['created_at' => now()]);
                    if ($key === 'patient') {
                        $patient = Patient::where(['tenant_id' => $tenantId, 'canonical_mrn' => 'DEV-'.$user->id])->first();
                        if (! $patient) {
                            $legacyPatientId = DB::table('patient_portal_links')->where('tenant_id', $tenantId)->where('user_id', $user->id)->where('status', 'verified')->whereNull('revoked_at')->value('patient_id');
                            $patient = $legacyPatientId ? Patient::where('id', $legacyPatientId)->where('tenant_id', $tenantId)->first() : null;
                        }
                        if (! $patient) {
                            $patient = new Patient();
                            $patient->forceFill(['id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'canonical_mrn' => 'DEV-'.$user->id, 'status' => 'active', 'preferred_language' => 'en']);
                        }
                        $patient->forceFill(['tenant_id' => $tenantId, 'canonical_mrn' => $patient->canonical_mrn ?: 'DEV-'.$user->id, 'status' => 'active', 'preferred_language' => $patient->preferred_language ?: 'en', 'archived_at' => null, 'updated_at' => now()]);
                        $patient->save();

                        $patientName = DB::table('patient_names')->where('patient_id', $patient->id)->where('name_type', 'legal')->where('is_current', true)->first();
                        if ($patientName) {
                            DB::table('patient_names')->where('id', $patientName->id)->update(['english_full_name' => $patientName->english_full_name ?: $spec['name'], 'preferred_name' => $patientName->preferred_name ?: $spec['name']]);
                        } else {
                            DB::table('patient_names')->insert(['id' => (string) Str::uuid(), 'patient_id' => $patient->id, 'name_type' => 'legal', 'english_full_name' => $spec['name'], 'preferred_name' => $spec['name'], 'is_current' => true, 'valid_from' => now()]);
                        }
                        DB::table('patient_demographics')->updateOrInsert(['patient_id' => $patient->id], ['updated_at' => now()]);
                        $portalAccount = DB::table('patient_portal_accounts')->where('user_id', $user->id)->first();
                        $portalAccountId = (string) ($portalAccount?->id ?? Str::uuid());
                        DB::table('patient_portal_accounts')->updateOrInsert(['user_id' => $user->id], [
                            'id' => $portalAccountId,
                            'tenant_id' => $tenantId,
                            'status' => 'active',
                            'preferred_locale' => $portalAccount?->preferred_locale ?? 'en',
                            'theme' => $portalAccount?->theme ?? 'system',
                            'updated_at' => now(),
                            'created_at' => $portalAccount?->created_at ?? now(),
                        ]);
                        DB::table('patient_account_links')->updateOrInsert(
                            ['portal_account_id' => $portalAccountId, 'patient_id' => $patient->id],
                            ['id' => (string) (DB::table('patient_account_links')->where('portal_account_id', $portalAccountId)->where('patient_id', $patient->id)->value('id') ?? Str::uuid()), 'tenant_id' => $tenantId, 'verification_status' => 'verified', 'is_active' => true, 'verified_at' => now(), 'created_at' => now()]
                        );
                        DB::table('patient_portal_links')->updateOrInsert(['tenant_id' => $tenantId, 'patient_id' => $patient->id, 'user_id' => $user->id], ['status' => 'verified', 'verified_at' => now()]);
                        $portalPreferences = DB::table('patient_portal_preferences')->where('portal_account_id', $portalAccountId)->first();
                        DB::table('patient_portal_preferences')->updateOrInsert(['portal_account_id' => $portalAccountId], ['id' => (string) ($portalPreferences?->id ?? Str::uuid()), 'tenant_id' => $tenantId, 'locale' => $portalPreferences?->locale ?? $portalAccount?->preferred_locale ?? 'en', 'timezone' => $portalPreferences?->timezone ?? 'Asia/Yangon', 'theme' => $portalPreferences?->theme ?? $portalAccount?->theme ?? 'system', 'notification_settings' => $portalPreferences?->notification_settings ?? json_encode(new \stdClass()), 'updated_at' => now()]);
                        DB::table('patient_hospital_registrations')->updateOrInsert(['patient_id' => $patient->id, 'hospital_id' => $hospitalId, 'branch_id' => $branchId], ['id' => (string) (DB::table('patient_hospital_registrations')->where('patient_id', $patient->id)->where('hospital_id', $hospitalId)->where('branch_id', $branchId)->value('id') ?? Str::uuid()), 'tenant_id' => $tenantId, 'registration_type' => 'development', 'registration_status' => 'active', 'registration_number' => 'DEV-'.$user->id, 'registered_at' => now()]);
                    }
                }
                return [$tenantId, $hospitalId, $branchId, $created];
            });
        } catch (\Throwable $e) {
            $this->error('Development account provisioning failed: '.$e->getMessage());
            return self::FAILURE;
        }

        [$tenantId, $hospitalId, $branchId, $created] = $result;
        $this->info('Development workspace provisioned: tenant '.$tenantId.', hospital '.$hospitalId.', branch '.$branchId.'.');
        $this->info('Configured accounts are idempotent; newly created account count: '.count($created).'. Existing passwords were not changed.');
        return self::SUCCESS;
    }

    private function upsertId(string $table, array $where, array $values, bool $timestamps = true): string
    {
        $existing = DB::table($table)->where($where)->first();
        $id = $existing?->id ?? (string) Str::uuid();
        $defaults = ['id' => $id];
        if ($timestamps) $defaults = array_merge($defaults, ['created_at' => $existing?->created_at ?? now(), 'updated_at' => now()]);
        DB::table($table)->updateOrInsert($where, array_merge($defaults, $values));
        return $id;
    }
}
