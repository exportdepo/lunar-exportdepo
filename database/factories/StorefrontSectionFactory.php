<?php

namespace Database\Factories;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Lunar\Models\Collection;

class StorefrontSectionFactory extends Factory
{
    protected $model = StorefrontSection::class;

    public function definition(): array
    {
        return [
            'collection_id' => null,
            'type' => $this->faker->randomElement(StorefrontSectionType::cases()),
            'title_tr' => $this->faker->optional()->sentence(3),
            'title_en' => $this->faker->optional()->sentence(3),
            'subtitle_tr' => $this->faker->optional()->sentence(6),
            'subtitle_en' => $this->faker->optional()->sentence(6),
            'cta_label_tr' => null,
            'cta_label_en' => null,
            'cta_url' => null,
            'config' => [],
            'sort_order' => $this->faker->numberBetween(0, 100),
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function forCollection(Collection $collection): static
    {
        return $this->state(fn (array $attributes) => [
            'collection_id' => $collection->id,
        ]);
    }

    public function forHomepage(): static
    {
        return $this->state(fn (array $attributes) => [
            'collection_id' => null,
        ]);
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
