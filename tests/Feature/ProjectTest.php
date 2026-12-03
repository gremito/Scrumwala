<?php

namespace Tests\Feature;

use App\Project;
use App\Sprint;
use App\SprintStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US2: projects (data-model.md Project.deadline) behave as in 5.1.
 */
class ProjectTest extends TestCase {

	use RefreshDatabase, BuildsBoards;

	protected function setUp(): void
	{
		parent::setUp();
		$this->signIn();
	}

	public function testIndexListsProjects()
	{
		$project = $this->project(['name' => 'Visible Project']);

		$this->get('/projects')->assertOk()->assertSee('Visible Project')->assertSee('/projects/'.$project->id);
	}

	public function testIndexShowsDeadlineAndActiveSprintDates()
	{
		$project = $this->project(['name' => 'Busy Project', 'deadline' => '2030-02-01']);
		Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Live sprint', 'machine_name' => 'live',
			'status_id' => SprintStatus::getIdByMachineName('active'), 'from_date' => '2030-01-01', 'to_date' => '2030-01-14']);

		$this->get('/projects')->assertOk()
			->assertSee('Deadline:')
			->assertSee('Live sprint')
			->assertSee('January 01, 2030')
			->assertSee('January 14, 2030');
	}

	public function testCreatingAProjectAddsItsBacklogSprint()
	{
		$this->get('/projects/create')->assertOk()->assertSee('name="issue_prefix"', false);

		$this->post('/projects', [
			'name' => 'Website', 'slug' => 'website', 'issue_prefix' => 'WEB', 'deadline' => '',
		])->assertRedirect('/projects');

		$project = Project::where('slug', 'website')->firstOrFail();
		$this->assertSame($this->owner->id, (int) $project->user_id);
		$this->assertFalse($project->deadline, 'empty deadline reads as false (5.1 accessor)');

		$sprints = Sprint::where('project_id', $project->id)->get();
		$this->assertCount(1, $sprints);
		$this->assertSame('backlog', $sprints[0]->machine_name);
		$this->assertSame('Backlog', $sprints[0]->name);
		$this->assertSame(0, (int) $sprints[0]->sort_order);
		$this->assertSame(SprintStatus::getIdByMachineName('inactive'), (int) $sprints[0]->status_id);
	}

	public function testDeadlineIsStoredAtTheEndOfTheDay()
	{
		$this->post('/projects', [
			'name' => 'Dated', 'slug' => 'dated', 'issue_prefix' => 'DAT', 'deadline' => '2030-01-15',
		])->assertRedirect('/projects');

		$this->assertSame('2030-01-15 23:55:55', Project::where('slug', 'dated')->firstOrFail()->deadline->toDateTimeString());
	}

	public function testValidationErrorsSaveNothing()
	{
		$this->project(['slug' => 'taken']);

		$this->from('/projects/create')->post('/projects', [
			'name' => 'ab', 'slug' => 'taken', 'issue_prefix' => 'A1', 'deadline' => '15/01/2030',
		])->assertRedirect('/projects/create')
			->assertSessionHasErrors(['name', 'slug', 'issue_prefix', 'deadline'])
			->assertSessionHasInput('name', 'ab');

		$this->assertSame(1, Project::count());
	}

	public function testShowWithoutAndWithAnActiveSprint()
	{
		$project = $this->project(['name' => 'Board Project']);
		$this->get('/projects/'.$project->id)->assertOk()->assertSee('Board Project');

		$sprint = Sprint::factory()->create(['project_id' => $project->id, 'name' => 'Live', 'machine_name' => 'live',
			'status_id' => SprintStatus::getIdByMachineName('active')]);
		$this->chainIn($sprint, ['Visible issue']);

		$this->get('/projects/'.$project->id)->assertOk()->assertSee('Visible issue');
	}

	public function testPlanAndEditPagesRender()
	{
		$project = $this->project(['name' => 'Planned', 'deadline' => '2030-02-01']);
		$this->chainIn($this->backlog($project), ['Backlog item']);

		$this->get('/projects/'.$project->id.'/plan')->assertOk()->assertSee('Backlog item');
		$this->get('/projects/'.$project->id.'/edit')->assertOk()
			->assertSee('value="Planned"', false)
			->assertSee('value="2030-02-01"', false);
	}

	public function testUpdate()
	{
		$project = $this->project(['name' => 'Old name', 'slug' => 'oldslug', 'issue_prefix' => 'OLD']);

		// unique rules ignore the project itself
		$this->patch('/projects/'.$project->id, [
			'name' => 'New name', 'slug' => 'oldslug', 'issue_prefix' => 'OLD', 'deadline' => '',
		])->assertRedirect('/projects');

		$this->assertSame('New name', $project->fresh()->name);
	}

	public function testUpdateRejectsAnotherProjectsSlug()
	{
		$this->project(['slug' => 'first']);
		$project = $this->project(['slug' => 'second']);

		$this->from('/projects/'.$project->id.'/edit')->patch('/projects/'.$project->id, [
			'name' => $project->name, 'slug' => 'first', 'issue_prefix' => $project->issue_prefix,
		])->assertSessionHasErrors('slug');

		$this->assertSame('second', $project->fresh()->slug);
	}

	public function testUnknownProjectIs404()
	{
		$this->get('/projects/999999')->assertNotFound();
		$this->get('/projects/999999/plan')->assertNotFound();
	}

	public function testDestroyIsANoOp()
	{
		$project = $this->project();

		$this->delete('/projects/'.$project->id)->assertOk();

		$this->assertNotNull($project->fresh());
	}

}
