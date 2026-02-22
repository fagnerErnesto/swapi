<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Services\Swapi\FilmsService;
use App\Services\Swapi\PeopleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SwapiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Test people endpoint returns paginated results
     */
    public function test_people_endpoint_returns_paginated_results(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        // Mock the HTTP client
        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 82,
                'total_pages' => 9,
                'previous' => null,
                'next' => 'https://swapi.tech/api/people?page=2&limit=10',
                'results' => [
                    [
                        'uid' => '1',
                        'name' => 'Luke Skywalker',
                        'url' => 'https://www.swapi.tech/api/people/1',
                        'properties' => [
                            'name' => 'Luke Skywalker',
                            'height' => '172',
                            'mass' => '77',
                            'hair_color' => 'blond',
                            'skin_color' => 'fair',
                            'eye_color' => 'blue',
                            'birth_year' => '19BBY',
                            'gender' => 'male',
                            'homeworld' => 'https://www.swapi.tech/api/planets/1',
                            'films' => [],
                            'species' => [],
                            'vehicles' => [],
                            'starships' => [],
                            'url' => 'https://www.swapi.tech/api/people/1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/people');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'uid',
                        'name',
                        'height',
                        'mass',
                        'hair_color',
                        'skin_color',
                        'eye_color',
                        'birth_year',
                        'gender',
                    ],
                ],
                'meta' => [
                    'total',
                    'per_page',
                    'current_page',
                    'last_page',
                ],
                'links' => [
                    'first',
                    'last',
                    'prev',
                    'next',
                ],
            ]);
    }

    /**
     * Test people search by name parameter
     */
    public function test_people_search_by_name(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people*' => Http::response([
                'message' => 'ok',
                'total_records' => 1,
                'total_pages' => 1,
                'previous' => null,
                'next' => null,
                'results' => [
                    [
                        'uid' => '1',
                        'name' => 'Luke Skywalker',
                        'url' => 'https://www.swapi.tech/api/people/1',
                        'properties' => [
                            'name' => 'Luke Skywalker',
                            'url' => 'https://www.swapi.tech/api/people/1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/people?name=Luke');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Luke Skywalker');
    }

    /**
     * Test films endpoint returns paginated results
     */
    public function test_films_endpoint_returns_paginated_results(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([
                'message' => 'ok',
                'total_records' => 6,
                'total_pages' => 1,
                'previous' => null,
                'next' => null,
                'results' => [
                    [
                        'uid' => '1',
                        'title' => 'A New Hope',
                        'url' => 'https://www.swapi.tech/api/films/1',
                        'properties' => [
                            'title' => 'A New Hope',
                            'episode_id' => 4,
                            'opening_crawl' => 'It is a period of civil war...',
                            'director' => 'George Lucas',
                            'producer' => 'Gary Kurtz, Rick McCallum',
                            'release_date' => '1977-05-25',
                            'characters' => [],
                            'planets' => [],
                            'starships' => [],
                            'vehicles' => [],
                            'species' => [],
                            'url' => 'https://www.swapi.tech/api/films/1',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/films');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'uid',
                        'title',
                        'episode_id',
                        'director',
                        'producer',
                        'release_date',
                    ],
                ],
                'meta',
                'links',
            ]);
    }

    /**
     * Test films search by title parameter
     */
    public function test_films_search_by_title(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/films*' => Http::response([
                'message' => 'ok',
                'total_records' => 1,
                'total_pages' => 1,
                'previous' => null,
                'next' => null,
                'results' => [
                    [
                        'uid' => '5',
                        'title' => 'The Empire Strikes Back',
                        'url' => 'https://www.swapi.tech/api/films/5',
                        'properties' => [
                            'title' => 'The Empire Strikes Back',
                            'episode_id' => 5,
                            'url' => 'https://www.swapi.tech/api/films/5',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/films?title=Empire');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.title', 'The Empire Strikes Back');
    }

    /**
     * Test get single person by ID
     */
    public function test_get_person_by_id(): void
    {        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');
        Http::fake([
            'https://www.swapi.tech/api/people/1' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => [
                        'name' => 'Luke Skywalker',
                        'height' => '172',
                        'mass' => '77',
                        'hair_color' => 'blond',
                        'skin_color' => 'fair',
                        'eye_color' => 'blue',
                        'birth_year' => '19BBY',
                        'gender' => 'male',
                        'url' => 'https://www.swapi.tech/api/people/1',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/people/1');

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Luke Skywalker')
            ->assertJsonPath('data.uid', '1');
    }

    /**
     * Test get single film by ID
     */
    public function test_get_film_by_id(): void
    {        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');
        Http::fake([
            'https://www.swapi.tech/api/films/1' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => [
                        'title' => 'A New Hope',
                        'episode_id' => 4,
                        'opening_crawl' => 'It is a period of civil war...',
                        'director' => 'George Lucas',
                        'producer' => 'Gary Kurtz, Rick McCallum',
                        'release_date' => '1977-05-25',
                        'url' => 'https://www.swapi.tech/api/films/1',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/films/1');

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'A New Hope')
            ->assertJsonPath('data.episode_id', 4);
    }

    /**
     * Test extended parameter is passed correctly
     */
    public function test_extended_parameter_is_passed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        Http::fake([
            'https://www.swapi.tech/api/people/*' => Http::response([
                'message' => 'ok',
                'result' => [
                    'uid' => '1',
                    'properties' => [
                        'name' => 'Luke Skywalker',
                        'url' => 'https://www.swapi.tech/api/people/1',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/swapi/people/1?extended=true');

        $response->assertStatus(200);

        // Verify the extended parameter was sent
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'people/1') &&
                   str_contains($request->url(), 'extended=true');
        });
    }

    /**
     * Test unauthenticated users cannot access SWAPI endpoints
     */
    public function test_unauthenticated_users_cannot_access_swapi_endpoints(): void
    {
        // Test people endpoint
        $response = $this->getJson('/api/v1/swapi/people');
        $response->assertStatus(401);

        // Test people by ID
        $response = $this->getJson('/api/v1/swapi/people/1');
        $response->assertStatus(401);

        // Test films endpoint
        $response = $this->getJson('/api/v1/swapi/films');
        $response->assertStatus(401);

        // Test films by ID
        $response = $this->getJson('/api/v1/swapi/films/1');
        $response->assertStatus(401);
    }
}
