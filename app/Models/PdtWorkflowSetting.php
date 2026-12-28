<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class PdtWorkflowSetting extends Model{
 protected $guarded=[];protected $casts=['values'=>'array'];
 public const DEFAULTS=['customer_intake_enabled'=>false,'customer_project_id'=>null,'customer_section_id'=>null,'customer_assignee_id'=>null,'customer_due_days'=>3,'design_enabled'=>false,'design_project_id'=>null,'design_section_id'=>null,'default_designer_id'=>null,'design_due_days'=>3];
 public static function current():array{if(!Schema::hasTable('pdt_workflow_settings'))return self::DEFAULTS;$row=static::find(1);return array_merge(self::DEFAULTS,$row?$row->values:[]);}
}
