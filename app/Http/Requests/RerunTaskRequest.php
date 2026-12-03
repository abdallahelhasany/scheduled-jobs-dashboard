<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RerunTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('rerun', $this->route('taskRun')) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:200']];
    }
}
