<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RunTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('run', $this->route('taskState')) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:200']];
    }
}
