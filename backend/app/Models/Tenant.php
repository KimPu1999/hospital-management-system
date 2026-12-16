<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['name', 'slug', 'is_active', 'status'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function organizations(): HasMany { return $this->hasMany(Organization::class); }
    public function hospitals(): HasMany { return $this->hasMany(Hospital::class); }
    public function branches(): HasMany { return $this->hasMany(Branch::class); }
    public function patients(): HasMany { return $this->hasMany(Patient::class); }
    public function practitioners(): HasMany { return $this->hasMany(Practitioner::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
}
