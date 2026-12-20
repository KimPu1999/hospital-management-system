<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PatientEmergencyContact extends Model { public $timestamps = false; protected $table = 'patient_emergency_contacts'; protected $guarded = []; protected $casts = ['created_at' => 'datetime']; }
