<?php

namespace App\Http\Controllers;

use App\Models\AiProviderState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $accounts = $request->user()->connectedEmails()->latest()->get();
        $providers = collect(config('ai.order'))->map(fn ($provider) => (object) ['provider' => $provider, 'state' => AiProviderState::find($provider)]);
        return view('app.settings.index', compact('accounts', 'providers'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $request->user()->update(['password' => Hash::make($data['password'])]);
        return back()->with('success', 'Password changed.');
    }

    public function signature(Request $request)
    {
        $data = $request->validate([
            'email_signature_html' => ['nullable', 'string', 'max:30000'],
        ]);

        $signature = trim((string) ($data['email_signature_html'] ?? ''));

        $request->user()->update([
            'email_signature_html' => $signature !== '' ? $signature : null,
        ]);

        return back()->with('success', 'Email signature saved.');
    }
}
