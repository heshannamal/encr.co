<?php

namespace App\Console\Commands;

use App\Models\PmSectionDiscussion;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\EmailNotificationBuilderService;

class SendDiscussionDueEmails extends Command
{
    /**
     * The name and signature of the console command.
     *php artisan discussion:due-email
     * @var string
     */
    protected $signature = 'discussion:due-email';


    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email when discussion due date is passed';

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


        $today = Carbon::today();

        $discussions = PmSectionDiscussion::whereDate('due_date', '<', $today)
            ->where('is_completed', 0)
            ->get();

        foreach ($discussions as $discussion) {

            $assignee = User::find($discussion->assignee_id);
            $creator  = User::find($discussion->user_id);

            if ($assignee) {
                // Mail::mailer('smtp')
                //     ->to($assignee->email)
                //     ->later(
                //         now()->addSeconds(2),
                //         new \App\Mail\DiscussionDueMail(
                //             'emails.discussion_overdue_assignee',
                //             [
                //                 'subject' => 'Overdue Task – Action Required',
                //                 'assigneeName' => $assignee->name,
                //                 'AssignedBy' => $creator->name,
                //                 'discussionName' => $discussion->discussion_name,
                //                 'description' => $discussion->discussion_description,
                //                 'dueDate' => $discussion->due_date,
                //                 'projectId' => $discussion->project_id
                //             ]
                //         )
                //     );

                $section = $discussion->section;
                if ($section && is_null($section->order_id)) {
                    app(EmailNotificationBuilderService::class)->sendEmailFromTemplate(
                        'key_email_discussion_overdue_assignee',
                        [
                            'subject' => 'Overdue Task – Action Required',
                            'assigneeName' => $assignee->name,
                            'AssignedBy' => $creator->name,
                            'discussionName' => $discussion->discussion_name,
                            'description' => $discussion->discussion_description,
                            'dueDate' => $discussion->due_date,
                            'projectId' => $discussion->project_id,
                            'discussionId' => $discussion->id

                        ]
                    );
                    Log::info('Assignee email sent to: ' . $assignee->email);
                }
            }

            // if ($creator) {
            //     $assigneeName = $assignee ? $assignee->name : 'N/A';
            //     Mail::mailer('smtp')
            //         ->to($creator->email)
            //         ->later(
            //             now()->addSeconds(4),
            //             new \App\Mail\DiscussionDueMail(
            //                 'emails.discussion_overdue_creator',
            //                 [
            //                     'subject' => '⚠️ Assigned Discussion Overdue',
            //                     'creatorName' => $creator->name,
            //                     'discussionName' => $discussion->discussion_name,
            //                     'assigneeName' => $assigneeName,
            //                     'dueDate' => $discussion->due_date,
            //                 ]
            //             )
            //         );

            //     Log::info('Creator email sent to: ' . $creator->email);
            // }
        }

        return Command::SUCCESS;
    }
}
