<?php

namespace App\DataTransferObjects\Swapi;

class PersonDTO
{
    public function __construct(
        public readonly ?string $uid,
        public readonly ?string $name,
        public readonly ?string $birth_year,
        public readonly ?string $eye_color,
        public readonly ?string $gender,
        public readonly ?string $hair_color,
        public readonly ?string $height,
        public readonly ?string $mass,
        public readonly ?string $skin_color,
        public readonly ?string $homeworld,
        public readonly array $films,
        public readonly array $species,
        public readonly array $starships,
        public readonly array $vehicles,
        public readonly ?string $url,
        public readonly ?string $created,
        public readonly ?string $edited,
    ) {
    }

    /**
     * Create DTO from SWAPI API response
     *
     * @param array $item
     * @return static
     */
    public static function fromApiResponse(array $item): static
    {
        $properties = $item['properties'] ?? [];
        $uid = $item['uid'] ?? null;
        $url = $item['url'] ?? null;

        return new static(
            uid: $uid,
            name: $properties['name'] ?? null,
            birth_year: $properties['birth_year'] ?? null,
            eye_color: $properties['eye_color'] ?? null,
            gender: $properties['gender'] ?? null,
            hair_color: $properties['hair_color'] ?? null,
            height: $properties['height'] ?? null,
            mass: $properties['mass'] ?? null,
            skin_color: $properties['skin_color'] ?? null,
            homeworld: $properties['homeworld'] ?? null,
            films: $properties['films'] ?? [],
            species: $properties['species'] ?? [],
            starships: $properties['starships'] ?? [],
            vehicles: $properties['vehicles'] ?? [],
            url: $properties['url'] ?? $url,
            created: $properties['created'] ?? null,
            edited: $properties['edited'] ?? null,
        );
    }

    /**
     * Convert DTO to array
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'uid' => $this->uid,
            'name' => $this->name,
            'birth_year' => $this->birth_year,
            'eye_color' => $this->eye_color,
            'gender' => $this->gender,
            'hair_color' => $this->hair_color,
            'height' => $this->height,
            'mass' => $this->mass,
            'skin_color' => $this->skin_color,
            'homeworld' => $this->homeworld,
            'films' => $this->films,
            'species' => $this->species,
            'starships' => $this->starships,
            'vehicles' => $this->vehicles,
            'url' => $this->url,
            'created' => $this->created,
            'edited' => $this->edited,
        ];
    }
}
