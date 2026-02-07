<?php

namespace Database\Factories;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFeeFactory extends Factory
{
    protected $model = \App\Models\StudentFee::class;

    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'total_fee'     => fake()->randomFloat(2, 10000, 100000),
            'status'        => 'active',
        ];
    }
}
