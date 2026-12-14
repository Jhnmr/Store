<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->word());

        return [
            'name' => ['es' => $name, 'en' => $name],
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'active' => true,
            'sort' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
