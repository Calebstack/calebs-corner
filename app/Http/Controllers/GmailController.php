<?php

namespace App\Http\Controllers;

use App\Models\ConnectedEmail;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class GmailController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->scopes([
                'openid',
                'email',
                'profile',
                'https://www.googleapis.com/auth/gmail.readonly',
                'https://www.googleapis.com/auth/gmail.send',
            ])
            ->with(['access_type' => 'offline', 'prompt' => 'consent'])
            ->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect()->route('settings.index')->with('error', 'Google sign-in failed: '.$e->getMessage());
        }

        $existing = ConnectedEmail::where('user_id', $request->user()->id)
            ->where('email', $google->getEmail())
            ->first();

        $account = ConnectedEmail::updateOrCreate(
            ['user_id' => $request->user()->id, 'email' => $google->getEmail()],
            [
                'name' => $google->getName(),
                'avatar_url' => $google->getAvatar(),
                'access_token' => $google->token,
                'refresh_token' => $google->refreshToken ?: $existing?->refresh_token,
                'token_expires_at' => now()->addSeconds((int) ($google->expiresIn ?? 3600)),
                'is_active' => $existing ? $existing->is_active : ! $request->user()->connectedEmails()->exists(),
                'needs_reconnect' => false,
            ]
        );

        return redirect()->route('settings.index')->with('success', "Connected {$account->email}");
    }

    public function activate(Request $request, ConnectedEmail $connectedEmail)
    {
        abort_unless($connectedEmail->user_id === $request->user()->id, 403);
        $request->user()->connectedEmails()->update(['is_active' => false]);
        $connectedEmail->update(['is_active' => true]);

        return back()->with('success', "Switched active Gmail account to {$connectedEmail->email}.");
    }

    public function destroy(Request $request, ConnectedEmail $connectedEmail)
    {
        abort_unless($connectedEmail->user_id === $request->user()->id, 403);
        $wasActive = $connectedEmail->is_active;
        $email = $connectedEmail->email;
        $connectedEmail->delete();

        if ($wasActive) {
            $next = $request->user()->connectedEmails()->latest()->first();
            $next?->update(['is_active' => true]);
        }

        return back()->with('success', "Disconnected {$email}.");
    }
}
