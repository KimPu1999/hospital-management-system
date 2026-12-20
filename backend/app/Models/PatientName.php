<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PatientName extends Model { public $timestamps = false; protected $table = 'patient_names'; protected $guarded = []; protected $casts = ['is_current' => 'boolean', 'valid_from' => 'datetime', 'valid_to' => 'datetime']; }
