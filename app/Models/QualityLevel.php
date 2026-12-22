<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QualityLevel extends Model { protected $guarded=['id']; public function profile(){return $this->belongsTo(ScoringProfile::class,'scoring_profile_id');} }
