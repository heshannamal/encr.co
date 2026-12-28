<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PdtInquiryEmail extends Model{
 protected $guarded=['id'];
 protected $casts=['recipients'=>'array','occurred_at'=>'datetime'];
 public function user(){return $this->belongsTo(User::class);}
}
