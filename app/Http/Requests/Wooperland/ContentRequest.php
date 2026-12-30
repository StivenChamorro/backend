<?php

namespace App\Http\Requests\Wooperland;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'content_editor') ?? false;
    }

    public function rules(): array
    {
        $rules = match ($this->route('resource')) {
            'topics' => [
                'name' => ['required', 'string', 'max:100'],
                'description' => ['required', 'string', 'max:5000'],
                'image' => ['nullable', 'url', 'max:2048'],
            ],
            'levels' => [
                'name' => ['required', 'string', 'max:100'],
                'topic_id' => ['required', 'integer', 'exists:topics,id'],
                'sequence' => ['required', 'integer', 'min:1', 'max:100'],
                'difficulty' => ['required', Rule::in(['easy', 'medium', 'hard'])],
                'score' => ['nullable', 'integer', 'min:150', 'max:150'],
            ],
            'questions' => [
                'question' => ['required', 'string', 'max:1000'],
                'level_id' => ['required', 'integer', 'exists:levels,id'],
                'correct_answer' => ['required', 'string', 'max:255'],
                'score' => ['nullable', 'integer', 'min:10', 'max:10'],
                'clues' => ['required', 'array', 'size:5'],
                'clues.*' => ['required', 'string', 'max:300'],
                'explanation' => ['required', 'string', 'max:2000'],
                'answers' => ['required', 'array', 'size:4'],
                'answers.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            ],
            'articles' => [
                'name' => ['required', 'string', 'max:100'],
                'description' => ['required', 'string', 'max:1000'],
                'price' => ['required', 'integer', 'min:1', 'max:100000'],
                'avatar' => ['nullable', 'url', 'max:2048'],
                'type' => ['required', Rule::in(['normal', 'background'])],
                'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            ],
            'stores' => [
                'name' => ['required', 'string', 'max:100'],
                'description' => ['required', 'string', 'max:1000'],
            ],
            default => [],
        };

        abort_if($rules === [], 404, 'Unknown content resource.');
        $rules['status'] = ['prohibited'];

        return $rules;
    }
}
