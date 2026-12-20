<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PatientContact extends Model { public $timestamps = false; protected $table = 'patient_contacts'; protected $guarded = []; protected $casts = ['is_primary' => 'boolean', 'preferred' => 'boolean', 'created_at' => 'datetime']; }
