<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PatientDemographic extends Model { public $timestamps = false; protected $table = 'patient_demographics'; protected $guarded = []; protected $casts = ['date_of_birth' => 'date', 'updated_at' => 'datetime']; }
