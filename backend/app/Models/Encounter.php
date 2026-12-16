<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Encounter extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'encounter_reference', 'patient_id', 'hospital_id', 'branch_id', 'department_id', 'service_id', 'appointment_id', 'queue_entry_id', 'responsible_practitioner_id', 'consultation_room_id', 'encounter_type', 'status', 'disposition', 'starts_at', 'ends_at', 'created_by', 'version'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'version' => 'integer']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function hospital(): BelongsTo { return $this->belongsTo(Hospital::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function practitioner(): BelongsTo { return $this->belongsTo(Practitioner::class, 'responsible_practitioner_id'); }
}
