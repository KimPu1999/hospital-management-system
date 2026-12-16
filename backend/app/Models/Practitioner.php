<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Practitioner extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'user_id', 'doctor_code', 'professional_title', 'english_full_name', 'myanmar_full_name', 'biography', 'employment_type', 'status', 'preferred_language', 'primary_hospital_id', 'primary_department_id'];
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function primaryHospital(): BelongsTo { return $this->belongsTo(Hospital::class, 'primary_hospital_id'); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class, 'responsible_practitioner_id'); }
}
