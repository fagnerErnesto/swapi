<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Pagination\LengthAwarePaginator;

class TaskService
{
    /**
     * Get paginated tasks for a user with custom sorting
     * 
     * Orders by due_date ASC with NULLs last, then by created_at DESC
     * 
     * @param int $userId User ID to filter tasks
     * @param int $perPage Items per page
     * @param string|null $updatedSince Optional ISO timestamp to filter recent updates
     * @return LengthAwarePaginator
     */
    public function getPaginatedTasks(int $userId, int $perPage = 10, ?string $updatedSince = null): LengthAwarePaginator
    {
        $query = Task::where('user_id', $userId);

        // Filter by updated_since if provided (for real-time update detection)
        if ($updatedSince !== null) {
            $query->where('updated_at', '>', $updatedSince);
        }

        // Custom ordering: due_date ASC with NULLs last, then created_at DESC
        $query->orderByRaw('due_date IS NULL ASC')
              ->orderBy('due_date', 'asc')
              ->orderBy('created_at', 'desc');

        return $query->paginate($perPage);
    }

    public function createTask(array $data, int $userId): Task
    {
        $data['user_id'] = $userId;
        return Task::create($data);
    }

    public function updateTask(Task $task, array $data): Task
    {
        $task->update($data);
        return $task;
    }

    public function deleteTask(Task $task): void
    {
        $task->delete();
    }

    public function getAllTasks()
    {
        return Task::all();
    }
}