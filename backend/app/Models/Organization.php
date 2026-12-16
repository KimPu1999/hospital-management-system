<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory, UsesUuid;

    protected $fillable = ['tenant_id', 'name', 'code', 'organization_type', 'status'];
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function hospitals(): HasMany { return $this->hasMany(Hospital::class); }
}
