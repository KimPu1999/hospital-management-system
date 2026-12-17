<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetDevelopmentPassword extends Command
{
    protected $signature = 'medicore:reset-dev-password {email : Existing development account email} {--password-env= : Environment variable containing the replacement password}';
    protected $description = 'Explicitly reset an existing local development account password from an environment variable';

    public function handle(): int
    {
        if (! in_array((string) env('APP_ENV', 'production'), ['local', 'testing'], true)) {
            $this->error('Refusing to reset passwords outside APP_ENV=local/testing.');
            return self::FAILURE;
        }
        $email = strtolower(trim((string) $this->argument('email')));
        $passwordEnv = trim((string) $this->option('password-env'));
        if ($passwordEnv === '' || ! preg_match('/^[A-Z][A-Z0-9_]*$/', $passwordEnv)) {
            $this->error('Provide --password-env with the name of an environment variable; the password is never accepted as a command argument.');
            return self::FAILURE;
        }
        $password = (string) env($passwordEnv, '');
        if (strlen($password) < 8 || strlen($password) > 12) {
            $this->error('The password environment variable must contain between 8 and 12 characters.');
            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        $devTenant = DB::table('tenants')->where('slug', 'medicore-dev')->value('id');
        if (! $user || ! $devTenant || ! DB::table('user_tenant_memberships')->where('user_id', $user->id)->where('tenant_id', $devTenant)->exists()) {
            $this->error('The account must already exist in the MEDICORE development workspace.');
            return self::FAILURE;
        }
        $user->forceFill(['password' => Hash::make($password)])->save();
        $this->info('Development password reset completed for the requested account. The password value was not displayed or logged.');
        return self::SUCCESS;
    }
}
