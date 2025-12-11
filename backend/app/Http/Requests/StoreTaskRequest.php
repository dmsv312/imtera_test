<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:planned,in_progress,done'],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'executor_id' => ['nullable', 'integer', 'exists:users,id'],
            'attachment' => ['nullable', 'file'],
        ];
    }
}
