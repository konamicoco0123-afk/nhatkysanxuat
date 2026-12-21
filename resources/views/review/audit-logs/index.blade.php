<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Lịch sử thay đổi</h1>
        <p class="text-secondary mb-0">Tra cứu người thực hiện và nội dung thay đổi trong hệ thống.</p>
    </x-slot>

    <form method="GET" action="{{ route('review.audit-logs.index') }}" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="table_name">Bảng dữ liệu</label>
                    <select class="form-select" id="table_name" name="table_name">
                        <option value="">Tất cả bảng</option>
                        @foreach ($tableNames as $tableName)
                            <option value="{{ $tableName }}" @selected(($filters['table_name'] ?? '') === $tableName)>
                                {{ $tableLabels[$tableName] ?? str_replace('_', ' ', ucfirst($tableName)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="user_id">Người thực hiện</label>
                    <select class="form-select" id="user_id" name="user_id">
                        <option value="">Tất cả người dùng</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-success flex-grow-1" type="submit">Lọc</button>
                    <a class="btn btn-outline-secondary" href="{{ route('review.audit-logs.index') }}">Xóa lọc</a>
                </div>
            </div>
        </div>
    </form>

    <section class="card border-0 shadow-sm" aria-labelledby="audit-logs-heading">
        <div class="card-header bg-white">
            <h2 id="audit-logs-heading" class="h5 mb-0">Bản ghi kiểm toán</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Thời điểm</th>
                        <th scope="col">Người thực hiện</th>
                        <th scope="col">Bảng / bản ghi</th>
                        <th scope="col">Thao tác</th>
                        <th scope="col">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($auditLogs as $auditLog)
                        <tr>
                            <td>{{ $auditLog->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $auditLog->user?->name ?? 'Không ghi nhận người thực hiện' }}</td>
                            <td>
                                {{ $tableLabels[$auditLog->table_name] ?? str_replace('_', ' ', ucfirst($auditLog->table_name)) }}
                                <span class="text-secondary">#{{ $auditLog->record_id }}</span>
                            </td>
                            <td>
                                <span class="badge text-bg-secondary">{{ $actionLabels[$auditLog->action] ?? $auditLog->action }}</span>
                            </td>
                            <td>
                                @php
                                    $oldValues = $auditLog->old_values ?? [];
                                    $newValues = $auditLog->new_values ?? [];
                                    $changedFields = [];

                                    foreach (array_unique(array_merge(array_keys($oldValues), array_keys($newValues))) as $field) {
                                        $hasOldValue = array_key_exists($field, $oldValues);
                                        $hasNewValue = array_key_exists($field, $newValues);

                                        if ($hasOldValue !== $hasNewValue || ($hasOldValue && $oldValues[$field] !== $newValues[$field])) {
                                            $changedFields[] = $field;
                                        }
                                    }

                                    $displayedFields = array_values(array_diff($changedFields, ['created_at', 'updated_at']));
                                    $formatAuditValue = static function (mixed $value): string {
                                        if (is_array($value) || is_object($value)) {
                                            return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—';
                                        }

                                        if (is_bool($value)) {
                                            return $value ? 'true' : 'false';
                                        }

                                        return $value === null ? '—' : (string) $value;
                                    };
                                @endphp
                                <details>
                                    <summary class="text-success">Xem dữ liệu thay đổi</summary>
                                    @if ($displayedFields !== [])
                                        <div class="table-responsive mt-2">
                                            <table class="table table-sm table-bordered align-middle mb-0">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th scope="col">Trường</th>
                                                        <th scope="col">Trước</th>
                                                        <th scope="col">Sau</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($displayedFields as $field)
                                                        <tr>
                                                            <th scope="row">{{ $field }}</th>
                                                            <td class="text-break">{{ $formatAuditValue($oldValues[$field] ?? null) }}</td>
                                                            <td class="text-break">{{ $formatAuditValue($newValues[$field] ?? null) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @elseif ($changedFields !== [])
                                        <p class="small text-secondary mt-2 mb-0">Chỉ thay đổi thời gian cập nhật.</p>
                                    @else
                                        <p class="small text-secondary mt-2 mb-0">Không có dữ liệu thay đổi.</p>
                                    @endif
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-secondary">Chưa có bản ghi kiểm toán phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $auditLogs->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
