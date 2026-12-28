<?php
namespace App\Http\Controllers;

use App\Models\PdtDesignRequest;
use App\Models\PmSectionDiscussionComment;
use App\Services\PdtProjectTaskService;
use App\Support\PdtDesignRequestAccess;
use Illuminate\Http\Request;

class PdtRequestChatController extends Controller
{
 private function task(Request $http,PdtDesignRequest $designRequest)
 {
  abort_unless(PdtDesignRequestAccess::request($http->user(),$designRequest),403);
  return app(PdtProjectTaskService::class)->linkedTask('design_request',$designRequest->id);
 }
 private function message($comment)
 {
  return ['id'=>$comment->id,'author'=>$comment->userInfo->name ?? 'User','message'=>html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div)>/i',"\n",$comment->comment)),ENT_QUOTES|ENT_HTML5,'UTF-8'),'date'=>$comment->created_at ? $comment->created_at->format('M d, Y H:i') : $comment->date];
 }
 public function index(Request $http,PdtDesignRequest $designRequest)
 {
  $task=$this->task($http,$designRequest);
  if(!$task)return response()->json(['task'=>null,'messages'=>[],'has_more'=>false]);
  $data=$http->validate(['before'=>'nullable|integer|min:1']);
  $query=PmSectionDiscussionComment::with('userInfo')->where('section_discussion_id',$task->id)->where('is_sub_discussion',0);
  if(!empty($data['before']))$query->where('id','<',$data['before']);
  $comments=$query->orderByDesc('id')->limit(51)->get();$more=$comments->count()>50;
  $task->load('assigneeUser','projectDetail');
  return response()->json(['task'=>['id'=>$task->id,'title'=>$task->discussion_name,'status'=>$task->is_completed?'Completed':'In progress','assignee'=>$task->assigneeUser->name ?? 'Unassigned','project'=>$task->projectDetail->project_name ?? '','due_date'=>$task->due_date,'description'=>html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div)>/i',"\n",$task->discussion_description ?? '')),ENT_QUOTES|ENT_HTML5,'UTF-8')],'messages'=>$comments->take(50)->reverse()->values()->map(fn($comment)=>$this->message($comment)),'has_more'=>$more]);
 }
 public function store(Request $http,PdtDesignRequest $designRequest)
 {
  $task=$this->task($http,$designRequest);abort_unless($task,404,'This request has no linked project task.');
  $data=$http->validate(['message'=>'required|string|max:5000']);$text=trim($data['message']);abort_if($text==='',422,'Enter a message.');
  $comment=PmSectionDiscussionComment::create(['project_id'=>$task->project_id,'section_id'=>$task->section_id,'section_discussion_id'=>$task->id,'is_sub_discussion'=>0,'comment'=>nl2br(e($text)),'user_id'=>$http->user()->id,'date'=>now()->toDateTimeString()]);
  $comment->load('userInfo');return response()->json($this->message($comment),201);
 }
}
