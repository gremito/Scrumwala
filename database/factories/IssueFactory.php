<?php

namespace Database\Factories;

use App\Issue;
use App\IssueStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * Use forSprint() so project/sprint/user stay consistent.
 *
 * @extends Factory<Issue>
 */
class IssueFactory extends Factory {

	protected $model = Issue::class;

	public function definition(): array
	{
		return [
			'title' => fake()->sentence(3),
			'description' => '',
			'type_id' => DB::table('issue_types')->where('machine_name', 'task')->value('id'),
			'status_id' => IssueStatus::getIdByMachineName('todo'),
		];
	}

	public function forSprint($sprint): static
	{
		return $this->state(fn () => [
			'project_id' => $sprint->project_id,
			'sprint_id' => $sprint->id,
			'user_id' => $sprint->project->user_id,
		]);
	}

}
