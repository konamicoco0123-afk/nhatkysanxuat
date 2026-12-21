<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $tableNames = AuditLog::query()
            ->select('table_name')
            ->distinct()
            ->orderBy('table_name')
            ->pluck('table_name');

        $filters = $request->validate([
            'table_name' => ['nullable', 'string', 'max:64', Rule::in($tableNames->all())],
            'user_id' => ['nullable', 'integer', Rule::exists('audit_logs', 'user_id')],
        ]);

        $auditLogs = AuditLog::query()
            ->with('user:id,name')
            ->when($filters['table_name'] ?? null, fn ($query, string $tableName) => $query->where('table_name', $tableName))
            ->when($filters['user_id'] ?? null, fn ($query, string $userId) => $query->where('user_id', $userId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()
            ->whereIn('id', AuditLog::query()->select('user_id')->whereNotNull('user_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('review.audit-logs.index', [
            'auditLogs' => $auditLogs,
            'tableNames' => $tableNames,
            'tableLabels' => [
                'diary_events' => 'Nhật ký sản xuất',
                'seasons' => 'Mùa vụ',
                'season_inspections' => 'Biên bản kiểm định',
                'farms' => 'Nông hộ',
                'plots' => 'Thửa đất',
                'crops' => 'Cây trồng',
                'materials' => 'Vật tư',
                'material_batches' => 'Lô vật tư',
                'stock_movements' => 'Lịch sử kho',
                'harvest_lots' => 'Lô thu hoạch',
            ],
            'actionLabels' => [
                'created' => 'Tạo mới',
                'updated' => 'Cập nhật',
                'deleted' => 'Xóa mềm',
            ],
            'filters' => $filters,
            'users' => $users,
        ]);
    }
}
