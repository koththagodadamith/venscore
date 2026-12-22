<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class QuotationRound extends Model { protected $guarded = ['id']; protected $casts = ['quantity'=>'decimal:4','minimum_warranty_months'=>'decimal:2','locked_at'=>'datetime']; public function offers(){return $this->hasMany(Offer::class);} public function profiles(){return $this->hasMany(ScoringProfile::class);} public function evaluations(){return $this->hasMany(EvaluationRun::class);} public function creator(){return $this->belongsTo(User::class,'created_by');} public function getIsLockedAttribute(){return (bool)$this->locked_at;} }
