<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestQuestion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContestPlayController extends Controller
{
    public function show(Request $request, Contest $contest)
    {
        $user = $request->user();

        $access = $this->canParticipate($user, $contest);
        $viewOnly = !$access['canPlay'];

        $contest->load(['questions.options' => function ($query) {
            $query->orderBy('sort_order');
        }]);

        $participant = ContestParticipant::firstOrNew([
            'contest_id' => $contest->id,
            'user_id' => $user->id,
        ]);

        if (!$participant->exists && $access['canPlay']) {
            $participant->started_at = now();
            $participant->status = 'in-progress';
            $participant->score = 0;
            $participant->save();
        }

        return view('contest.show', [
            'contest' => $contest,
            'participant' => $participant->exists ? $participant : null,
            'viewOnly' => $viewOnly,
            'message' => $access['message'],
        ]);
    }

    public function submit(Request $request, Contest $contest)
    {
        $user = $request->user();
        $access = $this->canParticipate($user, $contest);

        if (!$access['canPlay']) {
            return back()->withErrors(['access' => $access['message'] ?? 'Not allowed']);
        }

        $data = $request->validate([
            'answers' => ['required', 'array', 'min:1'],
            'answers.*.question_id' => [
                'required',
                'integer',
                Rule::exists('contest_questions', 'id')->where('contest_id', $contest->id),
            ],
            'answers.*.option_ids' => ['required', 'array', 'min:1'],
            'answers.*.option_ids.*' => ['integer'],
        ]);

        $participant = ContestParticipant::firstOrCreate(
            ['contest_id' => $contest->id, 'user_id' => $user->id],
            ['started_at' => now()]
        );

        if ($participant->status === 'submitted') {
            return back()->with('status', 'Already submitted.');
        }

        $questions = ContestQuestion::where('contest_id', $contest->id)
            ->with('options')
            ->get()
            ->keyBy('id');

        $answersPayload = collect($data['answers'])->keyBy('question_id');
        $score = 0;

        DB::transaction(function () use ($participant, $questions, $answersPayload, &$score) {
            $participant->answers()->delete();

            foreach ($questions as $questionId => $question) {
                $provided = $answersPayload->get($questionId);
                if (!$provided) {
                    continue;
                }

                $selectedOptionIds = collect($provided['option_ids'])->unique()->values();
                $validOptionIds = $question->options->pluck('id');
                if ($selectedOptionIds->diff($validOptionIds)->isNotEmpty()) {
                    continue;
                }

                if ($this->isCorrectAnswer($question, $selectedOptionIds)) {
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

        return redirect()->route('dashboard')->with('status', 'Submitted! Score: '.$score);
    }

    protected function canParticipate(User $user, Contest $contest): array
    {
        $now = now();
        if ($contest->status !== 'active' || $contest->start_at > $now || $contest->end_at < $now) {
            return ['canPlay' => false, 'message' => 'Contest not active.'];
        }

        if ($user->isAdmin()) {
            return ['canPlay' => false, 'message' => 'Admins can view contests but cannot submit answers.'];
        }

        if ($contest->access_level === 'vip') {
            if (!$user->isVip() && !$user->isAdmin()) {
                return ['canPlay' => false, 'message' => 'VIP-only contest.'];
            }
        } else { // normal
            if ($user->role === User::ROLE_GUEST) {
                return ['canPlay' => false, 'message' => 'Guests cannot submit answers.'];
            }
        }

        return ['canPlay' => true, 'message' => null];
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
}
