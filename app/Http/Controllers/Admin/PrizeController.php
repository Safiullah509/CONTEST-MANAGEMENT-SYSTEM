<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\WonPrize;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrizeController extends Controller
{
    public function index()
    {
        $contests = Contest::orderByDesc('end_at')->get();
        $awards = WonPrize::with(['user', 'contest'])->orderByDesc('awarded_at')->get();

        return view('admin.prizes', compact('contests', 'awards'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'contest_id' => ['required', Rule::exists('contests', 'id')],
            'user_id' => ['required', Rule::exists('users', 'id')],
            'prize' => ['required', 'string', 'max:255'],
        ]);

        WonPrize::updateOrCreate(
            ['contest_id' => $data['contest_id'], 'user_id' => $data['user_id']],
            ['prize' => $data['prize'], 'awarded_at' => now()]
        );

        return redirect()->back()->with('status', 'Prize awarded.');
    }

    public function participants(Contest $contest)
    {
        $participants = ContestParticipant::with('user')
            ->where('contest_id', $contest->id)
            ->where('status', 'submitted')
            ->orderByDesc('score')
            ->orderBy('submitted_at')
            ->get();

        return response()->json($participants);
    }
}
