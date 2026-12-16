<?php

namespace App\Models;

use App\Models\Concerns\UsesUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoredFile extends Model
{
    use HasFactory, UsesUuid;

    protected $table = 'stored_files';

    protected $fillable = [
        'tenant_id', 'hospital_id', 'branch_id', 'uploaded_by', 'disk', 'bucket',
        'object_key', 'original_filename', 'display_filename', 'mime_type',
        'extension', 'size_bytes', 'sha256', 'object_version_id', 'category',
        'classification', 'scan_status', 'storage_status', 'resource_type',
        'resource_id', 'retention_until', 'legal_hold',
    ];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'legal_hold' => 'boolean', 'retention_until' => 'date'];
    }
}
