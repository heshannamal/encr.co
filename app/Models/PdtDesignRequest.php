<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PdtDesignRequest extends Model
{
    protected static function booted(){static::created(function($request){\App\Services\PdtRequestTimeline::record($request,'Design request created',optional($request->designer()->first())->name ? 'Assigned to '.$request->designer()->first()->name : 'Awaiting designer assignment');});static::updated(function($request){\App\Services\PdtRequestTimeline::changed($request);});}
    public function organization(){return $this->belongsTo(\App\Models\Organization::class,'organization_id');}
    protected $guarded=['id'];
    protected $casts=['completed_at'=>'datetime'];
    public function designer(){return $this->belongsTo(User::class,'assigned_designer_id');}
    public function requester(){return $this->belongsTo(User::class,'requested_by');}
    public function items(){return $this->hasMany(PdtDesignRequestItem::class,'request_id');}
}
