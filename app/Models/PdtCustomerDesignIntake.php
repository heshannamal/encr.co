<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PdtCustomerDesignIntake extends Model{
 protected $guarded=['id'];protected $casts=['details'=>'array','attachments'=>'array','forwarded_at'=>'datetime'];
 public function designRequest(){return $this->belongsTo(PdtDesignRequest::class,'design_request_id');}
}
