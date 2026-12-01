<?php

namespace App\Containers\AppSection\Release\Data\Factories;

use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Factories\Factory as ParentFactory;

/**
 * @template TModel of Release
 *
 * @extends ParentFactory<TModel>
 */
final class ReleaseFactory extends ParentFactory
{
    /** @var class-string<TModel> */
    protected $model = Release::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numerify('#.#.##'),
            'body' => '<p>' . fake()->sentence() . '</p>',
            'published_at' => null,
        ];
    }

    /**
     * @param \DateTimeInterface|null $publishedAt
     * @return static
     */
    public function published(\DateTimeInterface|null $publishedAt = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => $publishedAt ?? now(),
        ]);
    }

    /**
     * @return static
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'published_at' => null,
        ]);
    }
}
