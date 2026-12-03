<?php

namespace Tests\Feature;

use App\Issue;
use App\Project;
use App\Sprint;
use App\User;
use Illuminate\Support\Facades\DB;

/**
 * Helpers for board tests: a signed-in owner, projects with their Backlog sprint, and the issue linked list.
 */
trait BuildsBoards {

	protected User $owner;

	protected function signIn(): User
	{
		$this->owner = User::factory()->create();
		$this->actingAs($this->owner);

		return $this->owner;
	}

	protected function project(array $attributes = []): Project
	{
		return Project::factory()->create(array_merge(['user_id' => $this->owner->id], $attributes));
	}

	protected function backlog(Project $project): Sprint
	{
		return $project->getBacklogSprint();
	}

	/**
	 * Create issues through the real endpoint, one second apart: the app picks the "latest" issue by created_at,
	 * which has one-second resolution (pre-existing limitation, see spec Edge Cases / ADR 0002).
	 */
	protected function addIssues(Project $project, array $titles): array
	{
		$ids = [];
		foreach ($titles as $title) {
			$this->travel(1)->seconds();
			$this->post('/issues', [
				'title' => $title,
				'description' => '',
				'project_id' => $project->id,
				'type_id' => $this->typeId('task'),
				'deadline' => '',
			])->assertRedirect('/projects/'.$project->id);
			$ids[$title] = Issue::where('title', $title)->value('id');
		}

		return $ids;
	}

	/**
	 * Build A→B→… directly in a sprint (no HTTP), for sprint-move tests.
	 */
	protected function chainIn(Sprint $sprint, array $titles): array
	{
		$ids = [];
		$prev = null;
		foreach ($titles as $title) {
			$issue = Issue::factory()->forSprint($sprint)->create(['title' => $title, 'sort_prev' => $prev]);
			if ($prev) {
				Issue::whereKey($prev)->update(['sort_next' => $issue->id]);
			}
			$ids[$title] = $prev = $issue->id;
		}

		return $ids;
	}

	protected function typeId(string $machineName): int
	{
		return (int) DB::table('issue_types')->where('machine_name', $machineName)->value('id');
	}

	/**
	 * Walk the linked list of a sprint from its head and return the titles, asserting both directions agree.
	 */
	protected function assertOrder(Sprint $sprint, array $expectedTitles): void
	{
		$issues = Issue::where('sprint_id', $sprint->id)->whereNotIn('status_id', [
			\App\IssueStatus::getIdByMachineName('archive'),
		])->get()->keyBy('id');

		$heads = $issues->filter(fn ($i) => $i->sort_prev === null);
		$this->assertCount(min(1, count($expectedTitles)), $heads, 'exactly one head expected in sprint '.$sprint->name);

		$titles = [];
		$current = $heads->first();
		$previousId = null;
		while ($current) {
			$this->assertSame($previousId, $current->sort_prev, "sort_prev of {$current->title}");
			$titles[] = $current->title;
			$previousId = $current->id;
			$current = $current->sort_next ? $issues->get($current->sort_next) : null;
			$this->assertLessThanOrEqual(count($issues), count($titles), 'cycle in linked list');
		}

		$this->assertSame($expectedTitles, $titles);
	}

}
