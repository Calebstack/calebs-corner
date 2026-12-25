<?php

namespace App\Http\Controllers;

use App\Models\CalebQuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CalebQuizController extends Controller
{
    /**
     * Questions and options (first option is always the correct answer on the server).
     * Correct answers are NEVER sent to the browser.
     */
    private const QUESTIONS = [
        [
            'id' => 'a',
            'question' => "What is Caleb's nickname?",
            'options' => ['KABAABC', 'KABAAB', 'KABBAC', 'KAABAC'],
        ],
        [
            'id' => 'b',
            'question' => 'What did he study?',
            'options' => ['Computer Science', 'Software Engineering', 'Information Technology', 'Cyber Security'],
        ],
        [
            'id' => 'c',
            'question' => 'Where does he live?',
            'options' => ['Camp (Redemption City)', 'Mowe', 'Ibafo', 'Sagamu'],
        ],
        [
            'id' => 'd',
            'question' => 'Which game is he best at?',
            'options' => ['Clash Royale', 'Clash of Clans', 'Brawl Stars', 'FC Mobile'],
        ],
        [
            'id' => 'e',
            'question' => 'What was the name of his last pet?',
            'options' => ['Marshmallow', 'Alex', 'Felix', 'Bruno'],
        ],
        [
            'id' => 'f',
            'question' => 'What powers Caleb?',
            'options' => ['Coffee', 'Garri', 'Energy drinks', 'Sleep'],
        ],
        [
            'id' => 'g',
            'question' => "Who is Caleb's current boss?",
            'options' => ['Himself', 'A man in Germany', 'His Clash Royale clan leader', 'Santa'],
        ],
    ];

    public function state(Request $request): JsonResponse
    {
        $deviceToken = trim((string) $request->query('device_token', ''));
        $winnerClaimed = CalebQuizAttempt::where('is_winner', true)->exists();
        $alreadyAttempted = $deviceToken !== ''
            && CalebQuizAttempt::where('device_token', $deviceToken)->exists();

        $questions = array_map(function (array $q) {
            $opts = $q['options'];
            shuffle($opts);

            return [
                'id' => $q['id'],
                'question' => $q['question'],
                'options' => $opts,
            ];
        }, self::QUESTIONS);

        return response()->json([
            'winner_claimed' => $winnerClaimed,
            'already_attempted' => $alreadyAttempted,
            'questions' => $questions,
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:60'],
            'snap_username' => ['required', 'string', 'min:1', 'max:60'],
            'device_token' => ['required', 'string', 'min:8', 'max:64'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:3600'],
            'answers' => ['required', 'array', 'size:7'],
            'answers.*' => ['required', 'string', 'max:100'],
        ]);

        $snap = mb_strtolower(ltrim(trim($validated['snap_username']), '@'));
        $deviceToken = trim($validated['device_token']);

        if (CalebQuizAttempt::where('snap_username', $snap)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This Snap username has already used its one attempt.',
            ], 422);
        }

        if (CalebQuizAttempt::where('device_token', $deviceToken)->exists()) {
            return response()->json([
                'ok' => false,
                'message' => 'This device has already used its one attempt.',
            ], 422);
        }

        $score = 0;
        foreach (self::QUESTIONS as $idx => $q) {
            $submitted = $validated['answers'][$idx] ?? ($validated['answers'][$q['id']] ?? '');
            if ($submitted === $q['options'][0]) {
                $score++;
            }
        }

        $result = DB::transaction(function () use ($validated, $snap, $deviceToken, $score) {
            $winnerExists = CalebQuizAttempt::where('is_winner', true)->lockForUpdate()->exists();
            $isWinner = $score === count(self::QUESTIONS) && ! $winnerExists;

            $attempt = CalebQuizAttempt::create([
                'name' => trim($validated['name']),
                'snap_username' => $snap,
                'device_token' => $deviceToken,
                'score' => $score,
                'is_winner' => $isWinner,
                'duration_seconds' => (int) ($validated['duration_seconds'] ?? 0),
            ]);

            return [
                'attempt' => $attempt,
                'winner_claimed' => $winnerExists || $isWinner,
            ];
        });

        return response()->json([
            'ok' => true,
            'score' => $score,
            'total' => count(self::QUESTIONS),
            'is_winner' => $result['attempt']->is_winner,
            'winner_claimed' => $result['winner_claimed'],
        ], 201);
    }
}
