<?php

namespace App\Services;

use App\Models\Character;

class LanguageTutorReplyService
{
    private const LANGUAGE_LABELS = [
        'en' => 'English',
        'ja' => 'Japanese',
        'ko' => 'Korean',
        'id' => 'Indonesian',
        'es' => 'Spanish',
        'fr' => 'French',
    ];

    private const LEVEL_PROMPTS = [
        'beginner' => 'Gunakan kalimat pendek dan kosakata dasar yang mudah dipahami.',
        'intermediate' => 'Gunakan struktur percakapan sehari-hari dengan variasi kata sambung.',
        'advanced' => 'Gunakan ekspresi natural dan nuansa kontekstual yang lebih kaya.',
    ];

    /**
     * @return list<string>
     */
    public static function supportedLanguages(): array
    {
        return array_keys(self::LANGUAGE_LABELS);
    }

    /**
     * @return list<string>
     */
    public static function proficiencyLevels(): array
    {
        return array_keys(self::LEVEL_PROMPTS);
    }

    /**
     * Generate a structured text reply and language coaching note for the character.
     *
     * @return array{content: string, feedback_note: string}
     */
    public function generateReply(Character $character, string $userMessage, ?string $languageFocus = null): array
    {
        $cleanMessage = trim($userMessage);
        $language = $character->target_language;
        $level = $character->proficiency_level;
        $focus = $languageFocus ? trim($languageFocus) : 'percakapan umum';

        $reply = $this->buildLanguageResponse($character->name, $language, $level, $cleanMessage, $focus);
        $feedbackNote = $this->evaluatePracticeFeedback($cleanMessage, $language, $level, $focus);

        return [
            'content' => $reply,
            'feedback_note' => $feedbackNote,
        ];
    }

    public function buildLanguageResponse(
        string $characterName,
        string $language,
        string $level,
        string $cleanMessage,
        string $focus
    ): string {
        $templates = [
            'en' => "[{$characterName}] That is great practice on {$focus}! You wrote: \"{$cleanMessage}\". How would you expand that idea in one more sentence?",
            'ja' => "[{$characterName}] いいね！「{$cleanMessage}」はとても良い練習です（トピック: {$focus}）。次の質問に日本語で答えてみましょう！",
            'ko' => "[{$characterName}] 좋아요! \"{$cleanMessage}\" 표현이 자연스러워요 ({$focus}). 한 문장 더 이어서 말해 볼까요?",
            'id' => "[{$characterName}] Bagus! Kalimat \"{$cleanMessage}\" sudah relevan dengan topik {$focus}. Coba lanjutkan dengan satu kalimat tambahan.",
            'es' => "[{$characterName}] ¡Muy bien! Tu frase \"{$cleanMessage}\" encaja con {$focus}. ¿Puedes agregar un detalle más en español?",
            'fr' => "[{$characterName}] Très bien ! Votre phrase « {$cleanMessage} » est adaptée au thème {$focus}. Pouvez-vous ajouter une précision ?",
        ];

        $baseReply = $templates[$language] ?? $templates['en'];

        if ($level === 'beginner') {
            return $baseReply . ' (Level: Beginner - keep sentences short and clear.)';
        }

        if ($level === 'advanced') {
            return $baseReply . ' (Level: Advanced - try adding an idiomatic expression.)';
        }

        return $baseReply;
    }

    public function evaluatePracticeFeedback(
        string $cleanMessage,
        string $language,
        string $level,
        string $focus
    ): string {
        $wordCount = str_word_count($cleanMessage);
        $langLabel = self::LANGUAGE_LABELS[$language] ?? 'Unknown';
        $guidance = self::LEVEL_PROMPTS[$level] ?? self::LEVEL_PROMPTS['beginner'];

        if ($wordCount < 3) {
            return "{$langLabel} ({$level}) | Topik: {$focus} | Saran: Coba susun kalimat lebih lengkap (minimal 3 kata) agar konteks lebih jelas. {$guidance}";
        }

        return "{$langLabel} ({$level}) | Topik: {$focus} | Catatan: Panjang kalimat baik ({$wordCount} kata). {$guidance}";
    }
}
