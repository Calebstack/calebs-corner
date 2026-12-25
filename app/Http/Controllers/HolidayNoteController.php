<?php

namespace App\Http\Controllers;

use App\Models\HolidayNote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HolidayNoteController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'stamp' => ['nullable', 'in:🎄,❄️,☕,👑,🎁,🔥'],
            'message' => ['required', 'string', 'min:2', 'max:500'],
            'page' => ['nullable', 'in:home,about'],
        ]);

        $note = HolidayNote::create([
            'name' => isset($validated['name']) && trim($validated['name']) !== ''
                ? trim($validated['name'])
                : null,
            'stamp' => $validated['stamp'] ?? '🎄',
            'message' => trim($validated['message']),
            'page' => $validated['page'] ?? 'home',
            'ip_hash' => $request->ip() ? hash('sha256', $request->ip().config('app.key')) : null,
        ]);

        return response()->json([
            'ok' => true,
            'note' => [
                'id' => $note->id,
                'name' => $note->name ?? 'A Mystery Visitor',
                'stamp' => $note->stamp,
            ],
        ], 201);
    }

    public function markRead(HolidayNote $holidayNote): RedirectResponse
    {
        $holidayNote->update(['is_read' => ! $holidayNote->is_read]);

        return back()->with('status', $holidayNote->is_read ? 'Note marked as read.' : 'Note marked unread.');
    }

    public function destroy(HolidayNote $holidayNote): RedirectResponse
    {
        $holidayNote->delete();

        return back()->with('status', 'Holiday note deleted.');
    }
}
