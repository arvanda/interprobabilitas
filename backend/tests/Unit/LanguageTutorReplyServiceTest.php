<?php

namespace Tests\Unit;

use App\Models\Character;
use App\Models\User;
use App\Policies\CharacterPolicy;
use App\Services\LanguageTutorReplyService;
use PHPUnit\Framework\TestCase;

class LanguageTutorReplyServiceTest extends TestCase
{
    public function test_supported_languages_and_proficiency_levels_are_returned(): void
    {
        $languages = LanguageTutorReplyService::supportedLanguages();
        $levels = LanguageTutorReplyService::proficiencyLevels();

        $this->assertContains('en', $languages);
        $this->assertContains('ja', $languages);
        $this->assertContains('id', $languages);
        $this->assertSame(['beginner', 'intermediate', 'advanced'], $levels);
    }

    public function test_generates_beginner_english_reply_and_short_sentence_feedback(): void
    {
        $service = new LanguageTutorReplyService();
        $character = new Character([
            'name' => 'Alex Mentor',
            'target_language' => 'en',
            'proficiency_level' => 'beginner',
        ]);

        $result = $service->generateReply($character, 'Hello!', 'greetings');

        $this->assertStringContainsString('[Alex Mentor]', $result['content']);
        $this->assertStringContainsString('Level: Beginner', $result['content']);
        $this->assertStringContainsString('minimal 3 kata', $result['feedback_note']);
        $this->assertStringContainsString('greetings', $result['feedback_note']);
    }

    public function test_generates_japanese_intermediate_reply_with_adequate_word_count_feedback(): void
    {
        $service = new LanguageTutorReplyService();
        $character = new Character([
            'name' => 'Hana Sensei',
            'target_language' => 'ja',
            'proficiency_level' => 'intermediate',
        ]);

        $result = $service->generateReply($character, 'watashi wa gakusei desu', 'perkenalan');

        $this->assertStringContainsString('[Hana Sensei]', $result['content']);
        $this->assertStringContainsString('トピック: perkenalan', $result['content']);
        $this->assertStringContainsString('Panjang kalimat baik (4 kata)', $result['feedback_note']);
    }

    public function test_generates_advanced_reply_and_falls_back_to_english_for_unknown_language(): void
    {
        $service = new LanguageTutorReplyService();

        $reply = $service->buildLanguageResponse(
            'Polyglot Bot',
            'unknown',
            'advanced',
            'Testing idiomatic structures today',
            'debate'
        );

        $this->assertStringContainsString('[Polyglot Bot]', $reply);
        $this->assertStringContainsString('Level: Advanced', $reply);
    }

    public function test_character_policy_enforces_owner_only_access(): void
    {
        $policy = new CharacterPolicy();

        $owner = new User();
        $owner->id = 10;

        $otherUser = new User();
        $otherUser->id = 20;

        $character = new Character();
        $character->user_id = 10;

        $this->assertTrue($policy->view($owner, $character));
        $this->assertTrue($policy->update($owner, $character));
        $this->assertTrue($policy->delete($owner, $character));

        $this->assertFalse($policy->view($otherUser, $character));
        $this->assertFalse($policy->update($otherUser, $character));
        $this->assertFalse($policy->delete($otherUser, $character));
    }
}
