<?php

namespace App\Http\Requests\Character;

use App\Services\LanguageTutorReplyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCharacterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'target_language' => ['required', 'string', Rule::in(LanguageTutorReplyService::supportedLanguages())],
            'proficiency_level' => ['required', 'string', Rule::in(LanguageTutorReplyService::proficiencyLevels())],
            'persona_prompt' => ['required', 'string', 'min:10', 'max:1000'],
            'greeting_message' => ['nullable', 'string', 'max:300'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
