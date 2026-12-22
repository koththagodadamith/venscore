<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EvaluationRun extends Model { protected $guarded=['id']; protected $casts=['snapshot'=>'array']; public function round(){return $this->belongsTo(QuotationRound::class,'quotation_round_id');} public function profile(){return $this->belongsTo(ScoringProfile::class,'scoring_profile_id');} public function scores(){return $this->hasMany(EvaluationScore::class);} public function decisions(){return $this->hasMany(Decision::class)->latest('revision');} public function creator(){return $this->belongsTo(User::class,'created_by');} public function latestDecision(){return $this->hasOne(Decision::class)->latestOfMany('revision');} }
