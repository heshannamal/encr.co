<?php

namespace App\Console\Commands;

use App\Models\PmSectionSubDiscussion;
use App\Models\User;
use App\Services\EmailNotificationBuilderService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendSubDiscussionReminderEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subdiscussion:reminder-email';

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
        Log::info('Cron started: sub discussion:reminder-email');

        $tomorrow = Carbon::tomorrow()->toDateString();

        $subDiscussions = PmSectionSubDiscussion::whereDate('due_date', $tomorrow)
            ->where('is_completed', 0)
            ->get();

        foreach ($subDiscussions as $sub) {

            $assignee = User::find($sub->assignee_id);
            $creator  = User::find($sub->user_id);
            $formattedDate = Carbon::parse($sub->due_date)->format('M d Y');

            if ($assignee) {
                // Mail::mailer('smtp')
                //     ->to($assignee->email)
                //     ->later(
                //         now()->addSeconds(2),
                //         new \App\Mail\DiscussionDueMail(
                //             'emails.discussion_reminder_assignee',
                //             [
                //                 'subject' => 'Action Required: Task Due by ' . $formattedDate,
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
                        'key_email_discussion_reminder_assignee',
                        [
                            'subject' => 'Action Required: Task Due by ',
                            'formattedDate' => $formattedDate,
                            'assigneeName' => $assignee->name,
                            'AssignedBy' => $creator->name,
                            'discussionName' => $sub->discussion_name,
                            'description' => $sub->discussion_description,
                            'dueDate' => $sub->due_date,
                            'projectId' => $sub->project_id,
                            'subDiscussionId' => $sub->id

                        ]
                    );

                    Log::info('Reminder sent to assignee: ' . $assignee->email);
                }
            }
        }
        Log::info('Cron finished: sub discussion:reminder-email');

        return Command::SUCCESS;
    }
}
