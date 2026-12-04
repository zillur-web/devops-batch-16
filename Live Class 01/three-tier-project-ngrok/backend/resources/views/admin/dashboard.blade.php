@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<div class="row g-3">
    @foreach([
        ['Total Students', $stats['total_students']],
        ['Active Students', $stats['active_students']],
        ['Total Questions', $stats['total_questions']],
        ['Total Exams', $stats['total_exams']],
        ['Running Exams', $stats['running_exams']],
        ['Closed Exams', $stats['completed_exams']],
        ['Packages', $stats['total_packages']],
        ['Revenue', '৳'.number_format($stats['total_revenue'], 2)],
        ['Attempts', $stats['total_attempts']],
        ['Pass rate', ($stats['pass_rate'] !== null ? $stats['pass_rate'].'%' : '—')],
    ] as [$label, $value])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card h-100">
                <div class="label">{{ $label }}</div>
                <div class="value" style="font-size:1.25rem;">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between mb-2">
                <strong>Daily registrations</strong>
                <span class="small text-muted">14 days</span>
            </div>
            <canvas id="chartRegistrations" height="140"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between mb-2">
                <strong>Exam participation</strong>
                <span class="small text-muted">14 days</span>
            </div>
            <canvas id="chartParticipation" height="140"></canvas>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between mb-2">
                <strong>Revenue</strong>
                <span class="small text-muted">14 days</span>
            </div>
            <canvas id="chartRevenue" height="140"></canvas>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="stat-card">
            <strong class="d-block mb-2">Result outcomes</strong>
            <canvas id="chartPerformance" height="180"></canvas>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="stat-card">
            <strong class="d-block mb-2">Questions by subject</strong>
            <canvas id="chartSubjects" height="180"></canvas>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong>Recent payments</strong>
                <a href="{{ route('admin.payments.index') }}" class="small">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                    <tr><th>Ref</th><th>Student</th><th>Amount</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    @forelse($recentPayments as $payment)
                        <tr>
                            <td><code class="small">{{ $payment->reference }}</code></td>
                            <td class="small">{{ $payment->user?->name }}</td>
                            <td class="small">{{ number_format($payment->amount, 2) }}</td>
                            <td><span class="badge text-bg-light">{{ $payment->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">No payments yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="stat-card">
            <strong class="d-block mb-2">Recent exam attempts</strong>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                    <tr><th>Student</th><th>Exam</th><th>Status</th><th>Started</th></tr>
                    </thead>
                    <tbody>
                    @forelse($recentAttempts as $attempt)
                        <tr>
                            <td class="small">{{ $attempt->user?->name }}</td>
                            <td class="small">{{ $attempt->exam?->name }}</td>
                            <td><span class="badge text-bg-light">{{ $attempt->status }}</span></td>
                            <td class="small">{{ optional($attempt->started_at)->format('M j, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted small">No attempts yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
const charts = @json($charts);
const accent = '#1f8a70';
const ink = '#0f2a3d';

function lineChart(id, labels, values, color) {
    new Chart(document.getElementById(id), {
        type: 'line',
        data: {
            labels,
            datasets: [{
                data: values,
                borderColor: color,
                backgroundColor: color + '33',
                fill: true,
                tension: 0.35,
                pointRadius: 2,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
}

lineChart('chartRegistrations', charts.registrations.labels, charts.registrations.values, accent);
lineChart('chartParticipation', charts.participation.labels, charts.participation.values, ink);
lineChart('chartRevenue', charts.revenue.labels, charts.revenue.values, '#c47b3c');

new Chart(document.getElementById('chartPerformance'), {
    type: 'doughnut',
    data: {
        labels: charts.performance.labels,
        datasets: [{
            data: charts.performance.values,
            backgroundColor: [accent, '#d9534f'],
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('chartSubjects'), {
    type: 'bar',
    data: {
        labels: charts.subjects.labels,
        datasets: [{
            data: charts.subjects.values,
            backgroundColor: accent,
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>
@endpush
