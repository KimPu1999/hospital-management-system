<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'canonical_mrn' => 'TEST-'.fake()->unique()->numerify('######'), 'status' => 'active', 'preferred_language' => 'en'];
    }
}
