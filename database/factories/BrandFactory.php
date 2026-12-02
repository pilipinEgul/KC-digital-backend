<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use App\Modules\Brand\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Brand>
 */
final class BrandFactory extends Factory
{
    protected $model = Brand::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->company();

        return [
            'owner_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'website' => $this->faker->url(),
            'industry' => $this->faker->randomElement(['Retail', 'Tech', 'Food', 'Travel', 'Beauty']),
            'status' => $this->faker->randomElement(['pending', 'active', 'suspended']),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => 'active']);
    }
}
