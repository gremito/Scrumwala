<?php

namespace Tests\Feature;

use App\Issue;
use App\IssueStatus;
use App\Sprint;
use App\SprintStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US2: sprints (data-model.md Sprint.from_date, Sprint.to_date) — add, activate, complete.
 */
class SprintTest extends TestCase {

	use RefreshDatabase, BuildsBoards;

	protected function setUp(): void
	{
		parent::setUp();
		$this->signIn();
	}

	public function testAddSprintFromThePlanPage()
	{
		$project = $this->project();
		$plan = '/projects/'.$project->id.'/plan';

		$this->from($plan)->post('/sprints/add', ['name' => 'Sprint One', 'project_id' => $project->id])
			->assertRedirect($plan)->assertSessionHas('sprintadded', 'Sprint One');

		$sprint = Sprint::where('project_id', $project->id)->where('machine_name', 'sprintone')->firstOrFail();
		$this->assertSame('Sprint One', $sprint->name);
		$this->assertSame(1, (int) $sprint->sort_order);
		$this->assertSame(SprintStatus::getIdByMachineName('inactive'), (int) $sprint->status_id);
		$this->assertFalse($sprint->from_date);
		$this->assertFalse($sprint->to_date);
	}

	public function testAddSprintValidation()
	{
		$project = $this->project();

		$this->from('/projects/'.$project->id.'/plan')->post('/sprints/add', ['name' => 'ab', 'project_id' => $project->id])
			->assertSessionHasErrors('name');

		$this->assertSame(1, Sprint::where('project_id', $project->id)->count());
	}

	public function testActivateASprintDeactivatesTheCurrentOne()
	{
		$project = $this->project();
		$current = Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Current', 'machine_name' => 'current',
			'status_id' => SprintStatus::getIdByMachineName('active')]);
		$next = Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Next', 'machine_name' => 'next']);
		$plan = '/projects/'.$project->id.'/plan';

		$this->from($plan)->patch('/sprints/activate', [
			'name' => 'Next renamed', 'machine_name' => 'next', 'project_id' => $project->id,
			'from_date' => '2030-01-01', 'to_date' => '2030-01-14',
		])->assertRedirect($plan);

		$this->assertSame(SprintStatus::getIdByMachineName('inactive'), (int) $current->fresh()->status_id);
		$next = $next->fresh();
		$this->assertSame(SprintStatus::getIdByMachineName('active'), (int) $next->status_id);
		$this->assertSame('Next renamed', $next->name);
		$this->assertSame('2030-01-01 01:01:01', $next->from_date->toDateTimeString());
		$this->assertSame('2030-01-14 23:55:55', $next->to_date->toDateTimeString());
		$this->assertSame((int) Sprint::max('sort_order'), (int) $next->sort_order);
	}

	public function testActivateValidation()
	{
		$project = $this->project();

		$this->from('/projects/'.$project->id.'/plan')->patch('/sprints/activate', [
			'name' => 'Next', 'machine_name' => 'backlog', 'project_id' => $project->id, 'from_date' => 'soon',
		])->assertSessionHasErrors(['from_date', 'to_date']);
	}

	public function testTheBacklogCannotBeActivated()
	{
		$project = $this->project();

		$this->patch('/sprints/activate', [
			'name' => 'Backlog', 'machine_name' => 'backlog', 'project_id' => $project->id,
			'from_date' => '2030-01-01', 'to_date' => '2030-01-14',
		])->assertNotFound();
	}

	public function testCompleteASprintWhoseIssuesAreDone()
	{
		$project = $this->project();
		$sprint = Sprint::factory()->create(['project_id' => $project->id, 'machine_name' => 'done']);
		$ids = $this->chainIn($sprint, ['Finished', 'Shelved']);
		Issue::whereKey($ids['Finished'])->update(['status_id' => IssueStatus::getIdByMachineName('complete')]);
		Issue::whereKey($ids['Shelved'])->update(['status_id' => IssueStatus::getIdByMachineName('archive')]);

		$this->post('/sprints/complete', ['sprintMachineName' => 'done', 'projectId' => $project->id])
			->assertOk()->assertExactJson([
				'message' => 'This sprint has been set to complete',
				'sprintMachineName' => 'done',
				'status' => 1,
			]);

		$this->assertSame(SprintStatus::getIdByMachineName('complete'), (int) $sprint->fresh()->status_id);
	}

	public function testASprintWithOpenIssuesIsNotCompleted()
	{
		$project = $this->project();
		$sprint = Sprint::factory()->create(['project_id' => $project->id, 'machine_name' => 'open']);
		$this->chainIn($sprint, ['Still open']);

		$this->post('/sprints/complete', ['sprintMachineName' => 'open', 'projectId' => $project->id])
			->assertOk()->assertExactJson([
				'message' => 'All issues in the sprint should be complete or archived before setting a sprint to complete',
				'sprintMachineName' => 'open',
				'status' => 0,
			]);

		$this->assertSame(SprintStatus::getIdByMachineName('inactive'), (int) $sprint->fresh()->status_id);
	}

}
