<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Conversation\StoreMessageRequest;
use App\Models\Conversation;
use App\Services\LanguageTutorReplyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ConversationMessageController extends Controller
{
    public function __construct(
        private readonly LanguageTutorReplyService $tutorReplyService
    ) {}

    public function index(Conversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        return response()->json([
            'data' => $conversation->messages()->get(),
        ]);
    }

    public function store(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('update', $conversation);

        $validated = $request->validated();

        $userMessage = $conversation->messages()->create([
            'sender_role' => 'user',
            'content' => $validated['content'],
        ]);

        $conversation->loadMissing('character');
        $generated = $this->tutorReplyService->generateReply(
            $conversation->character,
            $validated['content'],
            $conversation->language_focus
        );

        $assistantMessage = $conversation->messages()->create([
            'sender_role' => 'assistant',
            'content' => $generated['content'],
            'feedback_note' => $generated['feedback_note'],
        ]);

        return response()->json([
            'message' => 'Message sent successfully.',
            'data' => [
                'user_message' => $userMessage,
                'assistant_message' => $assistantMessage,
            ],
        ], 201);
    }
}
