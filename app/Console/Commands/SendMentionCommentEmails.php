<?php

namespace App\Console\Commands;

use App\Models\PmSection;
use App\Models\PmSectionDiscussion;
use App\Models\PmSectionDiscussionComment;
use App\Models\PmSectionSubDiscussion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendMentionCommentEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'comments:send-mention-emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send mention comment emails';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $comments = PmSectionDiscussionComment::where('email_sent', 0)
            ->whereNotNull('mentioned_users')
            ->get();

        foreach ($comments as $comment) {

            try {

                if ($comment->is_sub_discussion == 0) {

                    $taskInfo = PmSectionDiscussion::find(
                        $comment->section_discussion_id
                    );
                    $taskType = "discussion";
                } else {

                    $taskInfo = PmSectionSubDiscussion::find(
                        $comment->sub_section_discussion_id
                    );
                    $taskType = "sub_discussion";
                }

                $commentedUser = User::find($comment->user_id);

                if (!$commentedUser) {
                    continue;
                }

                $section = null;

                if ($taskInfo) {

                    $section = PmSection::find(
                        $taskInfo->section_id
                    );
                }

                if (!$taskInfo) {
                    continue;
                }

                $mentionedUsers = explode(',', $comment->mentioned_users);

                $mentionedUserNames = User::whereIn('id', $mentionedUsers)
                    ->pluck('name')
                    ->toArray();

                $projectInfo = Project::find($comment->project_id);
                if (!$projectInfo) {
                    continue;
                }

                foreach ($mentionedUsers as $userId) {

                    $user = User::find($userId);

                    // Log::info('Mention User Check', [
                    //     'user_id' => $userId,
                    //     'user_found' => !empty($user),
                    //     'email' => $user->email ?? null
                    // ]);

                    if (!$user || empty($user->email)) {
                        continue;
                    }
                    $recentComments = $taskInfo->comments()
                        ->with('userInfo:id,name,profile_pic')
                        ->latest()
                        ->limit(5)
                        ->get()
                        ->reverse()
                        ->values();

                    Mail::mailer('smtp')
                        ->to($user->email)
                        ->later(
                            now()->addSeconds(2),
                            new \App\Mail\DiscussionDueMail(
                                'emails.discussion_reminder_assignee',
                                [
                                    'subject' => 'Task Comment Notification',
                                    'user_id' => $user->id,
                                    'commented_user' => $commentedUser->name,
                                    'commented_user_profile' => $commentedUser->profile_pic,
                                    'project_id' => $projectInfo->id ?? null,
                                    'mention_users' => implode(', ', $mentionedUserNames),
                                    'project_name' => $projectInfo->project_name ?? null,
                                    'user' => $user->name,
                                    'email' => $user->email,
                                    'task_id' => $taskInfo->id,
                                    'task_name' => $taskInfo->discussion_name,
                                    'task_type' => $taskType,
                                    'task_due_date' => !empty($taskInfo->due_date) ? \Carbon\Carbon::parse($taskInfo->due_date)->format('M d, Y') : 'No Due Date',
                                    'section_name' => $section?->section_name,
                                    'comment_id' => $comment->id,
                                    'comment' => $comment->comment,
                                    'created_at' => $comment->created_at,
                                    'recent_comments' => $recentComments,
                                ]
                            )
                        );

                    // Log::info('Ready To Send Email', [
                    //     'user_id' => $user->id,
                    //     'commented_user' => $commentedUser->name,
                    //     'commented_user_profile' => $commentedUser->profile_pic,
                    //     'project_id' => $projectInfo->id ?? null,
                    //     'mention_users' => implode(', ', $mentionedUserNames),
                    //     'project_name' => $projectInfo->project_name ?? null,
                    //     'user' => $user->name,
                    //     'email' => $user->email,
                    //     'task_id' =>  $taskInfo->id,
                    //     'task_name' => $taskInfo->discussion_name,
                    //     'task_type' => $taskType,
                    //     'task_due_date' => $taskInfo->due_date,
                    //     'section_name' => $section->section_name,
                    //     'comment_id' => $comment->id,
                    //     'comment' => $comment->comment,
                    //     'recent_comments' => $recentComments,
                    // ]);
                }

                $comment->update([
                    'email_sent' => 1,
                    'email_sent_at' => now()
                ]);
            } catch (\Exception $e) {

                Log::error('Mention email failed', [
                    'comment_id' => $comment->id,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}
