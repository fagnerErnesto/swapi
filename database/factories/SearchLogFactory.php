<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SearchLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * T007 / T020: SearchLogFactory
 *
 * Provides default, failed, and anonymous factory states for testing.
 *
 * @extends Factory<SearchLog>
 */
class SearchLogFactory extends Factory
{
    protected $model = SearchLog::class;

    /**
     * Default state: successful search with authenticated user.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'search_type' => $this->faker->randomElement(['property', 'service', 'user']),
            'query_string' => $this->faker->words(5, true),
            'is_truncated' => false,
            'execution_time' => $this->faker->randomFloat(2, 10.00, 5000.00),
            'result_count' => $this->faker->numberBetween(0, 100),
            'status' => 'success',
            'user_id' => User::factory(),
            'error_type' => null,
            'error_message' => null,
            'session_id' => $this->faker->uuid(),
        ];
    }

    /**
     * State for failed searches: populates error fields, nulls result_count.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failure',
            'result_count' => null,
            'error_type' => $this->faker->randomElement([
                'RuntimeException',
                'DatabaseException',
                'QueryException',
            ]),
            'error_message' => $this->faker->sentence(),
        ]);
    }

    /**
     * State for timed-out searches.
     */
    public function timedOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'timeout',
            'result_count' => null,
            'error_type' => 'QueryException',
            'error_message' => 'Lock wait timeout exceeded',
        ]);
    }

    /**
     * State for anonymous (unauthenticated) searches.
     */
    public function anonymous(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * State for searches with a truncated query string.
     */
    public function truncated(): static
    {
        return $this->state(fn (array $attributes) => [
            'query_string' => str_repeat('a', 5000),
            'is_truncated' => true,
        ]);
    }

    /**
     * State for slow searches (execution_time > 2000ms).
     */
    public function slow(): static
    {
        return $this->state(fn (array $attributes) => [
            'execution_time' => $this->faker->randomFloat(2, 2000.00, 9999.99),
        ]);
    }
}
