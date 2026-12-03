<?php namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\IssueStatus;
class IssuesDeadlineReminder extends Command {

    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'issuesDeadlineReminder';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send issues with deadline within 24hrs via email';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $currentTimestamp = Carbon::now()->toDateTimeString();
        $tomorrowTimestamp = Carbon::now()->addDay()->toDateTimeString();

        $issuesWithDeadlineWithinADay =
            DB::table('issues')
            ->select('id','deadline','title')
            ->where('deadline', '>=', $currentTimestamp)
            ->where('deadline', '<', $tomorrowTimestamp)
            ->where('status_id', '!=', IssueStatus::getIdByMachineName('complete'))
            ->where('status_id', '!=', IssueStatus::getIdByMachineName('archive'))
            // array like 5.1's get(): an empty result must stay falsy so no mail is sent
            ->get()->all();
         
         if($issuesWithDeadlineWithinADay)
         {
            Mail::send('emails.issuesDeadlineReminder',
                ['issuesWithDeadlineWithinADay' => $issuesWithDeadlineWithinADay],
                function($message) use($issuesWithDeadlineWithinADay)
            {
                $message->from(env('MAIL_FROM_ADDRESS'), env('APP_NAME'));
                $message->to(env('MAIL_TO_ADDRESS'), env('MAIL_TO_NAME'))
                    ->subject('Daily report: ' . count($issuesWithDeadlineWithinADay) .
                            ' issues with deadlines within a day');
            });
         }
    }
}
