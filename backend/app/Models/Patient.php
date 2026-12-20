<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Patient extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'canonical_mrn', 'status', 'preferred_language', 'archived_at'];
    protected function casts(): array { return ['archived_at' => 'datetime']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
    public function currentName(): HasOne { return $this->hasOne(PatientName::class)->where('is_current', true); }
    public function demographics(): HasOne { return $this->hasOne(PatientDemographic::class); }
    public function contacts(): HasMany { return $this->hasMany(PatientContact::class); }
    public function emergencyContacts(): HasMany { return $this->hasMany(PatientEmergencyContact::class); }
}
