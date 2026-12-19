<?php

namespace App\Http\Controllers;

use App\Models\PendingAction;
use App\Services\AssistantActionService;
use Illuminate\Http\Request;

class PendingActionController extends Controller
{
    public function approve(Request $request, PendingAction $pendingAction, AssistantActionService $actions)
    {
        if ($pendingAction->conversation_id) {
            abort_unless($pendingAction->conversation?->user_id === $request->user()->id, 403);
        }

        $result = $actions->approve($pendingAction, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'status' => $pendingAction->fresh()->status,
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(Request $request, PendingAction $pendingAction, AssistantActionService $actions)
    {
        if ($pendingAction->conversation_id) {
            abort_unless($pendingAction->conversation?->user_id === $request->user()->id, 403);
        }

        $actions->reject($pendingAction);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $pendingAction->fresh()->status,
                'message' => 'Action rejected. Nothing was sent.',
            ]);
        }

        return back()->with('success', 'Action rejected. Nothing was sent.');
    }
}
