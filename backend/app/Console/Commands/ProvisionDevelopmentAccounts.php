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
                        $user = User::forceCreate(['id' => (string) Str::uuid(), 'name' => $spec['name'], 'email' => strtolower($email), 'password' => Hash::make($password), 'is_active' => true, 'status' => 'active', 'email_verified_at' => now()]);
                        $created[] = $key;
                    }
                    $roleId = $this->upsertId('roles', ['tenant_id' => $tenantId, 'name' => $spec['role']], [], false);
                    DB::table('user_tenant_memberships')->updateOrInsert(['user_id' => $user->id, 'tenant_id' => $tenantId], ['role_id' => $roleId]);
                    DB::table('user_role_assignments')->updateOrInsert(['user_id' => $user->id, 'role_id' => $roleId, 'tenant_id' => $tenantId, 'hospital_id' => $hospitalId, 'branch_id' => $branchId], ['created_at' => now()]);
                    if ($key !== 'platform_admin' && $key !== 'patient') DB::table('user_hospital_memberships')->updateOrInsert(['user_id' => $user->id, 'hospital_id' => $hospitalId], ['created_at' => now()]);
                    if ($key === 'patient') {
                        $patient = Patient::where(['tenant_id' => $tenantId, 'canonical_mrn' => 'DEV-'.$user->id])->first();
                        if (! $patient) {
                            $patient = new Patient();
                            $patient->forceFill(['id' => (string) Str::uuid(), 'tenant_id' => $tenantId, 'canonical_mrn' => 'DEV-'.$user->id, 'status' => 'active', 'preferred_language' => 'en']);
                            $patient->save();
                        }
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
