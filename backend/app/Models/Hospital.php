<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hospital extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'organization_id', 'name', 'code'];
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function branches(): HasMany { return $this->hasMany(Branch::class); }
    public function practitioners(): HasMany { return $this->hasMany(Practitioner::class, 'primary_hospital_id'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
}
