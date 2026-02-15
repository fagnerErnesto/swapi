<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Requests\StoreTasksRequest;
use App\Http\Requests\UpdateTasksRequest;
use App\Models\Task;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use App\Services\TaskStatisticsService;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use OpenApi\Attributes as OA;

class TasksController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private TaskService $service,
        private TaskStatisticsService $statisticsService
    ) {
    }

    /**
     * Display a paginated listing of the resource.
     * Supports pagination via per_page parameter and filtering via updated_since.
     */
    #[OA\Get(
        path: "/tasks",
        summary: "List all tasks",
        description: "Returns a paginated list of tasks for the authenticated user. Tasks are ordered by due date (soonest first, NULL last).",
        operationId: "getTasks",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "page",
                in: "query",
                description: "Page number for pagination",
                required: false,
                schema: new OA\Schema(type: "integer", default: 1, minimum: 1)
            ),
            new OA\Parameter(
                name: "per_page",
                in: "query",
                description: "Number of items per page",
                required: false,
                schema: new OA\Schema(type: "integer", default: 10, minimum: 1, maximum: 100)
            ),
            new OA\Parameter(
                name: "updated_since",
                in: "query",
                description: "Filter tasks updated after this ISO 8601 timestamp",
                required: false,
                schema: new OA\Schema(type: "string", format: "date-time", example: "2026-02-01T12:00:00Z")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    type: "object",
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(ref: "#/components/schemas/Task")
                        ),
                        new OA\Property(property: "links", ref: "#/components/schemas/PaginationLinks"),
                        new OA\Property(property: "meta", ref: "#/components/schemas/PaginationMeta")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            )
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $updatedSince = $request->input('updated_since');
        
        // Get paginated tasks using service layer
        $tasks = $this->service->getPaginatedTasks(
            userId: auth()->id(),
            perPage: (int) $perPage,
            updatedSince: $updatedSince
        );

        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created resource in storage.
     */
    #[OA\Post(
        path: "/tasks",
        summary: "Create a new task",
        description: "Creates a new task for the authenticated user",
        operationId: "createTask",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Task data",
            content: new OA\JsonContent(
                required: ["title", "status", "priority"],
                properties: [
                    new OA\Property(property: "title", type: "string", maxLength: 255, example: "Complete project documentation"),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Write comprehensive API docs"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "in_progress", "completed"], example: "pending"),
                    new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "medium"),
                    new OA\Property(property: "due_date", type: "string", format: "date", nullable: true, example: "2026-02-15")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "Task created successfully",
                content: new OA\JsonContent(
                    type: "object",
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "OK"),
                        new OA\Property(property: "data", ref: "#/components/schemas/Task")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            ),
            new OA\Response(
                response: 422,
                description: "Validation error",
                content: new OA\JsonContent(ref: "#/components/schemas/ValidationError")
            )
        ]
    )]
    public function store(StoreTasksRequest $request): JsonResponse
    {
        $task = $this->service->createTask($request->validated(), auth()->id());

        return response()->json(
            [
                'status' => 'OK',
                'data' => new TaskResource($task)
            ], 
            Response::HTTP_CREATED
        );
    }

    /**
     * Display the specified resource.
     */
    #[OA\Get(
        path: "/tasks/{id}",
        summary: "Get a specific task",
        description: "Returns a single task by ID. User can only view their own tasks.",
        operationId: "getTask",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Task ID",
                required: true,
                schema: new OA\Schema(type: "integer", example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Successful operation",
                content: new OA\JsonContent(
                    type: "object",
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "OK"),
                        new OA\Property(property: "data", ref: "#/components/schemas/Task")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Cannot access other user's tasks",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized.")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Task not found",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "No query results for model [App\\Models\\Task] 1")
                    ]
                )
            )
        ]
    )]
    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);
        
        return response()->json(
            [
                'status' => 'OK',
                'data' => new TaskResource($task)
            ], 
            Response::HTTP_OK
        );
    }

    /**
     * Update the specified resource in storage.
     */
    #[OA\Put(
        path: "/tasks/{id}",
        summary: "Update a task",
        description: "Updates an existing task. User can only update their own tasks.",
        operationId: "updateTask",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Task ID",
                required: true,
                schema: new OA\Schema(type: "integer", example: 1)
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            description: "Task data to update",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "title", type: "string", maxLength: 255, example: "Updated task title"),
                    new OA\Property(property: "description", type: "string", nullable: true, example: "Updated description"),
                    new OA\Property(property: "status", type: "string", enum: ["pending", "in_progress", "completed"], example: "in_progress"),
                    new OA\Property(property: "priority", type: "string", enum: ["low", "medium", "high"], example: "high"),
                    new OA\Property(property: "due_date", type: "string", format: "date", nullable: true, example: "2026-02-20")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Task updated successfully",
                content: new OA\JsonContent(
                    type: "object",
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "OK"),
                        new OA\Property(property: "data", ref: "#/components/schemas/Task")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Cannot update other user's tasks",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized.")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Task not found"
            ),
            new OA\Response(
                response: 422,
                description: "Validation error",
                content: new OA\JsonContent(ref: "#/components/schemas/ValidationError")
            )
        ]
    )]
    public function update(UpdateTasksRequest $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);
        
        $updatedTask = $this->service->updateTask($task, $request->validated());

        return response()->json(
            [
                'status' => 'OK',
                'data' => new TaskResource($updatedTask)
            ], 
            Response::HTTP_OK
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    #[OA\Delete(
        path: "/tasks/{id}",
        summary: "Delete a task",
        description: "Deletes a task. User can only delete their own tasks.",
        operationId: "deleteTask",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "Task ID",
                required: true,
                schema: new OA\Schema(type: "integer", example: 1)
            )
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: "Task deleted successfully"
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden - Cannot delete other user's tasks",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "This action is unauthorized.")
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: "Task not found"
            )
        ]
    )]
    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);
        $this->service->deleteTask($task);

        return response()->noContent();
    }

    /**
     * Get task statistics
     */
    #[OA\Get(
        path: "/tasks/stats",
        summary: "Get task statistics",
        description: "Returns aggregated statistics for tasks including total count, breakdown by status and priority, and due date insights. Optionally filter by user ID.",
        operationId: "getTaskStatistics",
        tags: ["Tasks"],
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(
                name: "user_id",
                in: "query",
                description: "Filter statistics by user ID. Returns empty stats if user not found.",
                required: false,
                schema: new OA\Schema(type: "integer", minimum: 1, example: 123)
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Task statistics retrieved successfully",
                content: new OA\JsonContent(ref: "#/components/schemas/TaskStatistics")
            ),
            new OA\Response(
                response: 401,
                description: "Unauthenticated",
                content: new OA\JsonContent(ref: "#/components/schemas/UnauthorizedError")
            )
        ]
    )]
    public function stats(Request $request): JsonResponse
    {
        $userId = $request->input('user_id') !== null 
            ? (int) $request->input('user_id') 
            : null;

        $statistics = $this->statisticsService->getStatistics($userId);

        return response()->json($statistics);
    }
}
