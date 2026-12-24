<?php

namespace App\Console\Commands;

use App\Models\PmSectionSubDiscussion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\EmailNotificationBuilderService;

class SendSubDiscussionAssignEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subdiscussion:assign-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send assigned sub discussion emails';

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
        Log::info('Cron started: subdiscussion:assign-email');

        $subDiscussions = PmSectionSubDiscussion::where('email_sent', 0)
            ->where('is_completed', 0)
            ->whereNotNull('assignee_id')
            ->get();

        foreach ($subDiscussions as $sub) {

            $assignee = User::find($sub->assignee_id);
            $creator = User::find($sub->user_id);

            if ($assignee) {

                // Mail::mailer('smtp')
                //     ->to($assignee->email)
                //     ->later(
                //         now()->addSeconds(2),
                //         new \App\Mail\DiscussionDueMail(
                //             'emails.subdiscussion_overdue_assignee',
                //             [
                //                 'subject' => 'New Sub Task Assigned',
                //                 'assigneeName' => $assignee->name,
                //                 'AssignedBy' => $creator ? $creator->name : 'N/A',
                //                 'discussionName' => $sub->discussion_name,
                //                 'description' => $sub->discussion_description,
                //                 'dueDate' => $sub->due_date,
                //                 'projectId' => $sub->project_id
                //             ]
                //         )
                //     );

                $section = $sub->section;
                if ($section && is_null($section->order_id)) {
                    app(EmailNotificationBuilderService::class)->sendEmailFromTemplate(
                        'key_email_sub_discussion_assign',
                        [
                            'subject' => 'New Sub Task Assigned',
                            'assigneeName' => $assignee->name,
                            'AssignedBy' => $creator->name,
                            'discussionName' => $sub->discussion_name,
                            'description' => $sub->discussion_description,
                            'dueDate' => $sub->due_date,
                            'projectId' => $sub->project_id,
                            'subDiscussionId' => $sub->id

                        ]
                    );

                    Log::info('Sub discussion email sent', [
                        'sub_discussion_id' => $sub->id,
                        'email' => $assignee->email
                    ]);
                }

                $sub->update([
                    'email_sent' => 1,
                    'email_sent_at' => now()
                ]);
            }
        }

        Log::info('Cron finished: subdiscussion:assign-email');

        return 0;
    }
}
