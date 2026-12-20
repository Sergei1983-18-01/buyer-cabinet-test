<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user');

        $query->when($request->filled('search'), function ($query) use ($request): void {
            $search = $request->string('search')->toString();

            $query->where(function ($query) use ($search): void {
                $query
                    ->where('action', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($query) use ($search): void {
                        $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        });

        $query->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')));
        $query->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')->toString()));
        $query->when($request->filled('subject_type'), fn ($query) => $query->where('subject_type', $request->string('subject_type')->toString()));
        $query->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('date_from')));
        $query->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('date_to')));

        $sort = in_array($request->string('sort')->toString(), ['id', 'action', 'created_at'], true)
            ? $request->string('sort')->toString()
            : 'created_at';
        $dir = $request->string('dir')->lower()->toString() === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $logs = $query->orderBy($sort, $dir)->paginate($perPage);

        return response()->json([
            'data' => AuditLogResource::collection($logs->items()),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function actions(): JsonResponse
    {
        return response()->json([
            'actions' => AuditLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
        ]);
    }
}
