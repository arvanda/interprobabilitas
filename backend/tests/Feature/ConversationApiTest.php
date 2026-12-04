<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConversationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_conversation_with_greeting_and_exchange_messages(): void
    {
        $user = User::factory()->create();
        $character = Character::create([
            'user_id' => $user->id,
            'name' => 'Alex Mentor',
            'target_language' => 'en',
            'proficiency_level' => 'intermediate',
            'persona_prompt' => 'English conversation partner for daily topics.',
            'greeting_message' => 'Hello! What topic should we practice today?',
        ]);

        Sanctum::actingAs($user);

        $conversationResponse = $this->postJson('/api/conversations', [
            'character_id' => $character->id,
            'title' => 'Daily English Warmup',
            'language_focus' => 'daily routine',
        ]);

        $conversationResponse->assertCreated()
            ->assertJsonPath('data.title', 'Daily English Warmup')
            ->assertJsonCount(1, 'data.messages')
            ->assertJsonPath('data.messages.0.sender_role', 'assistant');

        $conversationId = $conversationResponse->json('data.id');

        $messageResponse = $this->postJson("/api/conversations/{$conversationId}/messages", [
            'content' => 'I usually wake up at six and drink coffee.',
        ]);

        $messageResponse->assertCreated()
            ->assertJsonPath('data.user_message.sender_role', 'user')
            ->assertJsonPath('data.assistant_message.sender_role', 'assistant')
            ->assertJsonStructure([
                'data' => [
                    'user_message' => ['id', 'content'],
                    'assistant_message' => ['id', 'content', 'feedback_note'],
                ],
            ]);

        $this->getJson("/api/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->patchJson("/api/conversations/{$conversationId}", [
            'title' => 'Updated Topic Title',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated Topic Title');

        $this->deleteJson("/api/conversations/{$conversationId}")
            ->assertOk();

        $this->assertDatabaseMissing('conversations', ['id' => $conversationId]);
    }

    public function test_user_cannot_create_conversation_using_another_users_character(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $character = Character::create([
            'user_id' => $owner->id,
            'name' => 'Owner Only Bot',
            'target_language' => 'ko',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Korean tutor owned by first user.',
        ]);

        Sanctum::actingAs($otherUser);

        $this->postJson('/api/conversations', [
            'character_id' => $character->id,
            'title' => 'Unauthorized Session',
        ])->assertForbidden();
    }

    public function test_user_cannot_access_or_post_to_another_users_conversation(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $character = Character::create([
            'user_id' => $owner->id,
            'name' => 'Hana Sensei',
            'target_language' => 'ja',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Japanese tutor for beginner practice.',
        ]);

        $conversation = Conversation::create([
            'user_id' => $owner->id,
            'character_id' => $character->id,
            'title' => 'Owner Conversation',
        ]);

        Sanctum::actingAs($intruder);

        $this->getJson("/api/conversations/{$conversation->id}")->assertForbidden();
        $this->patchJson("/api/conversations/{$conversation->id}", ['title' => 'Hack'])->assertForbidden();
        $this->deleteJson("/api/conversations/{$conversation->id}")->assertForbidden();
        $this->getJson("/api/conversations/{$conversation->id}/messages")->assertForbidden();
        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'content' => 'Unauthorized message',
        ])->assertForbidden();
    }

    public function test_message_endpoint_returns_validation_error_when_content_is_empty(): void
    {
        $user = User::factory()->create();
        $character = Character::create([
            'user_id' => $user->id,
            'name' => 'Tutor ID',
            'target_language' => 'id',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Tutor bahasa Indonesia untuk percakapan dasar.',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'character_id' => $character->id,
            'title' => 'Latihan Dasar',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'content' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }
}
