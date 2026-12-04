@extends('admin.layouts.app')

@section('title', 'Payments')
@section('page_title', 'Payments')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h4 mb-1">Payments</h1>
        <p class="text-muted mb-0">Verified revenue only — client status is never trusted.</p>
    </div>
    <div class="sa-panel py-2 px-3 mb-0">
        <div class="small text-muted">Successful revenue</div>
        <div class="fs-5 fw-bold">{{ number_format($revenue, 2) }} BDT</div>
    </div>
</div>

<div class="sa-panel">
    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['pending','initiated','success','failed','cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="gateway" class="form-select">
                <option value="">All gateways</option>
                @foreach(['manual','sslcommerz','bkash','nagad'] as $gw)
                    <option value="{{ $gw }}" @selected(request('gateway') === $gw)>{{ $gw }}</option>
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
                <th>Ref</th>
                <th>Student</th>
                <th>Package</th>
                <th>Amount</th>
                <th>Gateway</th>
                <th>Status</th>
                <th>Paid</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td><code>{{ $payment->reference }}</code></td>
                    <td>
                        <div>{{ $payment->user?->name }}</div>
                        <div class="small text-muted">{{ $payment->user?->email }}</div>
                    </td>
                    <td>{{ $payment->package?->name }}</td>
                    <td>{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</td>
                    <td>{{ $payment->gateway }}</td>
                    <td><span class="badge text-bg-light">{{ $payment->status }}</span></td>
                    <td class="small">{{ $payment->paid_at }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-primary">View</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
