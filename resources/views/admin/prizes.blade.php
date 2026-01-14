<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
            <div>
                <div class="text-uppercase text-success small fw-semibold">Admin</div>
                <h1 class="h3 mb-1">Award Prizes</h1>
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-success btn-sm">Back to dashboard</a>
        </div>
    </x-slot>

    <div class="bg-light py-4">
        <div class="container-lg">
            @if(session('status'))
                <div class="alert alert-success">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    {{ implode(', ', $errors->all()) }}
                </div>
            @endif

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-1">Pick a contest and set the prize label.</h2>
                    <form method="POST" action="{{ route('admin.prizes.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Contest</label>
                                <select name="contest_id" id="contestSelect" class="form-select" required>
                                    <option value="">-- Select contest --</option>
                                    @foreach($contests as $contest)
                                        <option value="{{ $contest->id }}">{{ $contest->name }} ({{ $contest->end_at }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Participant</label>
                                <select name="user_id" id="participantSelect" class="form-select" required>
                                    <option value="">-- Select participant --</option>
                                </select>
                                <div class="form-text">Only submitted participants appear.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Prize</label>
                                <input type="text" name="prize" class="form-control" placeholder="e.g. $100 Gift Card" required>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                            <button class="btn btn-success">Award Prize</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Awarded Prizes</h2>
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
                                @forelse($awards as $award)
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
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const contestSelect = document.getElementById('contestSelect');
                const participantSelect = document.getElementById('participantSelect');

                contestSelect.addEventListener('change', () => {
                    participantSelect.innerHTML = '<option value="">Loading...</option>';
                    if (!contestSelect.value) {
                        participantSelect.innerHTML = '<option value="">-- Select participant --</option>';
                        return;
                    }
                    fetch(`/admin/contests/${contestSelect.value}/participants`)
                        .then(r => r.json())
                        .then(data => {
                            if (!Array.isArray(data) || data.length === 0) {
                                participantSelect.innerHTML = '<option value="">No submitted participants</option>';
                                return;
                            }
                            participantSelect.innerHTML = '<option value="">-- Select participant --</option>';
                            data.forEach(p => {
                                const opt = document.createElement('option');
                                opt.value = p.user.id;
                                opt.textContent = `${p.user.name} - ${p.score} pts`;
                                participantSelect.appendChild(opt);
                            });
                        })
                        .catch(() => {
                            participantSelect.innerHTML = '<option value="">Error loading participants</option>';
                        });
                });
            });
        </script>
    @endpush
</x-app-layout>
