<?php

namespace App\Services\Swapi;

use App\DTO\SearchLogData;
use App\DTO\Swapi\PersonDTO;
use App\Http\Resources\Swapi\PaginatedResource;
use App\Http\Resources\Swapi\PersonResource;
use App\Jobs\LogSearchQueryJob;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Auth;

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
     * @return PersonResource
     * @throws RequestException
     */
    public function getById(int|string $id, bool $extended = false): PersonResource
    {
        // Details endpoints are NOT logged - only search operations are tracked
        $response = $this->client->getById($this->resource, $id, $extended);
        $response->throw();

        $data = $response->json();
        $person = PersonDTO::fromApiResponse($data['result'] ?? []);

        return new PersonResource($person->toArray());
    }

    /**
     * Search people by name with pagination
     *
     * @param string|null $name
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return PaginatedResource
     * @throws RequestException
     */
    public function search(
        ?string $name = null,
        int $page = 1,
        int $limit = 10,
        bool $extended = false
    ): PaginatedResource {
        $startTime = microtime(true);
        
        $searchParams = [];
        if ($name !== null && $name !== '') {
            $searchParams['name'] = $name;
        }

        // Log only the user-typed search term, not pagination or technical params
        $queryString = ($name !== null && $name !== '') ? $name : '';

        try {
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

            $executionTime = (microtime(true) - $startTime) * 1000;
            $this->logSearch($queryString, $executionTime, count($people), 'success');

            return PaginatedResource::fromApiResponse($data, $people);
        } catch (\Throwable $e) {
            $executionTime = (microtime(true) - $startTime) * 1000;
            $this->logSearch($queryString, $executionTime, 0, 'failure', $e);
            throw $e;
        }
    }

    /**
     * Get all people with pagination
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

    /**
     * Dispatch search log job to track search operations
     *
     * @param string $queryString
     * @param float $executionTime
     * @param int $resultCount
     * @param string $status
     * @param \Throwable|null $exception
     * @return void
     */
    private function logSearch(
        string $queryString,
        float $executionTime,
        int $resultCount,
        string $status,
        ?\Throwable $exception = null
    ): void {
        try {
            $searchLogData = SearchLogData::fromSearch(
                searchType: 'swapi_people',
                queryString: $queryString,
                executionTime: $executionTime,
                resultCount: $resultCount,
                status: $status,
                userId: Auth::id(),
                errorType: $exception ? class_basename($exception) : null,
                errorMessage: $exception ? $exception->getMessage() : null,
                sessionId: session()->getId(),
            );

            LogSearchQueryJob::dispatch($searchLogData);
        } catch (\Throwable $e) {
            // Silently fail - logging should never break the main operation
        }
    }
}
