<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
                <div class="text-uppercase text-success small fw-semibold">Contest</div>
                <h1 class="h3 mb-1">Leaderboard</h1>
            </div>
            @if(auth()->user()?->role === 'admin')
                <a href="{{ route('admin.prizes.index') }}" class="btn btn-sm btn-success">Award prizes</a>
            @endif
        </div>
    </x-slot>

    <div class="bg-light py-4">
        <div class="container-xxl">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Role</div>
                            <div class="h5 mb-0 badge text-bg-dark">{{ strtoupper(auth()->user()->role) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Contests Played</div>
                            <div class="h5 mb-0">{{ $myParticipations->count() }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Prizes Won</div>
                            <div class="h5 mb-0">{{ $myPrizes->count() }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="text-muted small">Active Contests</div>
                            <div class="h5 mb-0">{{ $activeContests->count() }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white d-flex align-items-center justify-content-between">
                            <div>
                                <h2 class="h5 mb-1">Contests</h2>
                                <div class="text-muted small">click Open to view contest and submit.</div>
                            </div>
                            <span class="badge text-bg-success">Total contests: {{ $activeContests->count() }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Access</th>
                                        <th>Start Date</th>
                                        <th>End Date</th>
                                        <th>Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($activeContests as $contest)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $contest->name }}</div>
                                                <div class="text-muted small">{{ $contest->description }}</div>
                                            </td>
                                            <td>
                                                <span class="badge {{ $contest->access_level === 'vip' ? 'text-bg-warning' : 'text-bg-info' }}">
                                                    {{ strtoupper($contest->access_level) }}
                                                </span>
                                            </td>
                                            <td class="text-muted">{{ $contest->start_at ?? 0 }}</td>
                                            <td class="text-muted">{{ $contest->end_at ?? 0 }}</td>
                                            <td class="text-muted">{{ $contest->submitted_count ?? 0 }}</td>
                                            <td>
                                                <a href="{{ route('contests.show', $contest) }}" class="btn btn-sm btn-primary">Open</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">No active contests.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-1">
                <div class="col-lg-12">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white">
                            <h2 class="h5 mb-1">Leaderboard</h2>
                        </div>
                        <div class="card-body p-0">
                            @php
                                $leaderboardsCollection = collect($leaderboards);
                                $vipLeaderboards = $leaderboardsCollection->filter(function ($entries) {
                                    $contest = $entries->first()->contest ?? null;
                                    return $contest?->access_level === 'vip';
                                });
                                $normalLeaderboards = $leaderboardsCollection->filter(function ($entries) {
                                    $contest = $entries->first()->contest ?? null;
                                    return $contest?->access_level !== 'vip';
                                });
                            @endphp
                            <div class="row g-0">
                                <div class="col-lg-6 border-end">
                                    <div class="p-4 border-bottom">
                                        <div class="text-muted small text-uppercase fw-semibold">VIP Contests</div>
                                    </div>
                                    @forelse($vipLeaderboards as $contestId => $entries)
                                        @php $contest = $entries->first()->contest ?? null; @endphp
                                        <div class="px-4 pb-4 border-bottom">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div>
                                                    <div class="text-muted small">VIP</div>
                                                    <div class="fw-semibold">{{ $contest?->name }}</div>
                                                </div>
                                                <span class="badge text-bg-light">{{ $entries->count() }} entries</span>
                                            </div>
                                            <div class="list-group list-group-flush">
                                                @foreach($entries->take(5) as $idx => $entry)
                                                    <div class="list-group-item d-flex align-items-center justify-content-between {{ $idx === 0 ? 'list-group-item-success' : '' }}">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <span class="badge text-bg-secondary">#{{ $idx + 1 }}</span>
                                                            <div>
                                                                <div class="fw-semibold">{{ $entry->user->name }}</div>
                                                                <div class="text-muted small">{{ $entry->user->role }}</div>
                                                            </div>
                                                        </div>
                                                        <div class="text-end">
                                                            <div class="fw-semibold">{{ $entry->score }} pts</div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-4 text-center text-muted">No VIP leaderboard entries yet.</div>
                                    @endforelse
                                </div>
                                <div class="col-lg-6">
                                    <div class="p-4 border-bottom">
                                        <div class="text-muted small text-uppercase fw-semibold">Normal Contests</div>
                                    </div>
                                    @forelse($normalLeaderboards as $contestId => $entries)
                                        @php $contest = $entries->first()->contest ?? null; @endphp
                                        <div class="px-4 pb-4 border-bottom">
                                            <div class="d-flex align-items-center justify-content-between mb-3">
                                                <div>
                                                    <div class="text-muted small">Normal</div>
                                                    <div class="fw-semibold">{{ $contest?->name }}</div>
                                                </div>
                                                <span class="badge text-bg-light">{{ $entries->count() }} entries</span>
                                            </div>
                                            <div class="list-group list-group-flush">
                                                @foreach($entries->take(5) as $idx => $entry)
                                                    <div class="list-group-item d-flex align-items-center justify-content-between {{ $idx === 0 ? 'list-group-item-success' : '' }}">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <span class="badge text-bg-secondary">#{{ $idx + 1 }}</span>
                                                            <div>
                                                                <div class="fw-semibold">{{ $entry->user->name }}</div>
                                                                <div class="text-muted small">{{ $entry->user->role }}</div>
                                                            </div>
                                                        </div>
                                                        <div class="text-end">
                                                            <div class="fw-semibold">{{ $entry->score }} pts</div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-4 text-center text-muted">No normal leaderboard entries yet.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if(in_array(auth()->user()?->role, [\App\Models\User::ROLE_VIP, \App\Models\User::ROLE_SIGNED_IN], true))
                <div class="card border-0 shadow-sm mt-4">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-1">My List of Prizes Won</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Contest</th>
                                    <th>Prize</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($myPrizes as $prize)
                                    <tr>
                                        <td class="fw-semibold">{{ $prize->contest->name }}</td>
                                        <td><span class="badge text-bg-info">{{ $prize->prize }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">No prizes awarded yet</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
            
            @if(in_array(auth()->user()?->role, [\App\Models\User::ROLE_ADMIN], true))
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-1">List of All Awarded Prizes</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Contest</th>
                                <th>User</th>
                                <th>Prize</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($awardPrizes as $award)
                                <tr>
                                    <td class="fw-semibold">{{ $award->contest->name }}</td>
                                    <td>{{ $award->user->name }}</td>
                                    <td><span class="badge text-bg-info">{{ $award->prize }}</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No prizes awarded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
