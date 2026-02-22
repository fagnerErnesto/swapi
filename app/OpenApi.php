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
#[OA\Schema(
    schema: "SearchLogResource",
    type: "object",
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "search_type", type: "string", example: "people"),
        new OA\Property(property: "query_string", type: "string", example: "Luke"),
        new OA\Property(property: "is_truncated", type: "boolean", example: false),
        new OA\Property(property: "execution_time", type: "number", format: "float", example: 0.123),
        new OA\Property(property: "result_count", type: "integer", example: 5),
        new OA\Property(property: "status", type: "string", example: "success"),
        new OA\Property(property: "user", type: "object", nullable: true, properties: [
            new OA\Property(property: "id", type: "integer", example: 1),
            new OA\Property(property: "name", type: "string", example: "John Doe"),
            new OA\Property(property: "email", type: "string", format: "email", example: "john@example.com"),
        ]),
        new OA\Property(property: "error_type", type: "string", nullable: true, example: null),
        new OA\Property(property: "error_message", type: "string", nullable: true, example: null),
        new OA\Property(property: "session_id", type: "string", nullable: true, example: "abc123"),
        new OA\Property(property: "created_at", type: "string", format: "date-time"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time"),
    ]
)]
#[OA\Schema(
    schema: "SearchLogCollection",
    type: "object",
    properties: [
        new OA\Property(
            property: "data",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/SearchLogResource")
        ),
    ]
)]
#[OA\Schema(
    schema: "PopularQueryItem",
    type: "object",
    properties: [
        new OA\Property(property: "query_string", type: "string", example: "Luke"),
        new OA\Property(property: "search_count", type: "integer", example: 42),
        new OA\Property(property: "unique_users", type: "integer", example: 10),
        new OA\Property(property: "average_execution_time", type: "number", format: "float", example: 0.12),
        new OA\Property(property: "average_result_count", type: "number", format: "float", example: 3.5),
        new OA\Property(property: "first_searched_at", type: "string", format: "date-time", nullable: true),
        new OA\Property(property: "last_searched_at", type: "string", format: "date-time", nullable: true),
    ]
)]
#[OA\Schema(
    schema: "PopularQueriesResponse",
    type: "object",
    properties: [
        new OA\Property(
            property: "data",
            type: "array",
            items: new OA\Items(ref: "#/components/schemas/PopularQueryItem")
        ),
    ]
)]
#[OA\Schema(
    schema: "SearchMetricsResponse",
    type: "object",
    properties: [
        new OA\Property(property: "data", type: "object", properties: [
            new OA\Property(property: "total_searches", type: "integer", example: 1000),
            new OA\Property(property: "successful_searches", type: "integer", example: 950),
            new OA\Property(property: "failed_searches", type: "integer", example: 30),
            new OA\Property(property: "timeout_searches", type: "integer", example: 20),
            new OA\Property(property: "success_rate", type: "number", format: "float", example: 95.0),
            new OA\Property(property: "average_execution_time", type: "number", format: "float", example: 0.15),
            new OA\Property(property: "median_execution_time", type: "number", format: "float", example: 0.12),
            new OA\Property(property: "p95_execution_time", type: "number", format: "float", example: 0.45),
            new OA\Property(property: "p99_execution_time", type: "number", format: "float", example: 0.80),
            new OA\Property(property: "average_result_count", type: "number", format: "float", example: 4.2),
            new OA\Property(property: "zero_result_searches", type: "integer", example: 50),
            new OA\Property(property: "zero_result_rate", type: "number", format: "float", example: 5.0),
            new OA\Property(property: "unique_users", type: "integer", example: 200),
            new OA\Property(property: "anonymous_searches", type: "integer", example: 100),
            new OA\Property(property: "searches_by_type", type: "object"),
            new OA\Property(property: "searches_by_day", type: "object"),
            new OA\Property(property: "top_queries", type: "array", items: new OA\Items(ref: "#/components/schemas/PopularQueryItem")),
            new OA\Property(property: "slowest_queries", type: "array", items: new OA\Items(type: "object")),
            new OA\Property(property: "date_range", type: "object", properties: [
                new OA\Property(property: "from", type: "string", format: "date", nullable: true),
                new OA\Property(property: "to", type: "string", format: "date", nullable: true),
            ]),
        ]),
    ]
)]
class OpenApi
{
    // This class serves as a container for OpenAPI annotations
}
