@extends('admin.layouts.app')

@section('title', 'Proctoring Report')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-1">Proctoring Report</h1>
            <p class="text-muted mb-0">Attempt-level camera/focus/tab events and policy actions.</p>
        </div>
    </div>

    <div class="sa-panel">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="number" name="exam_id" value="{{ request('exam_id') }}" class="form-control" placeholder="Exam ID">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach (['active', 'submitted', 'expired', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Attempt</th>
                        <th>Student</th>
                        <th>Exam</th>
                        <th>Status</th>
                        <th>Violations</th>
                        <th>Events</th>
                        <th>Camera / Mic</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attempts as $attempt)
                        <tr>
                            <td>#{{ $attempt->id }} <span class="text-muted">(#{{ $attempt->attempt_no }})</span></td>
                            <td>
                                <div>{{ $attempt->user?->name }}</div>
                                <div class="small text-muted">{{ $attempt->user?->email }}</div>
                            </td>
                            <td>{{ $attempt->exam?->name }}</td>
                            <td><span class="badge text-bg-light">{{ $attempt->status }}</span></td>
                            <td>{{ $attempt->violations_count }}</td>
                            <td>{{ $attempt->proctoring_events_count }}</td>
                            <td class="small">
                                {{ $attempt->proctoringSession?->camera_status ?? '—' }}
                                /
                                {{ $attempt->proctoringSession?->microphone_status ?? '—' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.proctoring.show', $attempt) }}" class="btn btn-sm btn-outline-primary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-muted text-center py-4">No attempts found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $attempts->links() }}
    </div>
@endsection
