<?php

namespace App\Http\Responses\Swapi;

class FilmResponse extends SwapiResponse
{
    public function __construct(
        protected array $film
    ) {
    }

    public function toArray(): array
    {
        return [
            'data' => $this->film,
        ];
    }

    /**
     * Create from SWAPI API response
     *
     * @param array $apiResponse
     * @return static
     */
    public static function fromApiResponse(array $apiResponse): static
    {
        return new static($apiResponse);
    }
}
