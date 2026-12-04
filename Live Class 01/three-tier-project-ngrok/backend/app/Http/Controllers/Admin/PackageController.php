<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Models\Exam;
use App\Models\Package;
use App\Models\Syllabus;
use App\Services\Payment\PackageService;
use App\Support\ApiResponse;
use App\Support\DataTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function __construct(
        private readonly PackageService $service
    ) {}

    public function index(): View
    {
        $exams = Exam::query()->orderBy('name')->get(['id', 'name', 'is_free', 'status']);
        $syllabuses = Syllabus::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.packages.index', compact('exams', 'syllabuses'));
    }

    public function data(Request $request): JsonResponse
    {
        $query = Package::query()->select('packages.*');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return DataTable::of(
            $query,
            $request,
            ['packages.name', 'packages.slug', 'packages.status', 'packages.access_type'],
            [
                0 => 'packages.id',
                1 => 'packages.name',
                2 => 'packages.price',
                3 => 'packages.access_type',
                4 => 'packages.status',
            ],
            function (Package $row) {
                return [
                    'id' => $row->id,
                    'name' => e($row->name),
                    'price' => (float) $row->price,
                    'payable' => $row->payableAmount(),
                    'access_type' => $row->access_type,
                    'duration_days' => $row->duration_days,
                    'status' => $row->status,
                ];
            }
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $package = $this->service->create($data, $request->user()->id);

        return ApiResponse::success(new PackageResource($package), 'Package created.', 201);
    }

    public function show(Package $package): JsonResponse
    {
        $package->load(['exams', 'syllabuses']);

        return ApiResponse::success(new PackageResource($package));
    }

    public function update(Request $request, Package $package): JsonResponse
    {
        $data = $this->validated($request, $package->id);
        $package = $this->service->update($package, $data);

        return ApiResponse::success(new PackageResource($package), 'Package updated.');
    }

    public function destroy(Package $package): JsonResponse
    {
        $package->delete();

        return ApiResponse::success(null, 'Package archived/deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        if ($request->has('exam_ids') && is_string($request->input('exam_ids'))) {
            $request->merge(['exam_ids' => array_filter(explode(',', $request->input('exam_ids')))]);
        }
        if ($request->has('syllabus_ids') && is_string($request->input('syllabus_ids'))) {
            $request->merge(['syllabus_ids' => array_filter(explode(',', $request->input('syllabus_ids')))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('packages', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'access_type' => ['required', Rule::in(['one_time', 'subscription', 'exam_bundle'])],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'exam_ids' => ['nullable', 'array'],
            'exam_ids.*' => ['integer', 'exists:exams,id'],
            'syllabus_ids' => ['nullable', 'array'],
            'syllabus_ids.*' => ['integer', 'exists:syllabuses,id'],
        ]);
    }
}
