<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "Task App API",
    description: "RESTful API for Task Management Application. All endpoints require authentication unless otherwise specified.",
    contact: new OA\Contact(
        email: "support@taskapp.example.com",
        name: "Task App Support"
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
    name: "Tasks",
    description: "Task management endpoints"
)]
#[OA\Schema(
    schema: "Task",
    type: "object",
    required: ["id", "title", "status", "priority", "user_id"],
    properties: [
        new OA\Property(property: "id", type: "integer", example: 1),
        new OA\Property(property: "user_id", type: "integer", example: 1),
        new OA\Property(property: "title", type: "string", example: "Complete project documentation"),
        new OA\Property(property: "description", type: "string", nullable: true, example: "Write comprehensive API docs"),
        new OA\Property(property: "status", type: "string", enum: ["pending", "in_progress", "completed"], example: "pending"),
        new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "medium"),
        new OA\Property(property: "due_date", type: "string", format: "date-time", nullable: true, example: "2026-02-15T00:00:00.000000Z"),
        new OA\Property(property: "created_at", type: "string", format: "date-time", example: "2026-02-01T12:00:00.000000Z"),
        new OA\Property(property: "updated_at", type: "string", format: "date-time", example: "2026-02-01T12:00:00.000000Z")
    ]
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
    schema: "PaginationLinks",
    type: "object",
    properties: [
        new OA\Property(property: "first", type: "string", nullable: true, example: "http://localhost:8000/api/v1/tasks?page=1"),
        new OA\Property(property: "last", type: "string", nullable: true, example: "http://localhost:8000/api/v1/tasks?page=3"),
        new OA\Property(property: "prev", type: "string", nullable: true),
        new OA\Property(property: "next", type: "string", nullable: true, example: "http://localhost:8000/api/v1/tasks?page=2")
    ]
)]
#[OA\Schema(
    schema: "ValidationError",
    type: "object",
    properties: [
        new OA\Property(property: "message", type: "string", example: "The given data was invalid."),
        new OA\Property(property: "errors", type: "object", example: ["title" => ["The title field is required."]])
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
    schema: "TaskStatistics",
    type: "object",
    required: ["totalTasks", "byStatus", "byPriority", "overdue", "dueSoon"],
    properties: [
        new OA\Property(property: "userId", type: "integer", description: "Present only when filtered by user_id parameter", example: 123),
        new OA\Property(property: "totalTasks", type: "integer", description: "Total number of tasks", example: 15),
        new OA\Property(
            property: "byStatus",
            type: "object",
            required: ["pending", "in_progress", "completed"],
            properties: [
                new OA\Property(property: "pending", type: "integer", example: 5),
                new OA\Property(property: "in_progress", type: "integer", example: 3),
                new OA\Property(property: "completed", type: "integer", example: 7)
            ]
        ),
        new OA\Property(
            property: "byPriority",
            type: "object",
            required: ["low", "medium", "high"],
            properties: [
                new OA\Property(property: "low", type: "integer", example: 4),
                new OA\Property(property: "medium", type: "integer", example: 8),
                new OA\Property(property: "high", type: "integer", example: 3)
            ]
        ),
        new OA\Property(property: "overdue", type: "integer", description: "Number of tasks past due date (not completed)", example: 2),
        new OA\Property(property: "dueSoon", type: "integer", description: "Number of tasks due within next 7 days (not completed)", example: 4)
    ]
)]
class OpenApi
{
    // This class serves as a container for OpenAPI annotations
}
