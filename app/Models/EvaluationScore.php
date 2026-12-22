<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class EvaluationScore extends Model { protected $guarded=['id']; protected $casts=['total_score'=>'decimal:6','raw_values'=>'array','normalised_values'=>'array','contributions'=>'array']; public function run(){return $this->belongsTo(EvaluationRun::class,'evaluation_run_id');} public function offer(){return $this->belongsTo(Offer::class);} public function supplier(){return $this->belongsTo(Supplier::class);} }
