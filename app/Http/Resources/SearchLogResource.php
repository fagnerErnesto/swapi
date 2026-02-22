<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SearchLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'search_type' => $this->search_type,
            'query_string' => $this->query_string,
            'is_truncated' => $this->is_truncated,
            'execution_time' => (float) $this->execution_time,
            'result_count' => $this->result_count,
            'status' => $this->status,
            'user' => $this->whenLoaded('user', function () {
                return $this->user ? [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ] : null;
            }),
            'error_type' => $this->error_type,
            'error_message' => $this->error_message,
            'session_id' => $this->session_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
