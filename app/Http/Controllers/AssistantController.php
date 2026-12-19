<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\AiRouter;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function index(Request $request)
    {
        $conversations = $request->user()->conversations()->latest()->get();
        $conversation = $conversations->first();
        return view('app.home', compact('conversations', 'conversation'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['conversation_id' => ['nullable', 'integer'], 'message' => ['required', 'string', 'max:12000']]);
        $conversation = Conversation::where('id', $validated['conversation_id'] ?? null)->where('user_id', $request->user()->id)->first();
        if (!$conversation) $conversation = $request->user()->conversations()->create(['title' => str($validated['message'])->limit(40)]);
        Message::create(['conversation_id' => $conversation->id, 'role' => 'user', 'content' => $validated['message']]);
        $history = $conversation->messages()->latest()->limit(30)->get()->reverse()->map(fn ($m) => ['role' => $m->role === 'assistant' ? 'assistant' : 'user', 'content' => $m->content])->values()->all();
        $result = app(AiRouter::class)->chat($history);
        $reply = $result['text'] ?: ($result['error'] ?? 'The assistant is unavailable.');
        $message = Message::create(['conversation_id' => $conversation->id, 'role' => 'assistant', 'content' => $reply, 'provider' => $result['provider']]);
        return response()->json(['conversation_id' => $conversation->id, 'reply' => $reply, 'provider' => $result['provider'], 'message_id' => $message->id]);
    }

    public function show(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $conversations = $request->user()->conversations()->latest()->get();
        return view('app.home', compact('conversations', 'conversation'));
    }

    public function update(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $conversation->update(['title' => $request->validate(['title' => ['required', 'string', 'max:80']])['title']]);
        return back();
    }

    public function destroy(Request $request, Conversation $conversation)
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
        $conversation->delete();
        return redirect()->route('home');
    }
}
