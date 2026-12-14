<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'string'],
            'organizer' => ['sometimes', 'string', 'max:150'],
            'location' => ['sometimes', 'string', 'max:200'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'quota' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:dibatalkan'],
        ];
    }
}
