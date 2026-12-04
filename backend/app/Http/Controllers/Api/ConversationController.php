<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Conversation\StoreConversationRequest;
use App\Http\Requests\Conversation\UpdateConversationRequest;
use App\Models\Character;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $conversations = $request->user()
            ->conversations()
            ->with('character')
            ->withCount('messages')
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $conversations,
        ]);
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $character = Character::findOrFail($validated['character_id']);

        Gate::authorize('view', $character);

        $conversation = $request->user()->conversations()->create([
            'character_id' => $character->id,
            'title' => $validated['title'],
            'language_focus' => $validated['language_focus'] ?? null,
        ]);

        if (! empty($character->greeting_message)) {
            $conversation->messages()->create([
                'sender_role' => 'assistant',
                'content' => $character->greeting_message,
                'feedback_note' => 'Greeting awal dari karakter AI.',
            ]);
        }

        return response()->json([
            'message' => 'Conversation created successfully.',
            'data' => $conversation->load(['character', 'messages']),
        ], 201);
    }

    public function show(Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        return response()->json([
            'data' => $conversation->load(['character', 'messages']),
        ]);
    }

    public function update(UpdateConversationRequest $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('update', $conversation);

        $conversation->update($request->validated());

        return response()->json([
            'message' => 'Conversation updated successfully.',
            'data' => $conversation->fresh()->load('character'),
        ]);
    }

    public function destroy(Conversation $conversation): JsonResponse
    {
        Gate::authorize('delete', $conversation);

        $conversation->delete();

        return response()->json([
            'message' => 'Conversation deleted successfully.',
        ]);
    }
}
