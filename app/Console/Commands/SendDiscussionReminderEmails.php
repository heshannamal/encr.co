<?php

namespace App\Console\Commands;

use App\Models\PmSectionDiscussion;
use App\Models\User;
use App\Services\EmailNotificationBuilderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendDiscussionReminderEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'discussion:reminder-email';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email when sub discussion due date is before passed';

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
        Log::info('Cron started: discussion:reminder-email');

        $tomorrow = Carbon::tomorrow()->toDateString();

        $discussions = PmSectionDiscussion::whereDate('due_date', $tomorrow)
            ->where('is_completed', 0)
            ->get();

        foreach ($discussions as $discussion) {

            $assignee = User::find($discussion->assignee_id);
            $creator  = User::find($discussion->user_id);
            $formattedDate = Carbon::parse($discussion->due_date)->format('M d Y');

            if ($assignee) {
                // Mail::mailer('smtp')
                //     ->to($assignee->email)
                //     ->later(
                //         now()->addSeconds(2),
                //         new \App\Mail\DiscussionDueMail(
                //             'emails.discussion_reminder_assignee',
                //             [
                //                 'subject' => 'Action Required: Task Due by '.$formattedDate,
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
                        'key_email_discussion_reminder_assignee',
                        [
                            'subject' => 'Action Required: Task Due by ',
                            'formattedDate' => $formattedDate,
                            'assigneeName' => $assignee->name,
                            'AssignedBy' => $creator->name,
                            'discussionName' => $discussion->discussion_name,
                            'description' => $discussion->discussion_description,
                            'dueDate' => $discussion->due_date,
                            'projectId' => $discussion->project_id,
                            'discussionId' => $discussion->id

                        ]
                    );

                    Log::info('Reminder sent to assignee: ' . $assignee->email);
                }
            }
        }
        Log::info('Cron finished: discussion:reminder-email');

        return Command::SUCCESS;
    }
}
