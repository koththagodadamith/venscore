<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Decision extends Model { protected $guarded=['id']; public function run(){return $this->belongsTo(EvaluationRun::class,'evaluation_run_id');} public function selectedOffer(){return $this->belongsTo(Offer::class,'selected_offer_id');} public function reviewer(){return $this->belongsTo(User::class,'reviewer_id');} public function supersedes(){return $this->belongsTo(Decision::class,'supersedes_id');} }
