<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProfileCriterion extends Model { protected $guarded=['id']; protected $casts=['weight'=>'decimal:4','lower_bound'=>'decimal:6','upper_bound'=>'decimal:6']; public function profile(){return $this->belongsTo(ScoringProfile::class,'scoring_profile_id');} }
