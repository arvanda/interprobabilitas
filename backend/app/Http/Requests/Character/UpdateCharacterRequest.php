<?php

namespace App\Http\Requests\Character;

use App\Services\LanguageTutorReplyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCharacterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'target_language' => ['sometimes', 'required', 'string', Rule::in(LanguageTutorReplyService::supportedLanguages())],
            'proficiency_level' => ['sometimes', 'required', 'string', Rule::in(LanguageTutorReplyService::proficiencyLevels())],
            'persona_prompt' => ['sometimes', 'required', 'string', 'min:10', 'max:1000'],
            'greeting_message' => ['nullable', 'string', 'max:300'],
            'avatar_emoji' => ['nullable', 'string', 'max:16'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
