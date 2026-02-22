<?php

namespace App\Http\Resources\Swapi;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaginatedResource extends JsonResource
{
    public function __construct(
        protected array $data,
        protected int $totalRecords,
        protected int $totalPages,
        protected ?string $previous,
        protected ?string $next,
        protected int $currentPage,
        protected int $perPage
    ) {
        parent::__construct($data);
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => $this->data,
            'meta' => [
                'total' => $this->totalRecords,
                'per_page' => $this->perPage,
                'current_page' => $this->currentPage,
                'last_page' => $this->totalPages,
            ],
            'links' => [
                'first' => null,
                'last' => null,
                'prev' => $this->previous,
                'next' => $this->next,
            ],
        ];
    }

    /**
     * Create from SWAPI API response
     *
     * @param array $apiResponse
     * @param array $transformedData
     * @return static
     */
    public static function fromApiResponse(array $apiResponse, array $transformedData): static
    {
        // Extract page number from pagination URLs
        $currentPage = 1;
        if (isset($apiResponse['previous'])) {
            parse_str(parse_url($apiResponse['previous'], PHP_URL_QUERY), $query);
            $currentPage = (int) ($query['page'] ?? 0) + 1;
        } elseif (isset($apiResponse['next'])) {
            parse_str(parse_url($apiResponse['next'], PHP_URL_QUERY), $query);
            $currentPage = (int) ($query['page'] ?? 2) - 1;
        }

        // Calculate per page from limit in URL or default
        $perPage = 10;
        if (isset($apiResponse['next'])) {
            parse_str(parse_url($apiResponse['next'], PHP_URL_QUERY), $query);
            $perPage = (int) ($query['limit'] ?? 10);
        } elseif (isset($apiResponse['previous'])) {
            parse_str(parse_url($apiResponse['previous'], PHP_URL_QUERY), $query);
            $perPage = (int) ($query['limit'] ?? 10);
        }

        return new static(
            data: $transformedData,
            totalRecords: $apiResponse['total_records'] ?? 0,
            totalPages: $apiResponse['total_pages'] ?? 0,
            previous: $apiResponse['previous'] ?? null,
            next: $apiResponse['next'] ?? null,
            currentPage: $currentPage,
            perPage: $perPage
        );
    }
}
