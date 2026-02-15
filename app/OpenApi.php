<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Lawn App API",
    description: "RESTful API for Lawn App Management Application. All endpoints require authentication unless otherwise specified.",
    contact: new OA\Contact(
        email: "support@lawnapp.example.com",
        name: "Lawn App Support"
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
    name: "Lawn App Management",
    description: "Lawn App management endpoints"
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
class OpenApi
{
    // This class serves as a container for OpenAPI annotations
}
