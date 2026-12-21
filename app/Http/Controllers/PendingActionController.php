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

        if (in_array($pendingAction->type, ['send_email', 'send_followup', 'draft_reply'], true)) {
            $overrides = $request->validate([
                'to' => ['nullable', 'email', 'max:255'],
                'subject' => ['nullable', 'string', 'max:255'],
                'body' => ['nullable', 'string', 'max:20000'],
                'action_mode' => ['nullable', 'in:send,draft'],
                'include_signature' => ['nullable', 'boolean'],
            ]);

            $payload = $pendingAction->payload ?? [];
            foreach (['to', 'subject', 'body'] as $field) {
                if (array_key_exists($field, $overrides) && $overrides[$field] !== null) {
                    $payload[$field] = $overrides[$field];
                }
            }
            if ($request->has('include_signature')) {
                $payload['include_signature'] = $request->boolean('include_signature');
            }

            $updates = ['payload' => $payload];
            if (($overrides['action_mode'] ?? null) === 'send' && $pendingAction->type === 'draft_reply') {
                $updates['type'] = 'send_email';
            } elseif (($overrides['action_mode'] ?? null) === 'draft' && $pendingAction->type === 'send_email') {
                $updates['type'] = 'draft_reply';
            }

            $pendingAction->update($updates);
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
