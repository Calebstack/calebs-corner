<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VoiceController extends Controller
{
    public function transcribe(Request $request)
    {
        $request->validate([
            'audio' => ['required', 'file', 'max:25600'],
        ]);

        $config = config('ai.providers.groq', []);
        $apiKey = (string) ($config['api_key'] ?? '');

        if (! ($config['enabled'] ?? false) || $apiKey === '') {
            return response()->json([
                'ok' => false,
                'error' => 'Voice transcription is not configured (Groq API key missing).',
            ], 503);
        }

        $file = $request->file('audio');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
        if (! in_array($ext, ['flac', 'mp3', 'mp4', 'mpeg', 'mpga', 'm4a', 'ogg', 'wav', 'webm'], true)) {
            $ext = 'webm';
        }

        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.groq.com/openai/v1'), '/');
        $model = (string) ($config['whisper_model'] ?? 'whisper-large-v3-turbo');

        try {
            $response = Http::timeout((int) config('ai.timeout_seconds', 30))
                ->withToken($apiKey)
                ->attach('file', file_get_contents($file->getRealPath()), "recording.{$ext}")
                ->post("{$baseUrl}/audio/transcriptions", [
                    'model' => $model,
                    'language' => 'en',
                    'response_format' => 'json',
                ]);

            $response->throw();

            $text = trim((string) $response->json('text', ''));

            return response()->json([
                'ok' => true,
                'text' => $text,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => 'Could not transcribe audio right now. Please try again.',
            ], 502);
        }
    }
}
