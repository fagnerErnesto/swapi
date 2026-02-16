<?php

namespace App\Http\Responses\Swapi;

class PersonResponse extends SwapiResponse
{
    public function __construct(
        protected array $person
    ) {
    }

    public function toArray(): array
    {
        return [
            'data' => $this->person,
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
