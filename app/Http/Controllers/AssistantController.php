<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Services\AiRouter;
use App\Services\AssistantActionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
            'message' => ['nullable', 'string', 'max:12000', 'required_without:attachments'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,txt,csv,md,json'],
        ]);

        $userText = trim((string) ($validated['message'] ?? ''));

        $conversation = ! empty($validated['conversation_id'])
            ? Conversation::where('id', $validated['conversation_id'])
                ->where('user_id', $request->user()->id)
                ->first()
            : null;

        $isNewConversation = ! $conversation;
        if (! $conversation) {
            $fallbackTitle = $userText !== '' ? (string) str($userText)->limit(40) : 'Image / File Chat';
            $conversation = $request->user()->conversations()->create([
                'title' => $fallbackTitle,
            ]);
        }

        $savedAttachments = [];
        $currentImages = [];
        $textFileContext = '';

        foreach ($request->file('attachments', []) as $uploaded) {
            $storedPath = Storage::disk('local')->putFile('chat-attachments', $uploaded);
            $filename = basename($storedPath);
            $mime = (string) ($uploaded->getMimeType() ?: 'application/octet-stream');
            $isImage = str_starts_with($mime, 'image/');

            $savedAttachments[] = [
                'name' => $uploaded->getClientOriginalName(),
                'mime' => $mime,
                'file' => $filename,
                'is_image' => $isImage,
                'url' => route('assistant.attachment', $filename),
            ];

            if ($isImage) {
                $rawBytes = Storage::disk('local')->get($storedPath);
                if ($rawBytes !== null) {
                    $currentImages[] = [
                        'mime_type' => $mime,
                        'data' => base64_encode($rawBytes),
                    ];
                }
            } else {
                $rawText = (string) Storage::disk('local')->get($storedPath);
                if (trim($rawText) !== '') {
                    $snippet = mb_substr(trim($rawText), 0, 10000);
                    $textFileContext .= "\n\n[Attached file: {$uploaded->getClientOriginalName()}]\n{$snippet}";
                }
            }
        }

        $displayMessage = $userText !== '' ? $userText : 'Please inspect the attached file(s).';

        $userMessage = Message::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $displayMessage,
            'meta' => $savedAttachments !== [] ? ['attachments' => $savedAttachments] : null,
        ]);

        // Always send the full saved conversation history so switching providers loses no context
        $savedMessages = $conversation->messages()
            ->orderBy('id')
            ->get()
            ->map(function (Message $m) use ($userMessage, $currentImages, $textFileContext) {
                $entry = [
                    'role' => in_array($m->role, ['user', 'assistant', 'system'], true) ? $m->role : 'user',
                    'content' => $m->content,
                ];
                if ($m->id === $userMessage->id) {
                    if ($textFileContext !== '') {
                        $entry['content'] .= $textFileContext;
                    }
                    if ($currentImages !== []) {
                        $entry['images'] = $currentImages;
                    }
                }

                return $entry;
            })
            ->values()
            ->all();

        $history = array_merge(
            [['role' => 'system', 'content' => $actions->systemPrompt()]],
            $savedMessages
        );

        $result = $router->chat($history, ['requires_vision' => $currentImages !== []]);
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

        if ($isNewConversation && $result['provider'] !== null) {
            $summaryResult = $router->chat([
                ['role' => 'system', 'content' => 'Summarize the user request into a short, clear 3 to 5 word chat title. Return ONLY the title text, with no quotes or trailing punctuation.'],
                ['role' => 'user', 'content' => "User: {$displayMessage}\nAssistant: ".mb_substr($reply, 0, 300)],
            ]);
            $aiTitle = trim((string) preg_replace('/^["\']|["\']$/', '', trim($summaryResult['text'] ?? '')));
            if ($aiTitle !== '') {
                $conversation->update(['title' => (string) str($aiTitle)->limit(48, '')]);
            }
        }

        $conversation->touch();

        return response()->json([
            'conversation_id' => $conversation->id,
            'conversation_title' => $conversation->fresh()->title,
            'reply' => $reply,
            'provider' => $result['provider'],
            'error' => $result['error'] ?? null,
            'message_id' => $message->id,
            'attachments' => $savedAttachments,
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

    public function attachment(string $file)
    {
        $safe = basename($file);
        $path = "chat-attachments/{$safe}";
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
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
