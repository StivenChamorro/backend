<?php

namespace App\Http\Requests\Wooperland;

use Illuminate\Foundation\Http\FormRequest;

class ChildProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return $this->isMethod('post')
            ? [
                'nickname' => ['required', 'string', 'max:25'],
                'about' => ['nullable', 'string', 'max:200'],
            ]
            : [
                'nickname' => ['sometimes', 'required', 'string', 'max:25'],
                'about' => ['sometimes', 'nullable', 'string', 'max:200'],
            ];
    }
}
