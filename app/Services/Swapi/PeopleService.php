<?php

namespace App\Services\Swapi;

use App\DataTransferObjects\Swapi\PersonDTO;
use App\Http\Responses\Swapi\PaginatedResponse;
use App\Http\Responses\Swapi\PersonResponse;
use Illuminate\Http\Client\RequestException;

class PeopleService
{
    protected SwapiClient $client;
    protected string $resource = 'people';

    public function __construct(SwapiClient $client)
    {
        $this->client = $client;
    }

    /**
     * Get a person by ID
     *
     * @param int|string $id
     * @param bool $extended
     * @return PersonResponse
     * @throws RequestException
     */
    public function getById(int|string $id, bool $extended = false): PersonResponse
    {
        $response = $this->client->getById($this->resource, $id, $extended);
        $response->throw();

        $data = $response->json();
        $person = PersonDTO::fromApiResponse($data['result'] ?? []);

        return PersonResponse::fromApiResponse($person->toArray());
    }

    /**
     * Search people by name with pagination
     *
     * @param string|null $name
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return PaginatedResponse
     * @throws RequestException
     */
    public function search(
        ?string $name = null,
        int $page = 1,
        int $limit = 10,
        bool $extended = false
    ): PaginatedResponse {
        $searchParams = [];
        if ($name !== null && $name !== '') {
            $searchParams['name'] = $name;
        }

        $response = $this->client->search($this->resource, $searchParams, $page, $limit, $extended);
        $response->throw();

        $data = $response->json();
        
        // SWAPI has two response structures:
        // - Search with query: returns all matches in 'result' array (no pagination)
        // - Browse without query: returns paginated items in 'results' array
        $resultsKey = isset($data['result']) ? 'result' : 'results';
        
        $people = array_map(
            fn($item) => PersonDTO::fromApiResponse($item)->toArray(),
            $data[$resultsKey] ?? []
        );

        return PaginatedResponse::fromApiResponse($data, $people);
    }

    /**
     * Get all people with pagination
     *
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return PaginatedResponse
     * @throws RequestException
     */
    public function getAll(int $page = 1, int $limit = 10, bool $extended = false): PaginatedResponse
    {
        return $this->search(null, $page, $limit, $extended);
    }
}
