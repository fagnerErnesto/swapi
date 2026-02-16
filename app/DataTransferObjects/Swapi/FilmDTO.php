<?php

namespace App\DataTransferObjects\Swapi;

class FilmDTO
{
    public function __construct(
        public readonly ?string $uid,
        public readonly ?string $title,
        public readonly ?int $episode_id,
        public readonly ?string $opening_crawl,
        public readonly ?string $director,
        public readonly ?string $producer,
        public readonly ?string $release_date,
        public readonly array $species,
        public readonly array $starships,
        public readonly array $vehicles,
        public readonly array $characters,
        public readonly array $planets,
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
            title: $properties['title'] ?? null,
            episode_id: $properties['episode_id'] ?? null,
            opening_crawl: $properties['opening_crawl'] ?? null,
            director: $properties['director'] ?? null,
            producer: $properties['producer'] ?? null,
            release_date: $properties['release_date'] ?? null,
            species: $properties['species'] ?? [],
            starships: $properties['starships'] ?? [],
            vehicles: $properties['vehicles'] ?? [],
            characters: $properties['characters'] ?? [],
            planets: $properties['planets'] ?? [],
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
            'title' => $this->title,
            'episode_id' => $this->episode_id,
            'opening_crawl' => $this->opening_crawl,
            'director' => $this->director,
            'producer' => $this->producer,
            'release_date' => $this->release_date,
            'species' => $this->species,
            'starships' => $this->starships,
            'vehicles' => $this->vehicles,
            'characters' => $this->characters,
            'planets' => $this->planets,
            'url' => $this->url,
            'created' => $this->created,
            'edited' => $this->edited,
        ];
    }
}
