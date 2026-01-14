<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\User;
use App\Models\WonPrize;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $visibleQuery = Contest::withCount([
            'participants as submitted_count' => function ($q) {
                $q->where('status', 'submitted');
            },
        ])
            ->where('status', 'active')
            ->where('start_at', '<=', now());

        if ($user->role === User::ROLE_SIGNED_IN) {
            $visibleQuery->where('access_level', 'normal');
        } elseif ($user->role === User::ROLE_GUEST) {
            // Guests should not see any active contests
            $visibleQuery->whereRaw('1 = 0');
        }

        $activeContests = $visibleQuery
            ->orderBy('start_at')
            ->get();

        $endedQuery = Contest::with(['prizes', 'participants'])
            ->where(function ($q) {
                $q->where('status', 'ended')
                    ->orWhere('end_at', '<', now());
            });

        if ($user->role === User::ROLE_SIGNED_IN || $user->role === User::ROLE_GUEST) {
            $endedQuery->where('access_level', 'normal');
        }

        $endedContests = $endedQuery
            ->orderByDesc('end_at')
            ->take(5)
            ->get();

        $myParticipations = ContestParticipant::with('contest')
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->get();

        $myPrizes = $user->prizes()->with('contest')->get();

        $awardQuery = WonPrize::with(['user', 'contest'])->orderByDesc('awarded_at');
        if ($user->role === User::ROLE_SIGNED_IN) {
            $awardQuery->whereHas('contest', function ($q) {
                $q->where('access_level', 'normal');
            });
        }
        $awardPrizes = $awardQuery->get();

        $leaderboards = [];
        $contestIds = $activeContests->pluck('id')->merge($endedContests->pluck('id'))->unique();
        if ($contestIds->isNotEmpty()) {
            $leaderboards = ContestParticipant::with(['user', 'contest'])
                ->whereIn('contest_id', $contestIds)
                ->where('status', 'submitted')
                ->orderByDesc('score')
                ->orderBy('submitted_at')
                ->get()
                ->groupBy('contest_id');
        }

        return view('dashboard', compact(
            'activeContests',
            'endedContests',
            'myParticipations',
            'myPrizes',
            'awardPrizes',
            'leaderboards'
        ));
    }
}
