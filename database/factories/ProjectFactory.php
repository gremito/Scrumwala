<?php

namespace Database\Factories;

use App\Project;
use App\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory {

	protected $model = Project::class;

	public function definition(): array
	{
		return [
			'user_id' => User::factory(),
			'name' => fake()->unique()->words(3, true),
			'slug' => fake()->unique()->slug(2),
			'issue_prefix' => strtoupper(fake()->unique()->lexify('???????')),
		];
	}

	/**
	 * Every project has a Backlog sprint (created by ProjectsController@store in the app).
	 */
	public function configure(): static
	{
		return $this->afterCreating(function (Project $project) {
			$project->createBacklogSprint($project->id);
		});
	}

}
