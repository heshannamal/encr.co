<?php
namespace App\Http\Controllers;
use App\Models\PdtWorkflowSetting;
use App\Models\Project;
use App\Models\PmSection;
use App\Models\User;
use App\Services\PdtProjectTaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
class PdtWorkflowSettingsController extends Controller{
 public function index(PdtProjectTaskService $tasks){abort_unless(Gate::check('view pdt workflow settings'),403);$settings=PdtWorkflowSetting::current();$projects=Project::orderBy('project_name')->get(['id','project_name']);$sections=PmSection::orderBy('section_name')->get(['id','project_id','section_name']);$users=User::where('active',1)->orderBy('name')->get(['id','name']);$designers=$tasks->designers();return view(request()->boolean('modal')?'pages.pdt-workflow-settings.partials.form':'pages.pdt-workflow-settings.index',compact('settings','projects','sections','users','designers'));}
 public function update(Request $http,PdtProjectTaskService $tasks){
  abort_unless(Gate::check('edit pdt workflow settings'),403);$http->merge(['customer_intake_enabled'=>false,'customer_project_id'=>null,'customer_section_id'=>null,'customer_assignee_id'=>null,'customer_due_days'=>0]);$customer=$http->boolean('customer_intake_enabled');$design=$http->boolean('design_enabled');
  $data=$http->validate(['customer_intake_enabled'=>'nullable|boolean','design_enabled'=>'nullable|boolean','customer_project_id'=>[$customer?'required':'nullable','integer',Rule::exists('projects','id')->whereNull('deleted_at')],'customer_section_id'=>[$customer?'required':'nullable','integer',Rule::exists('pm_sections','id')->where('project_id',$http->input('customer_project_id'))->whereNull('deleted_at')],'customer_assignee_id'=>[$customer?'required':'nullable','integer',Rule::exists('users','id')->where('active',1)],'customer_due_days'=>'required|integer|min:0|max:365','design_project_id'=>[$design?'required':'nullable','integer',Rule::exists('projects','id')->whereNull('deleted_at')],'design_section_id'=>[$design?'required':'nullable','integer',Rule::exists('pm_sections','id')->where('project_id',$http->input('design_project_id'))->whereNull('deleted_at')],'default_designer_id'=>'nullable|integer','design_due_days'=>'required|integer|min:0|max:365']);
  if(!empty($data['default_designer_id']))$tasks->validateDesigner($data['default_designer_id']);
  foreach(['customer_intake_enabled','design_enabled'] as $key)$data[$key]=$http->boolean($key);
  PdtWorkflowSetting::updateOrCreate(['id'=>1],['values'=>$data,'updated_by'=>$http->user()->id]);if($http->expectsJson())return response()->json(['message'=>'PDT workflow settings saved.']);return back()->with('status','PDT workflow settings saved.');
 }
}
