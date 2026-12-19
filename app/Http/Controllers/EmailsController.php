<?php

namespace App\Http\Controllers;

use App\Models\PendingAction;
use App\Services\GmailService;
use Illuminate\Http\Request;

class EmailsController extends Controller
{
    public function index(Request $request, GmailService $gmail)
    {
        $activeAccount = $gmail->getActiveAccount($request->user());
        $query = trim((string) $request->query('q', ''));
        $messages = [];
        $selected = null;
        $error = null;

        if ($activeAccount && ! $activeAccount->needs_reconnect) {
            try {
                if ($request->filled('message')) {
                    $selected = $gmail->getMessage($activeAccount, (string) $request->query('message'));
                }
                $messages = $gmail->searchMessages($activeAccount, $query, 15);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $pendingEmailActions = PendingAction::whereIn('type', ['send_email', 'send_followup', 'draft_reply'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('app.emails.index', compact('activeAccount', 'messages', 'selected', 'query', 'error', 'pendingEmailActions'));
    }

    public function draft(Request $request, GmailService $gmail)
    {
        $data = $request->validate([
            'to' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'thread_id' => ['nullable', 'string', 'max:255'],
            'in_reply_to' => ['nullable', 'string', 'max:255'],
        ]);

        $account = $gmail->getActiveAccount($request->user());
        if (! $account) {
            return back()->with('error', 'Connect a Gmail account in Settings first.');
        }

        try {
            $gmail->createDraft(
                $account,
                $data['to'],
                $data['subject'],
                $data['body'],
                $data['thread_id'] ?? null,
                $data['in_reply_to'] ?? null
            );

            return back()->with('success', "Draft saved in {$account->email}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not create draft: '.$e->getMessage());
        }
    }

    public function queueSend(Request $request)
    {
        $data = $request->validate([
            'to' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'thread_id' => ['nullable', 'string', 'max:255'],
            'in_reply_to' => ['nullable', 'string', 'max:255'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'job_listing_id' => ['nullable', 'integer', 'exists:job_listings,id'],
        ]);

        PendingAction::create([
            'type' => 'send_email',
            'payload' => $data,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Email queued for approval. Review and click Approve to send.');
    }
}
