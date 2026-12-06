<?php

namespace App\Http\Controllers;

use App\Models\GameAnswer;
use App\Models\GameRound;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GameController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Game');
    }

    public function state(Request $request): JsonResponse
    {
        $round = $this->current();
        $token = (string) $request->query('token');
        $mine = $token !== ''
            ? $round->answers()->where('token', $token)->value('fruit')
            : null;

        return response()->json([
            'round' => $round->number,
            'phase' => $round->phase,
            'count' => $round->answers()->count(),
            'isHost' => Auth::guard('web')->check(),
            'mine' => $mine,
            'results' => $round->phase === 'revealed' ? $this->tally($round) : [],
            'history' => $this->history($round),
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fruit' => ['required', 'string', 'max:30'],
            'token' => ['required', 'string', 'max:64'],
        ]);

        $round = $this->current();

        if ($round->phase !== 'open') {
            return response()->json(['message' => 'The round is closed.'], 422);
        }

        $normalized = $this->normalize($data['fruit']);

        if ($normalized === '') {
            return response()->json(['message' => 'Enter a fruit.'], 422);
        }

        GameAnswer::updateOrCreate(
            ['game_round_id' => $round->id, 'token' => $data['token']],
            ['fruit' => trim($data['fruit']), 'normalized' => $normalized],
        );

        return response()->json(['ok' => true]);
    }

    public function reveal(): JsonResponse
    {
        $this->current()->update(['phase' => 'revealed']);

        return response()->json(['ok' => true]);
    }

    public function next(): JsonResponse
    {
        GameRound::create(['number' => $this->current()->number + 1, 'phase' => 'open']);

        return response()->json(['ok' => true]);
    }

    public function reset(): JsonResponse
    {
        GameAnswer::query()->delete();
        GameRound::query()->delete();

        return response()->json(['ok' => true]);
    }

    public function manual(Request $request): JsonResponse
    {
        $data = $request->validate(['lines' => ['required', 'string', 'max:2000']]);
        $round = $this->current();

        foreach (preg_split('/\R/', $data['lines']) as $line) {
            $normalized = $this->normalize($line);

            if ($normalized === '') {
                continue;
            }

            GameAnswer::create([
                'game_round_id' => $round->id,
                'fruit' => Str::limit(trim($line), 30, ''),
                'normalized' => $normalized,
            ]);
        }

        return response()->json(['ok' => true]);
    }

    private function current(): GameRound
    {
        return GameRound::orderByDesc('number')->first()
            ?? GameRound::create(['number' => 1, 'phase' => 'open']);
    }

    private function normalize(string $fruit): string
    {
        return (string) Str::of($fruit)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9 ]/', '')
            ->squish();
    }

    private function tally(GameRound $round): array
    {
        return $round->answers()->get()
            ->groupBy('normalized')
            ->map(fn ($group) => ['fruit' => $group->first()->fruit, 'count' => $group->count()])
            ->sortBy('count')
            ->values()
            ->all();
    }

    private function history(GameRound $current): array
    {
        return GameRound::where('number', '<', $current->number)
            ->orderBy('number')
            ->get()
            ->map(function (GameRound $round) {
                $tally = collect($this->tally($round));
                $top = $tally->sortByDesc('count')->first();

                return [
                    'number' => $round->number,
                    'total' => $tally->sum('count'),
                    'unique' => $tally->where('count', 1)->pluck('fruit')->values()->all(),
                    'top' => $top && $top['count'] > 1 ? $top : null,
                ];
            })
            ->all();
    }
}
