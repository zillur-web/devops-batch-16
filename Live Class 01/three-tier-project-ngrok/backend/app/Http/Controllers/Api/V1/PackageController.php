<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Http\Resources\PaymentTransactionResource;
use App\Models\Package;
use App\Models\PackagePurchase;
use App\Services\Payment\PackageAccessService;
use App\Services\Payment\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly PackageAccessService $access
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Package::query()
            ->with(['exams:id,name,slug,is_free,duration_minutes,total_questions', 'syllabuses:id,name'])
            ->where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name');

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $paginator = $query->paginate($perPage);

        return ApiResponse::success(
            PackageResource::collection($paginator->items()),
            'Success',
            200,
            [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ]
        );
    }

    public function show(Package $package): JsonResponse
    {
        abort_unless($package->status === 'active', 404);
        $package->load(['exams', 'syllabuses']);

        return ApiResponse::success(new PackageResource($package));
    }

    public function purchase(Request $request, Package $package): JsonResponse
    {
        $gateway = $request->input('gateway');
        $result = $this->payments->createPurchaseIntent($request->user(), $package, $gateway);

        return ApiResponse::success([
            'purchase' => [
                'id' => $result['purchase']->id,
                'status' => $result['purchase']->status,
            ],
            'payment' => new PaymentTransactionResource($result['payment']->load('package')),
        ], 'Purchase intent created.', 201);
    }

    public function myPurchases(Request $request): JsonResponse
    {
        $this->access->expireStalePurchases($request->user());

        $items = PackagePurchase::query()
            ->with(['package.exams:id,name,slug', 'payment'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(fn (PackagePurchase $p) => [
                'id' => $p->id,
                'status' => $p->status,
                'is_currently_active' => $p->isCurrentlyActive(),
                'starts_at' => $p->starts_at?->toISOString(),
                'ends_at' => $p->ends_at?->toISOString(),
                'package' => $p->package ? new PackageResource($p->package) : null,
                'payment' => $p->payment ? [
                    'id' => $p->payment->id,
                    'reference' => $p->payment->reference,
                    'amount' => (float) $p->payment->amount,
                    'status' => $p->payment->status,
                ] : null,
            ]);

        return ApiResponse::success($items);
    }
}
