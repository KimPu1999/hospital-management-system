<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();
        return ['name' => $name, 'slug' => fake()->unique()->slug(), 'is_active' => true, 'status' => 'active'];
    }
}
