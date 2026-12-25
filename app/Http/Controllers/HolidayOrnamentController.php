<?php

namespace App\Http\Controllers;

use App\Models\HolidayOrnament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayOrnamentController extends Controller
{
    public function index(): JsonResponse
    {
        $ornaments = HolidayOrnament::latest()
            ->limit(40)
            ->get(['id', 'icon', 'x', 'y', 'author']);

        return response()->json(['ornaments' => $ornaments]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'icon' => ['required', 'in:🔴,🟡,⭐,👑,☕,🍬,❄️'],
            'x' => ['required', 'numeric', 'min:10', 'max:90'],
            'y' => ['required', 'numeric', 'min:15', 'max:90'],
            'author' => ['nullable', 'string', 'max:40'],
        ]);

        $ornament = HolidayOrnament::create([
            'icon' => $validated['icon'],
            'x' => round((float) $validated['x'], 2),
            'y' => round((float) $validated['y'], 2),
            'author' => isset($validated['author']) && trim($validated['author']) !== ''
                ? trim($validated['author'])
                : null,
        ]);

        return response()->json([
            'ok' => true,
            'ornament' => $ornament->only(['id', 'icon', 'x', 'y', 'author']),
        ], 201);
    }
}
