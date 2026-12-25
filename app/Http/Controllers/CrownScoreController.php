<?php

namespace App\Http\Controllers;

use App\Models\CrownScore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrownScoreController extends Controller
{
    public function index(): JsonResponse
    {
        $top = CrownScore::orderByDesc('score')
            ->orderBy('created_at')
            ->limit(8)
            ->get(['id', 'username', 'score']);

        return response()->json([
            'scores' => $top,
            'total_players' => CrownScore::count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:1', 'max:30'],
            'score' => ['required', 'integer', 'min:0', 'max:5000'],
        ]);

        $entry = CrownScore::create([
            'username' => trim($validated['username']),
            'score' => (int) $validated['score'],
        ]);

        return response()->json([
            'ok' => true,
            'entry' => $entry->only(['id', 'username', 'score']),
            'scores' => CrownScore::orderByDesc('score')->orderBy('created_at')->limit(8)->get(['id', 'username', 'score']),
            'total_players' => CrownScore::count(),
        ], 201);
    }
}
