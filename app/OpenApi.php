<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "LawnStarter App API",
    description: "RESTful API for LawnStarter App Management Application. All endpoints require authentication unless otherwise specified.",
    contact: new OA\Contact(
        email: "support@lawnapp.example.com",
        name: "LawnStarter App Support"
    ),
    license: new OA\License(
        name: "MIT",
        url: "https://opensource.org/licenses/MIT"
    )
)]
#[OA\Server(
    url: "/api/v1",
    description: "API v1 Server"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "JWT",
    description: "Enter your Bearer token obtained from POST /auth/login"
)]
#[OA\Tag(
    name: "Authentication",
    description: "User authentication endpoints"
)]
#[OA\Tag(
    name: "SWAPI - People",
    description: "Star Wars API - People endpoints"
)]
#[OA\Tag(
    name: "SWAPI - Films",
    description: "Star Wars API - Films endpoints"
)]

#[OA\Schema(
    schema: "User",
    type: "object",
    required: ["id", "name", "email"],
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "name", type: "string", example: "John Doe"),
        new OA\Property(property: "email", type: "string", format: "email", example: "john@example.com"),
        new OA\Property(property: "email_verified_at", type: "string", format: "date-time", nullable: true),
        new OA\Property(property: "created_at", type: "string", format: "date-time"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time")
    ]
)]
#[OA\Schema(
    schema: "PaginationMeta",
    type: "object",
    properties: [
        new OA\Property(property: "current_page", type: "integer", example: 1),
        new OA\Property(property: "from", type: "integer", nullable: true, example: 1),
        new OA\Property(property: "last_page", type: "integer", example: 3),
        new OA\Property(property: "per_page", type: "integer", example: 10),
        new OA\Property(property: "to", type: "integer", nullable: true, example: 10),
        new OA\Property(property: "total", type: "integer", example: 30)
    ]
)]
#[OA\Schema(
    schema: "UnauthorizedError",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "Unauthenticated."),
        new OA\Property(property: "error", type: "string", example: "Authentication required")
    ]
)]
#[OA\Schema(
    schema: "Person",
    type: "object",
    properties: [
        new OA\Property(property: "uid", type: "string", example: "1", nullable: true),
        new OA\Property(property: "name", type: "string", example: "Luke Skywalker", nullable: true),
        new OA\Property(property: "birth_year", type: "string", example: "19BBY", nullable: true),
        new OA\Property(property: "eye_color", type: "string", example: "blue", nullable: true),
        new OA\Property(property: "gender", type: "string", example: "male", nullable: true),
        new OA\Property(property: "hair_color", type: "string", example: "blond", nullable: true),
        new OA\Property(property: "height", type: "string", example: "172", nullable: true),
        new OA\Property(property: "mass", type: "string", example: "77", nullable: true),
        new OA\Property(property: "skin_color", type: "string", example: "fair", nullable: true),
        new OA\Property(property: "homeworld", type: "string", example: "https://swapi.tech/api/planets/1", nullable: true),
        new OA\Property(property: "films", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "species", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "starships", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "vehicles", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "url", type: "string", example: "https://swapi.tech/api/people/1", nullable: true),
        new OA\Property(property: "created", type: "string", nullable: true),
        new OA\Property(property: "edited", type: "string", nullable: true)
    ]
)]
#[OA\Schema(
    schema: "Film",
    type: "object",
    properties: [
        new OA\Property(property: "uid", type: "string", example: "1", nullable: true),
        new OA\Property(property: "title", type: "string", example: "A New Hope", nullable: true),
        new OA\Property(property: "episode_id", type: "integer", example: 4, nullable: true),
        new OA\Property(property: "opening_crawl", type: "string", example: "It is a period of civil war...", nullable: true),
        new OA\Property(property: "director", type: "string", example: "George Lucas", nullable: true),
        new OA\Property(property: "producer", type: "string", example: "Gary Kurtz, Rick McCallum", nullable: true),
        new OA\Property(property: "release_date", type: "string", example: "1977-05-25", nullable: true),
        new OA\Property(property: "species", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "starships", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "vehicles", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "characters", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "planets", type: "array", items: new OA\Items(type: "string")),
        new OA\Property(property: "url", type: "string", example: "https://swapi.tech/api/films/1", nullable: true),
        new OA\Property(property: "created", type: "string", nullable: true),
        new OA\Property(property: "edited", type: "string", nullable: true)
    ]
)]
#[OA\Schema(
    schema: "PaginatedPeopleResponse",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "ok"),
        new OA\Property(property: "total_records", type: "integer", example: 82),
        new OA\Property(property: "total_pages", type: "integer", example: 9),
        new OA\Property(property: "previous", type: "string", nullable: true, example: "https://swapi.tech/api/people?page=0&limit=10"),
        new OA\Property(property: "next", type: "string", nullable: true, example: "https://swapi.tech/api/people?page=2&limit=10"),
        new OA\Property(
            property: "results",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/Person")
        )
    ]
)]
#[OA\Schema(
    schema: "PaginatedFilmsResponse",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "ok"),
        new OA\Property(property: "total_records", type: "integer", example: 6),
        new OA\Property(property: "total_pages", type: "integer", example: 1),
        new OA\Property(property: "previous", type: "string", nullable: true),
        new OA\Property(property: "next", type: "string", nullable: true),
        new OA\Property(
            property: "results",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/Film")
        )
    ]
)]
#[OA\Schema(
    schema: "SinglePersonResponse",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "ok"),
        new OA\Property(
            property: "result",
            ref: "#/components/schemas/Person"
        )
    ]
)]
#[OA\Schema(
    schema: "SingleFilmResponse",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "ok"),
        new OA\Property(
            property: "result",
            ref: "#/components/schemas/Film"
        )
    ]
)]
#[OA\Schema(
    schema: "ErrorResponse",
    type: "object",
    properties: [
        new OA\Property(property: "error", type: "string", example: "Failed to fetch data from SWAPI"),
        new OA\Property(property: "message", type: "string", example: "Service temporarily unavailable")
    ]
)]
class OpenApi
{
    // This class serves as a container for OpenAPI annotations
}
