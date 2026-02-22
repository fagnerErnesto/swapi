<?php

namespace App\Services\Swapi;

use App\DTO\Swapi\FilmDTO;
use App\Http\Resources\Swapi\FilmResource;
use App\Http\Resources\Swapi\PaginatedResource;
use Illuminate\Http\Client\RequestException;

class FilmsService
{
    protected SwapiClient $client;
    protected string $resource = 'films';

    public function __construct(SwapiClient $client)
    {
        $this->client = $client;
    }

    /**
     * Get a film by ID
     *
     * @param int|string $id
     * @param bool $extended
     * @return FilmResource
     * @throws RequestException
     */
    public function getById(int|string $id, bool $extended = false): FilmResource
    {
        $response = $this->client->getById($this->resource, $id, $extended);
        $response->throw();

        $data = $response->json();
        $film = FilmDTO::fromApiResponse($data['result'] ?? []);

        return new FilmResource($film->toArray());
    }

    /**
     * Search films by title with pagination
     *
     * @param string|null $title
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return PaginatedResource
     * @throws RequestException
     */
    public function search(
        ?string $title = null,
        int $page = 1,
        int $limit = 10,
        bool $extended = false
    ): PaginatedResource {
        $searchParams = [];
        if ($title !== null && $title !== '') {
            $searchParams['title'] = $title;
        }

        $response = $this->client->search($this->resource, $searchParams, $page, $limit, $extended);
        $response->throw();

        $data = $response->json();
        
        // SWAPI has two response structures:
        // - Search with query: returns all matches in 'result' array (no pagination)
        // - Browse without query: returns paginated items in 'results' array
        $resultsKey = isset($data['result']) ? 'result' : 'results';
        
        $films = array_map(
            fn($item) => FilmDTO::fromApiResponse($item)->toArray(),
            $data[$resultsKey] ?? []
        );

        return PaginatedResource::fromApiResponse($data, $films);
    }

    /**
     * Get all films with pagination
     *
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return PaginatedResource
     * @throws RequestException
     */
    public function getAll(int $page = 1, int $limit = 10, bool $extended = false): PaginatedResource
    {
        return $this->search(null, $page, $limit, $extended);
    }
}
