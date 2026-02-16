<?php

namespace App\Services\Swapi;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SwapiClient
{
    protected string $baseUrl;
    protected PendingRequest $client;

    public function __construct()
    {
        $this->baseUrl = config('services.swapi.base_url', 'https://www.swapi.tech/api/');
        $this->client = Http::baseUrl($this->baseUrl)
            ->timeout(30)
            ->retry(3, 100);
    }

    /**
     * Make a GET request to the SWAPI
     *
     * @param string $endpoint
     * @param array $params
     * @return Response
     */
    public function get(string $endpoint, array $params = []): Response
    {
        return $this->client->get($endpoint, $params);
    }

    /**
     * Get a single resource by ID
     *
     * @param string $resource
     * @param int|string $id
     * @param bool $extended
     * @return Response
     */
    public function getById(string $resource, int|string $id, bool $extended = false): Response
    {
        $params = $extended ? ['extended' => 'true'] : [];
        return $this->get("{$resource}/{$id}", $params);
    }

    /**
     * Search for resources with pagination
     *
     * @param string $resource
     * @param array $searchParams
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return Response
     */
    public function search(
        string $resource,
        array $searchParams = [],
        int $page = 1,
        int $limit = 10,
        bool $extended = false
    ): Response {
        $params = array_merge($searchParams, [
            'page' => $page,
            'limit' => $limit,
        ]);

        if ($extended) {
            $params['extended'] = 'true';
        }

        return $this->get($resource, $params);
    }

    /**
     * Get all resources with pagination
     *
     * @param string $resource
     * @param int $page
     * @param int $limit
     * @param bool $extended
     * @return Response
     */
    public function getAll(
        string $resource,
        int $page = 1,
        int $limit = 10,
        bool $extended = false
    ): Response {
        return $this->search($resource, [], $page, $limit, $extended);
    }
}
