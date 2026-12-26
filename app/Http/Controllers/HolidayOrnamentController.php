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
            ->limit(200)
            ->get(['id', 'icon', 'x', 'y', 'author']);

        return response()->json(['ornaments' => $ornaments]);
    }

    public function store(Request $request): JsonResponse
    {
        $count = (int) $request->session()->get('holiday_tree_count', 0);
        if ($count >= 5) {
            return response()->json([
                'ok' => false,
                'message' => "Sorry, you can't decorate more than 5 ornaments on the tree!",
            ], 422);
        }

        $validated = $request->validate([
            'icon' => ['required', 'in:🔴,🟡,⭐,👑,☕,🍬,❄️'],
            'x' => ['required', 'numeric', 'min:10', 'max:90'],
            'y' => ['required', 'numeric', 'min:15', 'max:90'],
        ]);

        $ornament = HolidayOrnament::create([
            'icon' => $validated['icon'],
            'x' => round((float) $validated['x'], 2),
            'y' => round((float) $validated['y'], 2),
            'author' => null,
        ]);

        $request->session()->put('holiday_tree_count', $count + 1);

        return response()->json([
            'ok' => true,
            'ornament' => $ornament->only(['id', 'icon', 'x', 'y']),
        ], 201);
    }
}
