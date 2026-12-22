<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ScoringProfile extends Model { protected $guarded=['id']; protected $casts=['approved_at'=>'datetime']; public function round(){return $this->belongsTo(QuotationRound::class,'quotation_round_id');} public function criteria(){return $this->hasMany(ProfileCriterion::class);} public function qualityLevels(){return $this->hasMany(QualityLevel::class);} public function approver(){return $this->belongsTo(User::class,'approved_by');} public function isApproved(){return $this->status==='approved';} }
