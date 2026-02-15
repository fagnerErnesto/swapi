<?php

namespace App\Services;

use App\Enums\TaskEnum;
use App\Models\Task;
use Carbon\Carbon;

class TaskStatisticsService
{
    /**
     * Get comprehensive task statistics
     *
     * @param int|null $userId Optional user ID filter
     * @return array
     */
    public function getStatistics(?int $userId = null): array
    {
        $query = Task::query();
        
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        
        $totalTasks = $query->count();
        
        $result = [
            'totalTasks' => $totalTasks,
            'byStatus' => $this->getStatusCounts($userId),
            'byPriority' => $this->getPriorityCounts($userId),
            'overdue' => $this->getOverdueCount($userId),
            'dueSoon' => $this->getDueSoonCount($userId),
        ];
        
        // Include userId in response if filter was applied
        if ($userId !== null) {
            $result = ['userId' => $userId] + $result;
        }
        
        return $result;
    }

    /**
     * Get task counts grouped by status
     *
     * @param int|null $userId Optional user ID filter
     * @return array
     */
    public function getStatusCounts(?int $userId = null): array
    {
        $query = Task::query();
        
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        
        return [
            TaskEnum::STATUS_PENDING => (clone $query)->where('status', TaskEnum::STATUS_PENDING)->count(),
            TaskEnum::STATUS_IN_PROGRESS => (clone $query)->where('status', TaskEnum::STATUS_IN_PROGRESS)->count(),
            TaskEnum::STATUS_COMPLETED => (clone $query)->where('status', TaskEnum::STATUS_COMPLETED)->count(),
        ];
    }

    /**
     * Get task counts grouped by priority
     *
     * @param int|null $userId Optional user ID filter
     * @return array
     */
    public function getPriorityCounts(?int $userId = null): array
    {
        $query = Task::query();
        
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        
        return [
            TaskEnum::PRIORITY_LOW => (clone $query)->where('priority', TaskEnum::PRIORITY_LOW)->count(),
            TaskEnum::PRIORITY_MEDIUM => (clone $query)->where('priority', TaskEnum::PRIORITY_MEDIUM)->count(),
            TaskEnum::PRIORITY_HIGH => (clone $query)->where('priority', TaskEnum::PRIORITY_HIGH)->count(),
        ];
    }

    /**
     * Get count of overdue tasks
     *
     * @param int|null $userId Optional user ID filter
     * @return int
     */
    public function getOverdueCount(?int $userId = null): int
    {
        $query = Task::query()
            ->whereNotNull('due_date')
            ->where('due_date', '<', Carbon::today())
            ->whereNotIn('status', [TaskEnum::STATUS_COMPLETED]);
        
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        
        return $query->count();
    }

    /**
     * Get count of tasks due soon (within 7 days)
     *
     * @param int|null $userId Optional user ID filter
     * @return int
     */
    public function getDueSoonCount(?int $userId = null): int
    {
        $today = Carbon::today();
        $sevenDaysFromNow = $today->copy()->addDays(7);
        
        $query = Task::query()
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$today, $sevenDaysFromNow])
            ->whereNotIn('status', [TaskEnum::STATUS_COMPLETED]);
        
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }
        
        return $query->count();
    }
}
