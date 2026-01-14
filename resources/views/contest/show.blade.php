<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="h3 mb-1">{{ $contest->name }}</h1>
            <p class="text-muted mb-0">{{ $contest->description }}</p>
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

            @if($message)
                <div class="alert alert-warning">
                    {{ $message }}
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div class="text-muted small">
                        <div>Access: {{ strtoupper($contest->access_level) }}</div>
                     </div>
                    @if($participant)
                        <div class="text-md-end">
                            <div class="text-muted small">Status: <span class="fw-semibold text-success">{{ $participant->status }}</span></div>
                            <div class="text-muted small">Score: <span class="fw-semibold text-success">{{ $participant->score }}</span></div>
                        </div>
                    @endif
                </div>

                <div class="card-body">
                    @if($viewOnly)
                        <div class="alert alert-info">Viewing only. Participation not allowed for this role.</div>
                    @elseif(optional($participant)->status === 'submitted')
                        <div class="alert alert-secondary">You already submitted this contest.</div>
                    @endif

                    <form method="POST" action="{{ route('contests.submit', $contest) }}">
                        @csrf

                        @foreach($contest->questions->sortBy('sort_order') as $question)
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-body">
                                    <div class="d-flex align-items-start justify-content-between">
                                        <div>
                                            <div class="text-muted small">Question {{ $loop->iteration }} - {{ strtoupper($question->type) }} - {{ $question->points }} pts</div>
                                            <h3 class="h6 fw-semibold mb-3">{{ $question->question }}</h3>
                                        </div>
                                    </div>
                                    <div>
                                        @php
                                            $inputName = "answers[$loop->index][option_ids][]";
                                            $inputQuestion = "answers[$loop->index][question_id]";
                                        @endphp
                                        <input type="hidden" name="{{ $inputQuestion }}" value="{{ $question->id }}">
                                        @foreach($question->options as $option)
                                            <div class="form-check mb-2">
                                                @if($question->type === 'multi')
                                                    <input
                                                        class="form-check-input"
                                                        type="checkbox"
                                                        name="{{ $inputName }}"
                                                        value="{{ $option->id }}"
                                                        {{ $viewOnly || optional($participant)->status === 'submitted' ? 'disabled' : '' }}
                                                    >
                                                @else
                                                    <input
                                                        class="form-check-input"
                                                        type="radio"
                                                        name="{{ $inputName }}"
                                                        value="{{ $option->id }}"
                                                        {{ $viewOnly || optional($participant)->status === 'submitted' ? 'disabled' : '' }}
                                                    >
                                                @endif
                                                <label class="form-check-label">{{ $option->option_text }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                            <div class="text-muted small">Submitting will lock your answers.</div>
                            <button
                                type="submit"
                                class="btn btn-success"
                                {{ $viewOnly || optional($participant)->status === 'submitted' ? 'disabled' : '' }}
                            >
                                Submit answers
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
