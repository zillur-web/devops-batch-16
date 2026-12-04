@extends('admin.layouts.app')

@section('title', 'Payment '.$payment->reference)

@section('content')
<a href="{{ route('admin.payments.index') }}" class="small text-decoration-none">← Back</a>
<h1 class="h4 mt-2">{{ $payment->reference }}</h1>

<div class="row g-3 mt-1">
    <div class="col-lg-4">
        <div class="sa-panel">
            <h2 class="h6">Summary</h2>
            <ul class="small mb-0">
                <li>Student: {{ $payment->user?->name }} ({{ $payment->user?->email }})</li>
                <li>Package: {{ $payment->package?->name }}</li>
                <li>Amount: {{ number_format($payment->amount, 2) }} {{ $payment->currency }}</li>
                <li>Gateway: {{ $payment->gateway }}</li>
                <li>Status: {{ $payment->status }}</li>
                <li>Gateway txn: {{ $payment->gateway_transaction_id ?: '—' }}</li>
                <li>Paid at: {{ $payment->paid_at ?: '—' }}</li>
                <li>Purchase: {{ $payment->purchase?->status ?: '—' }}
                    @if($payment->purchase?->ends_at)
                        (ends {{ $payment->purchase->ends_at }})
                    @endif
                </li>
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="sa-panel">
            <h2 class="h6">Logs</h2>
            <div class="table-responsive" style="max-height:480px;overflow:auto;">
                <table class="table table-sm">
                    <thead>
                    <tr><th>Event</th><th>Dir</th><th>Payload</th><th>When</th></tr>
                    </thead>
                    <tbody>
                    @forelse($payment->logs as $log)
                        <tr>
                            <td>{{ $log->event }}</td>
                            <td>{{ $log->direction }}</td>
                            <td class="small"><code>{{ json_encode($log->payload) }}</code></td>
                            <td class="small">{{ $log->created_at }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No logs.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
