<?php

namespace App\Console\Commands;

use App\Models\PmSectionDiscussion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\EmailNotificationBuilderService;

class SendDiscussionAssignEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'discussion:assign-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send assigned discussion emails';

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
        Log::info('Cron started: discussion:assign-email');

        $discussions = PmSectionDiscussion::where('email_sent', 0)
            ->where('is_completed', 0)
            ->whereNotNull('assignee_id')
            ->get();

        foreach ($discussions as $discussion) {

            $assignee = User::find($discussion->assignee_id);
            $creator = User::find($discussion->user_id);

            if (!$assignee || !$assignee->email) {
                continue;
            }

            // Mail::mailer('smtp')
            //     ->to($assignee->email)
            //     ->later(
            //         now()->addSeconds(2),
            //         new \App\Mail\DiscussionDueMail(
            //             'emails.discussion_overdue_assignee',
            //             [
            //                 'subject' => 'New Task Assigned',
            //                 'assigneeName' => $assignee->name,
            //                 'AssignedBy' => $creator ? $creator->name : 'N/A',
            //                 'discussionName' => $discussion->discussion_name,
            //                 'description' => $discussion->discussion_description,
            //                 'dueDate' => $discussion->due_date,
            //                 'projectId' => $discussion->project_id
            //             ]
            //         )
            //     );
            
            // app(EmailNotificationBuilderService::class)->sendEmailFromTemplate(
            $section = $discussion->section;
            if ($section && is_null($section->order_id)) {
                app(EmailNotificationBuilderService::class)->sendEmailFromTemplate(
                    'key_email_discussion_assign',
                    [
                        'subject' => 'New Task Assigned',
                        'assigneeName' => $assignee->name,
                        'AssignedBy' => $creator->name,
                        'discussionName' => $discussion->discussion_name,
                        'description' => $discussion->discussion_description,
                        'dueDate' => $discussion->due_date,
                        'projectId' => $discussion->project_id,
                        'discussionId' => $discussion->id

                    ]
                );

                Log::info('Discussion email sent', [
                    'discussion_id' => $discussion->id,
                    'email' => $assignee->email
                ]);
            }

            $discussion->email_sent = 1;
            $discussion->email_sent_at = now();
            $discussion->save();

            // Log::info('Discussion email sent', [
            //     'discussion_id' => $discussion->id,
            //     'email' => $assignee->email
            // ]);
        }

        Log::info('Cron finished: discussion:assign-email');

        return 0;
    }
}
