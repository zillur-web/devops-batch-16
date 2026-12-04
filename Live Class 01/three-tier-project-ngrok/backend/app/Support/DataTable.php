<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataTable
{
    /**
     * @param  array<int, string>  $searchable
     * @param  array<string, string>  $orderable  DataTables column index => DB column
     * @param  callable(mixed): array  $map
     */
    public static function of(
        Builder $query,
        Request $request,
        array $searchable,
        array $orderable,
        callable $map
    ): JsonResponse {
        $draw = (int) $request->input('draw', 1);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;

        $recordsTotal = (clone $query)->count();

        $search = trim((string) data_get($request->input('search'), 'value', ''));
        if ($search !== '' && $searchable !== []) {
            $query->where(function (Builder $q) use ($search, $searchable) {
                foreach ($searchable as $column) {
                    $q->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        $recordsFiltered = (clone $query)->count();

        $orderColumnIndex = (int) data_get($request->input('order'), '0.column', 0);
        $orderDir = strtolower((string) data_get($request->input('order'), '0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $orderColumn = $orderable[$orderColumnIndex] ?? null;

        if ($orderColumn) {
            $query->orderBy($orderColumn, $orderDir);
        }

        $rows = $query->skip($start)->take($length)->get()->map($map)->values();

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }
}
