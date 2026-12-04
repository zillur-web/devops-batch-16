@extends('admin.layouts.app')

@section('title', 'Proctoring Attempt #'.$attempt->id)

@section('content')
    <div class="mb-3">
        <a href="{{ route('admin.proctoring.index') }}" class="small text-decoration-none">← Back to report</a>
        <h1 class="h4 mt-2 mb-1">Attempt #{{ $attempt->id }}</h1>
        <p class="text-muted mb-0">
            {{ $attempt->user?->name }} · {{ $attempt->exam?->name }} ·
            status <strong>{{ $attempt->status }}</strong>
            @if ($attempt->submission_reason)
                ({{ $attempt->submission_reason }})
            @endif
        </p>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="sa-panel">
                <h2 class="h6">Session</h2>
                @if ($attempt->proctoringSession)
                    <ul class="mb-0 small">
                        <li>Camera: {{ $attempt->proctoringSession->camera_status }}</li>
                        <li>Microphone: {{ $attempt->proctoringSession->microphone_status }}</li>
                        <li>Fullscreen: {{ $attempt->proctoringSession->fullscreen_active ? 'yes' : 'no' }}</li>
                        <li>Preflight: {{ $attempt->proctoringSession->preflight_passed ? 'passed' : 'pending' }}</li>
                        <li>Started: {{ $attempt->proctoringSession->started_at }}</li>
                    </ul>
                @else
                    <p class="text-muted mb-0">No proctoring session.</p>
                @endif
            </div>
            <div class="sa-panel mt-3">
                <h2 class="h6">Policy</h2>
                <ul class="mb-0 small">
                    <li>Policy: {{ $attempt->exam?->rules?->violation_policy }}</li>
                    <li>Max violations: {{ $attempt->exam?->rules?->max_violations }}</li>
                    <li>Focus grace: {{ $attempt->exam?->rules?->focus_loss_grace_seconds }}s</li>
                    <li>Require camera: {{ $attempt->exam?->rules?->require_camera ? 'yes' : 'no' }}</li>
                    <li>Require mic: {{ $attempt->exam?->rules?->require_microphone ? 'yes' : 'no' }}</li>
                    <li>Require fullscreen: {{ $attempt->exam?->rules?->require_fullscreen ? 'yes' : 'no' }}</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="sa-panel">
                <h2 class="h6">Violations ({{ $attempt->violations->count() }})</h2>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Type</th>
                                <th>Severity</th>
                                <th>Action</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($attempt->violations as $v)
                                <tr>
                                    <td>{{ $v->count_index }}</td>
                                    <td>{{ $v->violation_type }}</td>
                                    <td>{{ $v->severity }}</td>
                                    <td>{{ $v->action_taken }}</td>
                                    <td class="small">{{ $v->created_at }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">No counted violations.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="sa-panel mt-3">
                <h2 class="h6">Event log ({{ $attempt->proctoringEvents->count() }})</h2>
                <div class="table-responsive" style="max-height: 420px; overflow:auto;">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Violation?</th>
                                <th>Action</th>
                                <th>Details</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($attempt->proctoringEvents as $event)
                                <tr>
                                    <td>{{ $event->event_type }}</td>
                                    <td>{{ $event->is_violation ? 'yes' : 'no' }}</td>
                                    <td>{{ $event->action_taken }}</td>
                                    <td class="small"><code>{{ json_encode($event->details) }}</code></td>
                                    <td class="small">{{ $event->created_at }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted">No events yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
