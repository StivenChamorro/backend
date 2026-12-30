<?php

namespace App\Http\Requests\Wooperland;

use Illuminate\Foundation\Http\FormRequest;

class LearningAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer'],
            'answer_id' => ['required', 'integer'],
        ];
    }
}
