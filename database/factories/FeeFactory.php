<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id'     => Course::factory(),
            'total_fee'     => fake()->randomFloat(2, 10000, 100000),
        ];
    }
}
