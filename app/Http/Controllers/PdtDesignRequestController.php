<?php
namespace App\Http\Controllers;

use App\Models\PdtDesignRequest;
use App\Models\PdtDesignRequestItem;
use App\Models\PdtProduct;
use App\Models\PdtRequestTemplate;
use App\Services\PdtDesignRequestNotifier;
use App\Support\PdtDesignRequestAccess as Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PdtDesignRequestController extends Controller
{
    public function index(Request $http)
    {
        abort_unless(Access::view($http->user()),403);
        $manager=Access::manage($http->user());$canCreate=Access::create($http->user());
        $query=PdtDesignRequest::with('designer','requester','organization','items.product.product','items.designs')->latest();
        if(!$manager)$query->where('requested_by',$http->user()->id);
        if(in_array($http->status,['pending','in_progress','completed']))$query->where('status',$http->status);
        if($http->filled('search'))$query->where('title','like','%'.substr($http->search,0,150).'%');
        $designRows=(clone $query)->reorder()->select('pdt_design_requests.id','pdt_design_requests.created_at')->selectRaw("'design' as row_type")->toBase();
        $customerIntakes=null;
        if(\Illuminate\Support\Facades\Gate::check('view pdt customer requests')){
            $intakeQuery=\App\Models\PdtCustomerDesignIntake::query()->where(function($q)use($manager,$http){
                $q->whereNull('design_request_id')->orWhereNotIn('design_request_id',PdtDesignRequest::select('id')->when(!$manager,function($designs)use($http){$designs->where('requested_by',$http->user()->id);}));
            });
            if($http->filled('search'))$intakeQuery->where('club','like','%'.substr($http->search,0,150).'%');
            if($http->status==='pending')$intakeQuery->whereNull('design_request_id');
            elseif(in_array($http->status,['in_progress','completed']))$intakeQuery->whereRaw('1=0');
            $designRows->unionAll($intakeQuery->reorder()->select('id','created_at')->selectRaw("'customer' as row_type")->toBase());
        }
        $requests=DB::query()->fromSub($designRows,'request_rows')->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $designModels=PdtDesignRequest::with('designer','requester','organization','items.product.product','items.designs')->whereIn('id',$requests->getCollection()->where('row_type','design')->pluck('id'))->get()->keyBy('id');
        $intakeModels=\App\Models\PdtCustomerDesignIntake::whereIn('id',$requests->getCollection()->where('row_type','customer')->pluck('id'))->get()->keyBy('id');
        $requests->setCollection($requests->getCollection()->map(function($row)use($designModels,$intakeModels){return ['type'=>$row->row_type,'model'=>$row->row_type==='design'?$designModels[$row->id]:$intakeModels[$row->id]];}));
        $products=$canCreate ? PdtProduct::with('product')->where('active',1)->get()->sortBy(function($p){return $p->product->product_name ?? '';}) : collect();
        $organizations=$canCreate ? \App\Models\Organization::orderBy('organization_name')->get(['id','organization_name']) : collect();

        $designers=$canCreate?app(\App\Services\PdtProjectTaskService::class)->designers():collect();$workflowSettings=\App\Models\PdtWorkflowSetting::current();
        return view('pages.pdt-design-requests.index',compact('requests','products','manager','canCreate','organizations','customerIntakes','designers','workflowSettings'));
    }
    public function store(Request $http,PdtDesignRequestNotifier $notifier)
    {
        abort_unless(Access::create($http->user()),403);
        $data=$http->validate(['assigned_designer_id'=>'required|integer','organization_id'=>'nullable|integer|exists:organizations,id','title'=>'required|string|max:180','brief'=>'nullable|string|max:10000','products'=>'required|array|min:1|max:50','products.*'=>['required','integer','distinct',Rule::exists('pdt_products','id')->where('active',1)]]);
        app(\App\Services\PdtProjectTaskService::class)->validateDesigner($data['assigned_designer_id']);
        $structured=$http->boolean('structured_brief') ? app(\App\Services\PdtSalesRequestBrief::class)->prepare($http) : null;
        try{$request=DB::transaction(function()use($data,$http,$structured){
            $request=PdtDesignRequest::create(['assigned_designer_id'=>$data['assigned_designer_id'],'organization_id'=>$data['organization_id'] ?? null,'title'=>$data['title'],'brief'=>$data['brief'] ?? null,'requested_by'=>$http->user()->id,'status'=>'pending']);
            foreach($data['products'] as $id)$request->items()->create(['pdt_product_id'=>$id]);
            if($structured)app(\App\Services\PdtSalesRequestBrief::class)->attach($structured,$request,$http->user());
            app(\App\Services\PdtProjectTaskService::class)->design($request);
            return $request;
        });}catch(\Throwable $e){if($structured)\Illuminate\Support\Facades\Storage::disk('local')->delete(array_column($structured['attachments'],'path'));throw $e;}
        $request->load('requester','items.product.product');
        $notice=$notifier->created($request);
        $message='Design request created.';
        if(!$notice['notified'])$message.=' Request notification is not configured; check System Configuration > Notifications.';
        if(!$notice['email_sent'])$message.=' Designer email was not sent; check the PDT request email template and recipients.';
        return redirect()->route('pdt.design-requests.show',$request)->with('status',$message);
    }
    public function show(Request $http,PdtDesignRequest $designRequest)
    {
        abort_unless(Access::request($http->user(),$designRequest),403);
        $designRequest->load('designer','organization','requester','items.product.product','items.designs');
        $manager=Access::manage($http->user());
        $projectTask=app(\App\Services\PdtProjectTaskService::class)->linkedTask('design_request',$designRequest->id);
        $intake=$designRequest->customer_intake_id ? \App\Models\PdtCustomerDesignIntake::whereKey($designRequest->customer_intake_id)->where('design_request_id',$designRequest->id)->first() : null;
        $legacyBrief=!$intake;
        if(!$intake){
            $legacyProducts=$designRequest->items->map(function($item){$master=$item->product->product ?? null;return array_merge(['id'=>$master?$master->id:0,'name'=>$master?$master->product_name:'Product #'.$item->pdt_product_id],$master?app(\App\Services\PdtIntakeProductValues::class)->forProduct($master):['fabric'=>'','embellishment'=>'']);})->all();
            $intake=new \App\Models\PdtCustomerDesignIntake(['club'=>$designRequest->organization->organization_name ?? $designRequest->title,'customer_name'=>'Not provided','details'=>['products'=>$legacyProducts,'colors'=>[],'notes'=>$designRequest->brief ?: 'Not provided'],'attachments'=>[]]);
        }
        $requestedProducts=app(\App\Services\PdtCustomerBrief::class)->products($intake);
        return view('pages.pdt-design-requests.show',compact('designRequest','manager','projectTask','intake','requestedProducts','legacyBrief'));
    }
    public function workspace(Request $http,PdtDesignRequest $designRequest)
    {
        abort_unless(Access::request($http->user(),$designRequest),403);
        $token=bin2hex(random_bytes(32));
        DB::table('pdt_workspace_links')->insert(['request_id'=>$designRequest->id,'issued_by'=>$http->user()->id,'token_hash'=>hash('sha256',$token),'expires_at'=>now()->addDays(30),'created_at'=>now(),'updated_at'=>now()]);
        return redirect()->away(rtrim(config('pdt.public_url'),'/').'/concept-request/'.$designRequest->id.'?access='.$token);
    }
    public function designs(Request $http,PdtDesignRequest $designRequest,PdtDesignRequestItem $item)
    {
        abort_unless(Access::manage($http->user()) && Access::action($http->user(),'add') && $item->request_id===$designRequest->id,403);
        $query=PdtRequestTemplate::where('pdt_product_id',$item->pdt_product_id)->where('is_admin_created',1)->latest('id');
        if($http->filled('search'))$query->where('name','like','%'.substr($http->search,0,150).'%');
        $page=$query->paginate(12)->withQueryString();
        $selected=$item->designs()->wherePivot('design_status','ready')->pluck('templates.id')->all();
        return response()->json(['designs'=>$page->getCollection()->map(function($t)use($selected){return ['id'=>$t->id,'name'=>$t->name,'preview_url'=>$t->preview_url,'design_url'=>$t->design_url,'selected'=>in_array($t->id,$selected)];}),'next'=>$page->nextPageUrl()]);
    }
    public function addDesigns(Request $http,PdtDesignRequest $designRequest,PdtDesignRequestItem $item)
    {
        abort_unless(Access::manage($http->user()) && Access::action($http->user(),'add') && $item->request_id===$designRequest->id,403);
        $data=$http->validate(['templates'=>'required|array|min:1|max:100','templates.*'=>'required|integer|distinct']);
        DB::transaction(function()use($http,$data,$designRequest,$item){
            $locked=PdtDesignRequest::whereKey($designRequest->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status==='completed',409,'Reopen this request before changing its designs.');
            $ids=PdtRequestTemplate::whereIn('id',$data['templates'])->where('pdt_product_id',$item->pdt_product_id)->where('is_admin_created',1)->pluck('id');
            if($ids->count()!==count($data['templates']))throw ValidationException::withMessages(['templates'=>'Choose published designs belonging to this product only.']);
            $links=[];foreach($ids as $id)$links[$id]=['added_by'=>$http->user()->id,'design_status'=>'ready'];
            $changes=$item->designs()->syncWithoutDetaching($links);if(!empty($changes['attached']))\App\Services\PdtRequestTimeline::record($locked,'Designs added',count($changes['attached']).' design(s) added to product #'.$item->pdt_product_id);
            if($locked->status==='pending')$locked->update(['status'=>'in_progress']);
        });
        return response()->json(['success'=>true]);
    }
    public function removeDesign(Request $http,PdtDesignRequest $designRequest,PdtDesignRequestItem $item,$template)
    {
        abort_unless(Access::manage($http->user()) && Access::action($http->user(),'remove') && $item->request_id===$designRequest->id,403);
        DB::transaction(function()use($designRequest,$item,$template){
            $locked=PdtDesignRequest::whereKey($designRequest->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->status==='completed',409,'Reopen this request before changing its designs.');
            if($item->designs()->detach($template))\App\Services\PdtRequestTimeline::record($locked,'Design removed','Design #'.$template.' removed from product #'.$item->pdt_product_id);
        });
        return back()->with('status','Design removed.');
    }
    public function redesign(Request $http,PdtDesignRequest $designRequest,PdtDesignRequestItem $item,$template)
    {
        abort_unless(Access::request($http->user(),$designRequest) && Access::action($http->user(),'redesign') && $item->request_id===$designRequest->id,403);
        DB::transaction(function()use($designRequest,$item,$template){
            $locked=PdtDesignRequest::whereKey($designRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($item->designs()->where('templates.id',$template)->exists(),404);
            $item->designs()->updateExistingPivot($template,['design_status'=>'needs_redesign']);\App\Services\PdtRequestTimeline::record($locked,'Redesign requested','Design #'.$template.' for product #'.$item->pdt_product_id);
            $locked->update(['status'=>'in_progress','completed_by'=>null,'completed_at'=>null]);
        });
        return back()->with('status','Design marked as needs redesign.');
    }
    public function status(Request $http,PdtDesignRequest $designRequest,PdtDesignRequestNotifier $notifier)
    {
        abort_unless(Access::manage($http->user()),403);
        $data=$http->validate(['status'=>['required',Rule::in(['pending','in_progress','completed'])]]);
        abort_unless(Access::action($http->user(),$data['status']==='completed'?'complete':($designRequest->status==='completed'?'reopen':'start')),403);
        $completed=false;
        DB::transaction(function()use($designRequest,$data,$http,&$completed){
            $request=PdtDesignRequest::whereKey($designRequest->id)->lockForUpdate()->firstOrFail();
            if($data['status']==='completed' && (!$request->items()->exists() || $request->items()->doesntHave('designs')->exists() || DB::table('pdt_design_request_templates')->whereIn('request_item_id',$request->items()->select('id'))->where('design_status','needs_redesign')->exists()))throw ValidationException::withMessages(['status'=>'Add at least one design to every requested product before completing.']);
            $completed=$request->status!=='completed' && $data['status']==='completed';
            $request->update(['status'=>$data['status'],'completed_by'=>$data['status']==='completed'?$http->user()->id:null,'completed_at'=>$data['status']==='completed'?now():null]);
        });
        if($completed)$notifier->completed($designRequest);
        return back()->with('status','Request status updated.');
    }
}
