<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestQuestion;
use App\Models\ParticipantAnswer;
use App\Models\QuestionOption;
use App\Models\User;
use App\Models\WonPrize;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContestParticipationController extends Controller
{
    public function start(Request $request, Contest $contest)
    {
        $user = $request->user();

        if (!$this->canAccessContest($user, $contest)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!$this->isContestOpen($contest)) {
            return response()->json(['message' => 'Contest not active'], 400);
        }

        $participant = ContestParticipant::firstOrCreate(
            ['contest_id' => $contest->id, 'user_id' => $user->id],
            ['started_at' => now()]
        );

        if (!$participant->started_at) {
            $participant->update(['started_at' => now()]);
        }

        $contest->load(['questions.options' => function ($query) {
            $query->orderBy('sort_order');
        }]);

        return response()->json([
            'contest' => $contest,
            'participant' => $participant,
        ]);
    }

    public function submit(Request $request, Contest $contest)
    {
        $user = $request->user();

        if (!$this->canAccessContest($user, $contest)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!$this->isContestOpen($contest)) {
            return response()->json(['message' => 'Contest not active'], 400);
        }

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => [
                'required',
                'integer',
                Rule::exists('contest_questions', 'id')->where('contest_id', $contest->id),
            ],
            'answers.*.option_ids' => ['required', 'array', 'min:1'],
            'answers.*.option_ids.*' => ['integer', Rule::exists('question_options', 'id')],
        ]);

        $participant = ContestParticipant::firstOrCreate(
            ['contest_id' => $contest->id, 'user_id' => $user->id],
            ['started_at' => now()]
        );

        if ($participant->status === 'submitted') {
            return response()->json(['message' => 'Contest already submitted'], 422);
        }

        $questions = ContestQuestion::where('contest_id', $contest->id)
            ->with('options')
            ->get()
            ->keyBy('id');

        $answersPayload = collect($data['answers'])
            ->keyBy('question_id');

        $score = 0;

        DB::transaction(function () use ($participant, $questions, $answersPayload, &$score) {
            // Clear previous answers if any
            $participant->answers()->delete();

            foreach ($questions as $questionId => $question) {
                $provided = $answersPayload->get($questionId);

                if (!$provided) {
                    continue;
                }

                $selectedOptionIds = collect($provided['option_ids'])->unique()->values();

                // Validate options belong to question
                $validOptionIds = $question->options->pluck('id');
                if ($selectedOptionIds->diff($validOptionIds)->isNotEmpty()) {
                    continue;
                }

                $isCorrect = $this->isCorrectAnswer($question, $selectedOptionIds);
                if ($isCorrect) {
                    $score += $question->points;
                }

                $participant->answers()->createMany(
                    $selectedOptionIds->map(fn ($id) => [
                        'contest_question_id' => $questionId,
                        'question_option_id' => $id,
                        'is_selected' => true,
                    ])->all()
                );
            }

            $participant->update([
                'submitted_at' => now(),
                'status' => 'submitted',
                'score' => $score,
            ]);
        });

        return response()->json([
            'message' => 'Submitted',
            'score' => $score,
        ], 200);
    }

    public function leaderboard(Request $request, Contest $contest)
    {
        $user = $request->user();

        if (!$this->canAccessContest($user, $contest)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $participants = ContestParticipant::with('user')
            ->where('contest_id', $contest->id)
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'user' => [
                    'id' => $p->user->id,
                    'name' => $p->user->name,
                    'role' => $p->user->role,
                ],
                'score' => $p->score,
                'submitted_at' => $p->submitted_at,
                'status' => $p->status,
            ]);

        $this->ensurePrizeAwarded($contest);

        return response()->json([
            'contest' => [
                'id' => $contest->id,
                'name' => $contest->name,
            ],
            'leaderboard' => $participants,
        ]);
    }

    public function myContests(Request $request)
    {
        $user = $request->user();

        $participations = ContestParticipant::with('contest')
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($p) {
                return [
                    'contest' => [
                        'id' => $p->contest->id,
                        'name' => $p->contest->name,
                        'access_level' => $p->contest->access_level,
                        'status' => $p->contest->status,
                        'start_at' => $p->contest->start_at,
                        'end_at' => $p->contest->end_at,
                    ],
                    'score' => $p->score,
                    'status' => $p->status,
                    'submitted_at' => $p->submitted_at,
                    'started_at' => $p->started_at,
                ];
            });

        return response()->json($participations);
    }

    public function myPrizes(Request $request)
    {
        $user = $request->user();
        $prizes = $user->prizes()->with('contest')->get()->map(function ($prize) {
            return [
                'contest' => [
                    'id' => $prize->contest->id,
                    'name' => $prize->contest->name,
                ],
                'prize' => $prize->prize,
                'awarded_at' => $prize->awarded_at,
            ];
        });

        return response()->json($prizes);
    }

    protected function canAccessContest(?User $user, Contest $contest): bool
    {
        if (!$user) {
            return false;
        }

        if ($contest->access_level === 'vip') {
            return $user->isVip() || $user->isAdmin();
        }

        // normal contest
        return $user->isVip() || $user->isAdmin() || $user->isSignedIn();
    }

    protected function isContestOpen(Contest $contest): bool
    {
        $now = now();
        if ($contest->status !== 'active') {
            return false;
        }

        return $contest->start_at <= $now && $contest->end_at >= $now;
    }

    protected function isCorrectAnswer(ContestQuestion $question, $selectedOptionIds): bool
    {
        $correctOptionIds = $question->options
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
        $selected = collect($selectedOptionIds)
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($question->type === 'multi') {
            return $selected->sort()->values()->toArray() === $correctOptionIds->sort()->values()->toArray();
        }

        if ($selected->count() !== 1) {
            return false;
        }

        return $correctOptionIds->contains($selected->first());
    }

    protected function ensurePrizeAwarded(Contest $contest): void
    {
        $now = now();
        $contestIsOver = $contest->status === 'ended' || $contest->end_at < $now;

        if (!$contestIsOver) {
            return;
        }

        $hasPrize = WonPrize::where('contest_id', $contest->id)->exists();
        if ($hasPrize) {
            return;
        }

        $top = ContestParticipant::with('user')
            ->where('contest_id', $contest->id)
            ->where('status', 'submitted')
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->first();

        if (!$top || $top->score <= 0) {
            return;
        }

        WonPrize::create([
            'user_id' => $top->user_id,
            'contest_id' => $contest->id,
            'prize' => $contest->prize ?? 'Winner Prize',
            'awarded_at' => now(),
        ]);
    }
}
