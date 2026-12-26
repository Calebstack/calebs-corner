<?php

namespace App\Http\Controllers;

use App\Models\HolidayCounter;
use App\Models\HolidayWish;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayFunController extends Controller
{
    public function state(): JsonResponse
    {
        $wishes = HolidayWish::latest()->limit(18)->get(['id', 'name', 'wish']);
        $wishesCount = HolidayWish::count();
        $cookies = (int) (HolidayCounter::find('cookies')?->value ?? 0);

        return response()->json([
            'wishes' => $wishes,
            'wishes_count' => $wishesCount,
            'cookies' => $cookies,
        ]);
    }

    public function storeWish(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:40'],
            'wish' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $wish = HolidayWish::create([
            'name' => isset($validated['name']) && trim($validated['name']) !== ''
                ? trim($validated['name'])
                : null,
            'wish' => trim($validated['wish']),
        ]);

        return response()->json([
            'ok' => true,
            'wish' => $wish->only(['id', 'name', 'wish']),
            'wishes_count' => HolidayWish::count(),
        ], 201);
    }

    public function addCookie(): JsonResponse
    {
        $counter = HolidayCounter::firstOrCreate(['key' => 'cookies'], ['value' => 0]);
        $counter->increment('value');

        return response()->json([
            'ok' => true,
            'cookies' => $counter->fresh()->value,
        ]);
    }
}
