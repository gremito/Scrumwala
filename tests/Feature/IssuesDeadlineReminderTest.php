<?php

namespace Tests\Feature;

use App\Issue;
use App\IssueStatus;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US3: one daily e-mail listing open issues due within 24 hours (data-model.md Issue.deadline).
 * MAIL_MAILER=array and MAIL_* test addresses come from phpunit.xml.
 */
class IssuesDeadlineReminderTest extends TestCase {

	use RefreshDatabase, BuildsBoards;

	private function sentMessages(): array
	{
		return app('mailer')->getSymfonyTransport()->messages()->all();
	}

	public function testOneMailListsOpenIssuesDueWithinADay()
	{
		$this->travelTo('2030-01-15 06:00:00');
		$this->signIn();
		$ids = $this->chainIn($this->backlog($this->project()), ['Due soon', 'Due later today', 'Done already', 'Next week']);
		Issue::whereKey([$ids['Due soon'], $ids['Due later today'], $ids['Done already']])->update(['deadline' => '2030-01-15 23:55:55']);
		Issue::whereKey($ids['Done already'])->update(['status_id' => IssueStatus::getIdByMachineName('complete')]);
		Issue::whereKey($ids['Next week'])->update(['deadline' => '2030-01-22 23:55:55']);

		$this->artisan('issuesDeadlineReminder')->assertSuccessful();

		$messages = $this->sentMessages();
		$this->assertCount(1, $messages);
		$email = $messages[0]->getOriginalMessage();
		$this->assertSame('Daily report: 2 issues with deadlines within a day', $email->getSubject());
		$this->assertSame('owner@example.test', $email->getTo()[0]->getAddress());
		$this->assertSame('scrumwala@example.test', $email->getFrom()[0]->getAddress());
		$this->assertStringContainsString('Due soon', $email->getHtmlBody());
		$this->assertStringContainsString('Due later today', $email->getHtmlBody());
		$this->assertStringNotContainsString('Done already', $email->getHtmlBody());
		$this->assertStringNotContainsString('Next week', $email->getHtmlBody());
	}

	public function testNoMailWithoutQualifyingIssues()
	{
		$this->travelTo('2030-01-15 06:00:00');
		$this->signIn();
		$ids = $this->chainIn($this->backlog($this->project()), ['Next week']);
		Issue::whereKey($ids['Next week'])->update(['deadline' => '2030-01-22 23:55:55']);

		$this->artisan('issuesDeadlineReminder')->assertSuccessful();

		$this->assertCount(0, $this->sentMessages());
	}

	public function testScheduledDailyAt0530InProductionOnly()
	{
		$events = collect(app(Schedule::class)->events())
			->filter(fn ($event) => str_contains($event->command, 'issuesDeadlineReminder'));

		$this->assertCount(1, $events);
		$event = $events->first();
		$this->assertSame('30 5 * * *', $event->expression);
		$this->assertSame(['production'], $event->environments);
	}

}
