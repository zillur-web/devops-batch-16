<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = PaymentTransaction::query()
            ->with(['user:id,name,email', 'package:id,name', 'purchase'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('gateway'), fn ($q) => $q->where('gateway', $request->string('gateway')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $revenue = PaymentTransaction::query()->where('status', 'success')->sum('amount');

        return view('admin.payments.index', compact('payments', 'revenue'));
    }

    public function show(PaymentTransaction $payment): View
    {
        $payment->load(['user:id,name,email', 'package', 'purchase', 'logs' => fn ($q) => $q->latest('id')]);

        return view('admin.payments.show', compact('payment'));
    }
}
