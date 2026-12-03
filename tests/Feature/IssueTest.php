<?php

namespace Tests\Feature;

use App\Issue;
use App\IssueStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * US2: issue pages, update, search and the statuses JSON (data-model.md Issue.deadline).
 */
class IssueTest extends TestCase {

	use RefreshDatabase, BuildsBoards;

	protected function setUp(): void
	{
		parent::setUp();
		$this->signIn();
	}

	public function testIndexPaginatesByFifteen()
	{
		$project = $this->project(['name' => 'Paged']);
		$titles = array_map(fn ($n) => sprintf('Paged issue %02d', $n), range(1, 16));
		$this->chainIn($this->backlog($project), $titles);

		$first = $this->get('/issues')->assertOk();
		$this->assertSame(15, substr_count($this->table($first), 'Paged issue '));
		$first->assertSee('Backlog')->assertSee('?page=2', false);

		$second = $this->get('/issues?page=2')->assertOk();
		$this->assertSame(1, substr_count($this->table($second), 'Paged issue '));
	}

	public function testCreatePageOffersProjectsAndTypes()
	{
		$project = $this->project(['name' => 'Selectable']);

		$this->get('/issues/create')->assertOk()
			->assertSee('<option value="'.$project->id.'">Selectable</option>', false)
			->assertSee('>Bug</option>', false);
	}

	public function testStoreValidation()
	{
		$this->from('/issues/create')->post('/issues', ['title' => 'ab', 'project_id' => ''])
			->assertRedirect('/issues/create')
			->assertSessionHasErrors(['title', 'project_id']);

		$this->assertSame(0, Issue::count());
	}

	public function testDeadlineIsStoredAtTheEndOfTheDay()
	{
		$project = $this->project();
		$this->post('/issues', ['title' => 'Dated', 'description' => 'x', 'project_id' => $project->id,
			'type_id' => $this->typeId('bug'), 'deadline' => '2030-01-15']);

		$issue = Issue::where('title', 'Dated')->firstOrFail();
		$this->assertSame('2030-01-15 23:55:55', $issue->deadline->toDateTimeString());
		$this->assertSame('x', $issue->description);
	}

	public function testShowAndEditPages()
	{
		$project = $this->project(['name' => 'Owner project']);
		$ids = $this->chainIn($this->backlog($project), ['Shown issue']);
		Issue::whereKey($ids['Shown issue'])->update(['deadline' => '2030-03-04 23:55:55']);

		$this->get('/issues/'.$ids['Shown issue'])->assertOk()
			->assertSee('Shown issue')->assertSee('Owner project')->assertSee('To Do');

		$this->get('/issues/'.$ids['Shown issue'].'/edit')->assertOk()
			->assertSee('value="Shown issue"', false)
			->assertSee('value="2030-03-04"', false)
			->assertSee('<option value="'.IssueStatus::getIdByMachineName('todo').'" selected="selected">To Do</option>', false);

		$this->get('/issues/999999')->assertNotFound();
	}

	public function testUpdateRedirectsToTheProjectWithAFlashMessage()
	{
		$project = $this->project();
		$ids = $this->chainIn($this->backlog($project), ['Before']);

		$this->patch('/issues/'.$ids['Before'], [
			'title' => 'After',
			'description' => 'changed',
			'project_id' => $project->id,
			'status_id' => IssueStatus::getIdByMachineName('inprogress'),
			'type_id' => $this->typeId('story'),
			'deadline' => '',
		])->assertRedirect('/projects/'.$project->id)->assertSessionHas('issueUpdate', 'After');

		$issue = Issue::findOrFail($ids['Before']);
		$this->assertSame('After', $issue->title);
		$this->assertNull($issue->deadline);
		$this->assertSame(IssueStatus::getIdByMachineName('inprogress'), (int) $issue->status_id);
	}

	public function testSearchMatchesTitles()
	{
		$project = $this->project();
		$this->chainIn($this->backlog($project), ['Login bug', 'Other thing']);

		$table = $this->table($this->get('/issues/search?query=Login')->assertOk());
		$this->assertStringContainsString('Login bug', $table);
		$this->assertStringNotContainsString('Other thing', $table);
	}

	public function testSearchNeedsThreeCharacters()
	{
		$this->from('/projects')->get('/issues/search?query=ab')
			->assertRedirect('/projects')->assertSessionHasErrors('query');
	}

	public function testIssueStatusesAsJson()
	{
		$this->get('/issuestatuses')->assertOk()->assertJsonCount(4)
			->assertJsonFragment(['machine_name' => 'archive', 'label' => 'Archive', 'sort_order' => 0])
			->assertJsonFragment(['machine_name' => 'todo', 'label' => 'To Do', 'sort_order' => 1]);
	}

	/**
	 * The results table only: the navbar also lists recent issues.
	 */
	private function table($response): string
	{
		$html = $response->getContent();
		$start = strpos($html, '<table');
		$this->assertNotFalse($start, 'results table expected');

		return substr($html, $start, strpos($html, '</table>', $start) - $start);
	}

}
