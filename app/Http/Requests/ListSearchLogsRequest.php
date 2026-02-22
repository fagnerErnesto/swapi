<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListSearchLogsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search_type' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:success,failure,timeout'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'min_execution_time' => ['nullable', 'numeric', 'min:0'],
            'max_execution_time' => ['nullable', 'numeric', 'min:0'],
            'sort_by' => ['nullable', 'string', 'in:created_at,execution_time'],
            'sort_order' => ['nullable', 'string', 'in:asc,desc'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to_date.after_or_equal' => 'The to_date must be after or equal to from_date.',
            'per_page.max' => 'The per_page must not be greater than 100.',
        ];
    }
}
