<?php

namespace App\Console\Commands;

use App\Models\PmSectionSubDiscussion;
use App\Models\User;
use App\Services\EmailNotificationBuilderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendSubDiscussionDueEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subdiscussion:due-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email when sub discussion due date is passed';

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
        Log::info('Cron started: subdiscussion:due-email');

        $today = Carbon::today();

        $subDiscussions = PmSectionSubDiscussion::whereDate('due_date', '<', $today)
            ->where('is_completed', 0)
            ->get();

        foreach ($subDiscussions as $sub) {

            $assignee = User::find($sub->assignee_id);
            $creator  = User::find($sub->user_id);

            $assigneeName = $assignee ? $assignee->name : 'N/A';

            if ($assignee) {
                // Mail::mailer('smtp')
                //     ->to($assignee->email)
                //     ->later(
                //         now()->addSeconds(2),
                //         new \App\Mail\DiscussionDueMail(
                //             'emails.subdiscussion_overdue_assignee',
                //             [
                //                 'subject' => 'Overdue Task – Action Required',
                //                 'assigneeName' => $assignee->name,
                //                 'AssignedBy' => $creator->name,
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
                        'key_email_subdiscussion_overdue_assignee',
                        [
                            'subject' => 'Overdue Task – Action Required',
                            'assigneeName' => $assignee->name,
                            'AssignedBy' => $creator->name,
                            'discussionName' => $sub->discussion_name,
                            'description' => $sub->discussion_description,
                            'dueDate' => $sub->due_date,
                            'projectId' => $sub->project_id,
                            'subDiscussionId' => $sub->id

                        ]
                    );
                }
            }

            // if ($creator) {
            //     Mail::mailer('smtp')
            //         ->to($creator->email)
            //         ->later(
            //             now()->addSeconds(4),
            //             new \App\Mail\DiscussionDueMail(
            //                 'emails.subdiscussion_overdue_creator',
            //                 [
            //                     'subject' => '⚠️ Assigned Sub Discussion Overdue',
            //                     'creatorName' => $creator->name,
            //                     'subDiscussionName' => $sub->discussion_name,
            //                     'assigneeName' => $assigneeName,
            //                     'dueDate' => $sub->due_date,
            //                 ]
            //             )
            //         );
            // }
        }

        Log::info('Cron finished: subdiscussion:due-email');

        return Command::SUCCESS;
    }
}
