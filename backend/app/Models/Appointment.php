<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'appointment_reference', 'patient_id', 'practitioner_id', 'hospital_id', 'branch_id', 'department_id', 'service_id', 'room_id', 'starts_at', 'ends_at', 'booking_channel', 'appointment_type', 'status', 'reason', 'created_by', 'idempotency_key'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function practitioner(): BelongsTo { return $this->belongsTo(Practitioner::class); }
    public function hospital(): BelongsTo { return $this->belongsTo(Hospital::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
}
