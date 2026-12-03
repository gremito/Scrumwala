<?php

namespace Database\Factories;

use App\Project;
use App\Sprint;
use App\SprintStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sprint>
 */
class SprintFactory extends Factory {

	protected $model = Sprint::class;

	public function definition(): array
	{
		$name = 'Sprint '.fake()->unique()->numberBetween(1, 100000);

		return [
			'name' => $name,
			'machine_name' => strtolower(preg_replace('/\s+/', '', $name)),
			'status_id' => SprintStatus::getIdByMachineName('inactive'),
			'project_id' => Project::factory(),
			'sort_order' => fake()->unique()->numberBetween(1, 100000),
		];
	}

}
