<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'hospital_id', 'name', 'code'];
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function hospital(): BelongsTo { return $this->belongsTo(Hospital::class); }
    public function appointments(): HasMany { return $this->hasMany(Appointment::class); }
    public function encounters(): HasMany { return $this->hasMany(Encounter::class); }
}
