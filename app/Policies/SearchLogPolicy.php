<?php

namespace App\Policies;

use App\Models\SearchLog;
use App\Models\User;

class SearchLogPolicy
{
    /**
     * Determine if the user can view any search logs.
     */
    public function viewAny(?User $user): bool
    {
        // All authenticated users can view search logs (their own)
        return $user !== null;
    }

    /**
     * Determine if the user can view the search log.
     */
    public function view(?User $user, SearchLog $searchLog): bool
    {
        if ($user === null) {
            return false;
        }

        // Admins can view all logs
        if ($user->is_admin) {
            return true;
        }

        // Users can only view their own logs
        return $searchLog->user_id === $user->id;
    }

    /**
     * Determine if the user can filter by user_id.
     */
    public function filterByUserId(?User $user): bool
    {
        // Only admins can filter by user_id
        return $user !== null && $user->is_admin;
    }
}
