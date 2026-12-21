<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Services\AiRouter;
use App\Services\AssistantActionService;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function index(Request $request)
    {
        $conversation = $request->boolean('new')
            ? null
            : $request->user()->conversations()->latest('updated_at')->first();

        return $this->renderWorkspace($request, $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        return $this->renderWorkspace($request, $conversation);
    }

    public function store(Request $request, AiRouter $router, AssistantActionService $actions)
    {
        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer'],
            'message' => ['required', 'string', 'max:12000'],
        ]);

        $conversation = ! empty($validated['conversation_id'])
            ? Conversation::where('id', $validated['conversation_id'])
                ->where('user_id', $request->user()->id)
                ->first()
            : null;

        if (! $conversation) {
            $conversation = $request->user()->conversations()->create([
                'title' => (string) str($validated['message'])->limit(48),
            ]);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $validated['message'],
        ]);

        // Always send the full saved conversation history so switching providers loses no context
        $savedMessages = $conversation->messages()
            ->orderBy('id')
            ->get()
            ->map(fn (Message $m) => [
                'role' => in_array($m->role, ['user', 'assistant', 'system'], true) ? $m->role : 'user',
                'content' => $m->content,
            ])
            ->values()
            ->all();

        $history = array_merge(
            [['role' => 'system', 'content' => $actions->systemPrompt()]],
            $savedMessages
        );

        $result = $router->chat($history);
        $rawReply = $result['text'] !== '' ? $result['text'] : ($result['error'] ?? 'The assistant is unavailable.');

        $parsed = $actions->parseReply($rawReply);
        $reply = $parsed['clean_text'];
        $pendingAction = null;
        $meta = [];

        if ($parsed['action'] !== null && $result['provider'] !== null) {
            $outcome = $actions->handleAction($parsed['action'], $request->user(), $conversation);
            $meta['action'] = $parsed['action']['action'];
            $pendingAction = $outcome['pending_action'];
            if (! empty($outcome['summary'])) {
                $reply = trim($reply."\n\n".$outcome['summary']);
            }
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $reply,
            'provider' => $result['provider'],
            'meta' => $meta !== [] ? $meta : null,
        ]);

        $conversation->touch();

        return response()->json([
            'conversation_id' => $conversation->id,
            'conversation_title' => $conversation->title,
            'reply' => $reply,
            'provider' => $result['provider'],
            'error' => $result['error'] ?? null,
            'message_id' => $message->id,
            'pending_action' => $pendingAction ? [
                'id' => $pendingAction->id,
                'type' => $pendingAction->type,
                'status' => $pendingAction->status,
                'payload' => $pendingAction->payload,
                'approve_url' => route('pending-actions.approve', $pendingAction),
                'reject_url' => route('pending-actions.reject', $pendingAction),
            ] : null,
        ]);
    }

    public function update(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $title = $request->validate(['title' => ['required', 'string', 'max:80']])['title'];
        $conversation->update(['title' => $title]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'title' => $title]);
        }

        return back()->with('success', 'Conversation renamed.');
    }

    public function destroy(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $conversation->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('home')->with('success', 'Conversation deleted.');
    }

    private function renderWorkspace(Request $request, ?Conversation $conversation)
    {
        $conversations = $request->user()->conversations()->latest('updated_at')->get();
        $conversation?->load(['messages' => fn ($q) => $q->orderBy('id')]);

        $pendingActions = PendingAction::query()
            ->where('status', 'pending')
            ->when($conversation, fn ($q) => $q->where(function ($sub) use ($conversation) {
                $sub->where('conversation_id', $conversation->id)->orWhereNull('conversation_id');
            }))
            ->latest()
            ->get();

        $dueReminders = Reminder::with('lead')
            ->whereIn('status', ['waiting', 'drafted'])
            ->where('due_at', '<=', now()->addDay())
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        return view('app.home', compact('conversations', 'conversation', 'pendingActions', 'dueReminders'));
    }
}
