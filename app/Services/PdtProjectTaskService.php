<?php
namespace App\Services;
use App\Models\PdtWorkflowSetting;
use App\Models\PmSectionDiscussion;
use App\Models\Project;
use App\Models\PmSection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
class PdtProjectTaskService{
 public function linkedTask($type,$sourceId){if(!\Illuminate\Support\Facades\Schema::hasTable('pdt_project_task_links'))return null;$link=DB::table('pdt_project_task_links')->where('source_type',$type)->where('source_id',$sourceId)->first();return $link?PmSectionDiscussion::find($link->task_id):null;}
 public function designers(){return User::where('active',1)->orderBy('name')->get()->filter(fn($u)=>Gate::forUser($u)->check('view pdt design requests') && Gate::forUser($u)->check('manage pdt design requests'))->values();}
 public function validateDesigner($id){$user=User::where('active',1)->find($id);if(!$user || !Gate::forUser($user)->check('view pdt design requests') || !Gate::forUser($user)->check('manage pdt design requests'))throw ValidationException::withMessages(['assigned_designer_id'=>'Select an active designer with permission to view and manage design requests.']);return $user;}
 public function intake($intake){return null;}
 public function design($request){return $this->create('design_request',$request->id,'Design request #'.$request->id.' - '.$request->title,'<p>'.e($request->title).'</p><p style="white-space:pre-wrap">'.nl2br(e($request->brief)).'</p><p><a href="'.e(route('pdt.design-requests.show',$request)).'">Open design request</a></p>',$request->assigned_designer_id,$request->requested_by);}
 private function create($type,$sourceId,$title,$description,$assignee=null,$actor=null){
  $config=PdtWorkflowSetting::current();$key=['customer_intake'=>'customer_intake_enabled','design_request'=>'design_enabled'][$type];if(empty($config[$key]))return null;$prefix=$type==='design_request'?'design':'customer';$setting=PdtWorkflowSetting::find(1);$actor=$actor?:$setting->updated_by;$assignee=$assignee?:$config['customer_assignee_id'];
  return DB::transaction(function()use($type,$sourceId,$title,$description,$config,$prefix,$actor,$assignee){
   $table=['customer_intake'=>'pdt_customer_design_intakes','design_request'=>'pdt_design_requests'][$type];$source=DB::table($table)->where('id',$sourceId)->lockForUpdate()->first();if(!$source)throw new \RuntimeException('The task source no longer exists.');
   $existing=DB::table('pdt_project_task_links')->where('source_type',$type)->where('source_id',$sourceId)->first();if($existing)return PmSectionDiscussion::withTrashed()->find($existing->task_id);
   $project=Project::find($config[$prefix.'_project_id']);$section=PmSection::where('project_id',$config[$prefix.'_project_id'])->find($config[$prefix.'_section_id']);
   if(!$project || !$section || !User::where('id',$assignee)->where('active',1)->exists() || !User::where('id',$actor)->where('active',1)->exists())throw new \RuntimeException('PDT task routing is no longer valid. Update Workflow Settings.');
   // Lock the section while appending the task so concurrent submissions retain ordering.
   PmSection::whereKey($section->id)->lockForUpdate()->first();
   $task=PmSectionDiscussion::create(['project_id'=>$project->id,'section_id'=>$section->id,'discussion_name'=>mb_substr($title,0,255),'discussion_description'=>$description,'assignee_id'=>$assignee,'assigned_by'=>$actor,'user_id'=>$actor,'due_date'=>now()->addDays((int)$config[$prefix.'_due_days'])->toDateString(),'is_completed'=>0,'sort_index'=>(int)PmSectionDiscussion::where('section_id',$section->id)->max('sort_index')+1]);
   DB::table('pm_task_assignees')->insert(['project_id'=>$project->id,'section_id'=>$section->id,'discussion_id'=>$task->id,'is_sub_discussion'=>0,'sub_discussion_id'=>null,'assignee_id'=>$assignee,'assigned_by'=>$actor,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('pdt_project_task_links')->insert(['source_type'=>$type,'source_id'=>$sourceId,'task_id'=>$task->id,'created_at'=>now(),'updated_at'=>now()]);return $task;
  });
 }
}
