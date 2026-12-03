<?php

namespace Tests\Feature;

use App\Issue;
use App\IssueStatus;
use App\Sprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US2 / FR-003: the issue linked list (data-model.md Issue.sort_prev, Issue.sort_next) behaves exactly as in 5.1.
 */
class IssueOrderingTest extends TestCase {

	use RefreshDatabase, BuildsBoards;

	protected function setUp(): void
	{
		parent::setUp();
		$this->signIn();
	}

	public function testNewIssuesAreAppendedToTheBacklog()
	{
		$project = $this->project();
		$this->addIssues($project, ['Alpha', 'Bravo', 'Charlie']);

		$this->assertOrder($this->backlog($project), ['Alpha', 'Bravo', 'Charlie']);
		$this->assertSame(IssueStatus::getIdByMachineName('todo'), (int) Issue::where('title', 'Alpha')->value('status_id'));
		$this->assertSame($this->owner->id, (int) Issue::where('title', 'Alpha')->value('user_id'));
	}

	public function testQuickAddAppendsAndRedirectsBack()
	{
		$project = $this->project();
		$this->addIssues($project, ['Alpha']);
		$this->travel(1)->seconds();

		$this->from('/projects/'.$project->id.'/plan')->post('/issues/quickAdd', [
			'title' => 'Quick',
			'project_id' => $project->id,
			'type_id' => $this->typeId('bug'),
		])->assertRedirect('/projects/'.$project->id.'/plan');

		$this->assertOrder($this->backlog($project), ['Alpha', 'Quick']);
	}

	public function testArchivedIssuesAreSkippedWhenAppending()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo']);
		$this->post('/issues/statuschange', ['issueId' => $ids['Bravo'], 'machineNameOfNewIssueStatus' => 'archive',
			'prevIssueId' => $ids['Alpha'], 'nextIssueId' => '']);
		$this->addIssues($project, ['Charlie']);

		$this->assertOrder($this->backlog($project), ['Alpha', 'Charlie']);
	}

	public function testReorderWithinASprint()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo', 'Charlie']);

		$this->post('/issues/sortorder', [
			'issueId' => $ids['Charlie'],
			'projectId' => $project->id,
			'newPrevIssueId' => $ids['Alpha'],
			'newNextIssueId' => $ids['Bravo'],
		])->assertOk()->assertSeeText("Issue's sort order has been updated successfully.");

		$this->assertOrder($this->backlog($project), ['Alpha', 'Charlie', 'Bravo']);
	}

	public function testReorderToTheTop()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo', 'Charlie']);

		$this->post('/issues/sortorder', [
			'issueId' => $ids['Bravo'],
			'projectId' => $project->id,
			'newNextIssueId' => $ids['Alpha'],
		])->assertOk();

		$this->assertOrder($this->backlog($project), ['Bravo', 'Alpha', 'Charlie']);
	}

	public function testMoveToAnotherSprintBetweenTwoIssues()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo', 'Charlie']);
		$sprint = Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Two', 'machine_name' => 'two']);
		$other = $this->chainIn($sprint, ['Xray', 'Yankee']);

		$this->post('/issues/sprintchange', [
			'issueId' => $ids['Bravo'],
			'projectId' => $project->id,
			'machineNameOfNewSprint' => 'two',
			'prevIssueId' => $other['Xray'],
			'nextIssueId' => $other['Yankee'],
		])->assertOk()->assertSeeText("Issue's sprint association has been updated successfully.");

		$this->assertOrder($this->backlog($project), ['Alpha', 'Charlie']);
		$this->assertOrder($sprint, ['Xray', 'Bravo', 'Yankee']);
	}

	public function testMoveIntoAnEmptySprint()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo']);
		$sprint = Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Two', 'machine_name' => 'two']);

		$this->post('/issues/sprintchange', [
			'issueId' => $ids['Alpha'],
			'projectId' => $project->id,
			'machineNameOfNewSprint' => 'two',
		])->assertOk();

		$this->assertOrder($this->backlog($project), ['Bravo']);
		$this->assertOrder($sprint, ['Alpha']);
	}

	public function testMoveToAnUnknownSprintChangesNothing()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo']);

		$this->post('/issues/sprintchange', [
			'issueId' => $ids['Alpha'],
			'projectId' => $project->id,
			'machineNameOfNewSprint' => 'nope',
		])->assertOk()->assertSeeText("There was an error updating the issue's sprint association");

		$this->assertOrder($this->backlog($project), ['Alpha', 'Bravo']);
	}

	public function testArchiveUnlinksTheIssue()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo', 'Charlie']);

		$this->post('/issues/statuschange', [
			'issueId' => $ids['Bravo'],
			'machineNameOfNewIssueStatus' => 'archive',
			'prevIssueId' => $ids['Alpha'],
			'nextIssueId' => $ids['Charlie'],
		])->assertOk()->assertSeeText('Issue status has been changed successfully.');

		$this->assertOrder($this->backlog($project), ['Alpha', 'Charlie']);
		$archived = Issue::findOrFail($ids['Bravo']);
		$this->assertNull($archived->sort_prev);
		$this->assertNull($archived->sort_next);
		$this->assertSame(IssueStatus::getIdByMachineName('archive'), (int) $archived->status_id);
	}

	public function testStatusChangeOnTheBoardKeepsTheOrder()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha', 'Bravo']);

		$this->post('/issues/statuschange', ['issueId' => $ids['Alpha'], 'machineNameOfNewIssueStatus' => 'inprogress'])
			->assertOk()->assertSeeText('Issue status has been changed successfully.');

		$this->assertSame(IssueStatus::getIdByMachineName('inprogress'), (int) Issue::findOrFail($ids['Alpha'])->status_id);
		$this->assertOrder($this->backlog($project), ['Alpha', 'Bravo']);
	}

	public function testUnknownStatusIsRejected()
	{
		$project = $this->project();
		$ids = $this->addIssues($project, ['Alpha']);

		$this->post('/issues/statuschange', ['issueId' => $ids['Alpha'], 'machineNameOfNewIssueStatus' => 'bogus'])
			->assertOk()->assertSeeText('There was an error updating the issue status');

		$this->assertSame(IssueStatus::getIdByMachineName('todo'), (int) Issue::findOrFail($ids['Alpha'])->status_id);
	}

	public function testUnknownIssueIs404AndChangesNothing()
	{
		$project = $this->project();
		$this->addIssues($project, ['Alpha', 'Bravo']);

		$this->post('/issues/sortorder', ['issueId' => 999999, 'projectId' => $project->id])->assertNotFound();

		$this->assertOrder($this->backlog($project), ['Alpha', 'Bravo']);
	}

}
