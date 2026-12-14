<?php

namespace Database\Factories;

use App\Models\HeroSlide;
use Illuminate\Database\Eloquent\Factories\Factory;
use Lunar\Models\Product;

class HeroSlideFactory extends Factory
{
    protected $model = HeroSlide::class;

    public function definition(): array
    {
        return [
            'product_id' => null,
            'badge_tr' => $this->faker->optional()->words(2, true),
            'badge_en' => $this->faker->optional()->words(2, true),
            'title_tr' => $this->faker->optional()->sentence(3),
            'title_en' => $this->faker->optional()->sentence(3),
            'subtitle_tr' => $this->faker->optional()->sentence(6),
            'subtitle_en' => $this->faker->optional()->sentence(6),
            'cta_label_tr' => null,
            'cta_label_en' => null,
            'cta_url' => null,
            'image_path' => null,
            'sort_order' => $this->faker->numberBetween(0, 100),
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function withProduct(?Product $product = null): static
    {
        return $this->state(fn (array $attributes) => [
            'product_id' => $product?->id ?? Product::factory(),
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

    public function scheduled(?\DateTimeInterface $startsAt = null, ?\DateTimeInterface $endsAt = null): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'starts_at' => $startsAt ?? now()->addDay(),
            'ends_at' => $endsAt ?? now()->addDays(2),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
        ]);
    }
}
