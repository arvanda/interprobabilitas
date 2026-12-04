<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Character\StoreCharacterRequest;
use App\Http\Requests\Character\UpdateCharacterRequest;
use App\Models\Character;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CharacterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $characters = $request->user()
            ->characters()
            ->latest('id')
            ->get();

        return response()->json([
            'data' => $characters,
        ]);
    }

    public function store(StoreCharacterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['avatar_emoji'] = $data['avatar_emoji'] ?? '🤖';
        $data['is_active'] = $data['is_active'] ?? true;

        $character = $request->user()->characters()->create($data);

        return response()->json([
            'message' => 'Character created successfully.',
            'data' => $character,
        ], 201);
    }

    public function show(Character $character): JsonResponse
    {
        Gate::authorize('view', $character);

        return response()->json([
            'data' => $character,
        ]);
    }

    public function update(UpdateCharacterRequest $request, Character $character): JsonResponse
    {
        Gate::authorize('update', $character);

        $character->update($request->validated());

        return response()->json([
            'message' => 'Character updated successfully.',
            'data' => $character->fresh(),
        ]);
    }

    public function destroy(Character $character): JsonResponse
    {
        Gate::authorize('delete', $character);

        $character->delete();

        return response()->json([
            'message' => 'Character deleted successfully.',
        ]);
    }
}
