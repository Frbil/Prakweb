<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255', 'unique:media,title'],
            'type' => ['required', 'string', Rule::in(['anime', 'drama', 'manga', 'light_novel'])],
            'genre' => ['required', 'string', 'max:100'],
            'year' => ['required', 'integer', 'between:1900,'.(now()->year + 1)],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }
}
