<?php

namespace Database\Seeders;

use App\Models\Character;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Praktikum User',
            'email' => 'demo@example.com',
            'password' => 'password123',
        ]);

        $hana = Character::create([
            'user_id' => $user->id,
            'name' => 'Hana Sensei',
            'target_language' => 'ja',
            'proficiency_level' => 'beginner',
            'persona_prompt' => 'Tutor bahasa Jepang ramah untuk latihan percakapan harian dan salam sopan.',
            'greeting_message' => 'こんにちは！今日は日本語で少し話してみましょう。',
            'avatar_emoji' => '🦊',
            'is_active' => true,
        ]);

        Character::create([
            'user_id' => $user->id,
            'name' => 'Alex Mentor',
            'target_language' => 'en',
            'proficiency_level' => 'intermediate',
            'persona_prompt' => 'Mentor bahasa Inggris untuk simulasi wawancara kerja dan diskusi teknis.',
            'greeting_message' => 'Hello! Ready to practice your English conversation skills today?',
            'avatar_emoji' => '🦉',
            'is_active' => true,
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'character_id' => $hana->id,
            'title' => 'Perkenalan Bahasa Jepang',
            'language_focus' => 'perkenalan diri',
        ]);

        $conversation->messages()->create([
            'sender_role' => 'assistant',
            'content' => $hana->greeting_message,
            'feedback_note' => 'Greeting awal dari karakter AI.',
        ]);
    }
}
