<?php

namespace App\Http\Requests\Conversation;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'character_id' => ['required', 'integer', 'exists:characters,id'],
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'language_focus' => ['nullable', 'string', 'max:80'],
        ];
    }
}
