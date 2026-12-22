<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Offer extends Model { protected $guarded=['id']; protected $casts=['unit_price'=>'decimal:6','tax_amount'=>'decimal:6','freight_amount'=>'decimal:6','delivered_total'=>'decimal:6','warranty_months'=>'decimal:2']; public function round(){return $this->belongsTo(QuotationRound::class,'quotation_round_id');} public function supplier(){return $this->belongsTo(Supplier::class);} public function evidence(){return $this->hasMany(EvidenceDocument::class);} public function latestForSupplier(){return $this->hasOne(Offer::class,'supplier_id','supplier_id')->whereColumn('quotation_round_id','quotation_round_id')->latestOfMany('revision');} }
