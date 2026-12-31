<?php

namespace Database\Factories;

use App\Enums\CollectionDisplayMode;
use App\Models\StorefrontCollectionSetting;
use Illuminate\Database\Eloquent\Factories\Factory;
use Lunar\Models\Collection;

class StorefrontCollectionSettingFactory extends Factory
{
    protected $model = StorefrontCollectionSetting::class;

    public function definition(): array
    {
        return [
            'collection_id' => Collection::factory(),
            'display_mode' => $this->faker->randomElement(CollectionDisplayMode::cases()),
            'show_quick_filters' => $this->faker->boolean(80),
            'filterable_attribute_ids' => null,
        ];
    }

    public function forCollection(Collection $collection): static
    {
        return $this->state(fn (array $attributes) => [
            'collection_id' => $collection->id,
        ]);
    }

    public function plp(): static
    {
        return $this->state(fn (array $attributes) => [
            'display_mode' => CollectionDisplayMode::Plp,
        ]);
    }

    public function hub(): static
    {
        return $this->state(fn (array $attributes) => [
            'display_mode' => CollectionDisplayMode::Hub,
        ]);
    }
}
