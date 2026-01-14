<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContestController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'access_level' => ['required', Rule::in(['vip', 'normal'])],
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'prize' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(['draft', 'active', 'ended'])],
        ]);

        $contest = Contest::create([
            ...$request->only([
                'name',
                'description',
                'access_level',
                'start_at',
                'end_at',
                'prize',
                'status',
            ]),
            'created_by' => $request->user()->id,
        ]);

        return response()->json($contest, 201);
    }

    public function index(Request $request)
    {
        $query = Contest::where('status', 'active')
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now());

        // Guest
        if (!$request->user()) {
            $query->where('access_level', 'normal');
        }

        if ($request->user()) {
            // Normal signed-in user
            if ($request->user()->role === User::ROLE_SIGNED_IN) {
                $query->where('access_level', 'normal');
            }

            // VIP and admin see all active contests
            if (in_array($request->user()->role, [User::ROLE_VIP, User::ROLE_ADMIN], true)) {
            }
        }

        return response()->json(
            $query->orderBy('start_at')->get()
        );
    }

    public function show(Request $request, Contest $contest)
    {
        if ($contest->status !== 'active' || $contest->start_at > now() || $contest->end_at < now()) {
            return response()->json(['message' => 'Contest not available'], 404);
        }

        $user = $request->user();

        if ($contest->access_level === 'vip') {
            if (!$user || !in_array($user->role, [User::ROLE_VIP, User::ROLE_ADMIN], true)) {
                return response()->json(['message' => 'Forbidden'], 403);
            }
        }

        $contest->load(['questions.options' => function ($query) {
            $query->orderBy('sort_order');
        }]);

        return response()->json($contest);
    }
}
