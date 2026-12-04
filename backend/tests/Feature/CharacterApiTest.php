<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CharacterApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_crud_their_own_characters(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $createResponse = $this->postJson('/api/characters', [
            'name' => 'Sora Tutor',
            'target_language' => 'ja',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Ramah dan sabar mengajarkan percakapan dasar bahasa Jepang.',
            'greeting_message' => 'Konnichiwa! Mari berlatih bersama.',
            'avatar_emoji' => '🦊',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Sora Tutor')
            ->assertJsonPath('data.user_id', $user->id);

        $characterId = $createResponse->json('data.id');

        $this->getJson('/api/characters')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/characters/{$characterId}")
            ->assertOk()
            ->assertJsonPath('data.target_language', 'ja');

        $this->putJson("/api/characters/{$characterId}", [
            'proficiency_level' => 'intermediate',
            'name' => 'Sora Sensei',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Sora Sensei')
            ->assertJsonPath('data.proficiency_level', 'intermediate');

        $this->deleteJson("/api/characters/{$characterId}")
            ->assertOk();

        $this->assertDatabaseMissing('characters', ['id' => $characterId]);
    }

    public function test_character_creation_validates_required_fields_and_language_enum(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/characters', [
            'name' => 'A',
            'target_language' => 'xx',
            'proficiency_level' => 'master',
            'persona_prompt' => 'short',
        ])->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'target_language',
                'proficiency_level',
                'persona_prompt',
            ]);
    }

    public function test_user_cannot_view_update_or_delete_another_users_character(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $character = Character::create([
            'user_id' => $owner->id,
            'name' => 'Private Tutor',
            'target_language' => 'en',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Tutor privat milik user pertama.',
        ]);

        Sanctum::actingAs($intruder);

        $this->getJson("/api/characters/{$character->id}")->assertForbidden();
        $this->patchJson("/api/characters/{$character->id}", ['name' => 'Hijacked'])->assertForbidden();
        $this->deleteJson("/api/characters/{$character->id}")->assertForbidden();
    }
}
