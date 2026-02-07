<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return [
            'setting_key' => 'late_fee_plan',
            'value'       => 'A',
        ];
    }

    public function planA(): static
    {
        return $this->state(fn (array $attrs) => ['value' => 'A']);
    }

    public function planB(): static
    {
        return $this->state(fn (array $attrs) => ['value' => 'B']);
    }
}
