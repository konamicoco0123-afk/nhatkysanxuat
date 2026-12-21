<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển kiểm định viên</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}. Tài khoản này chỉ có quyền xem.</p>
    </x-slot>

    <section class="mb-4" aria-label="Tổng quan kiểm định">
        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Tổng số mùa vụ</p>
                    <p class="h3 mb-1">{{ number_format((int) $seasonStats->total_seasons, 0, ',', '.') }}</p>
                    <p class="small text-secondary mb-0">{{ number_format((int) $seasonStats->active_seasons, 0, ',', '.') }} đang chạy · {{ number_format((int) $seasonStats->closed_seasons, 0, ',', '.') }} đã đóng</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Lô thu hoạch</p>
                    <p class="h3 mb-0">{{ number_format((int) $harvestStats->total_lots, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Lô hết hạn còn tồn</p>
                    <p class="h3 mb-0">{{ number_format($expiredBatchCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Vật tư tồn thấp</p>
                    <p class="h3 mb-0">{{ number_format($lowStockCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Sự kiện dùng vật tư không còn được phép</p>
                    <p class="h3 mb-0">{{ number_format($disallowedEventCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Thay đổi trong 7 ngày</p>
                    <p class="h3 mb-0">{{ number_format($recentAuditCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-lg-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Biên bản kiểm định đã lập</p>
                    <p class="h3 mb-0">{{ number_format($inspectionCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="audit-heading">
        <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <h2 id="audit-heading" class="h5 mb-0">5 bản ghi thay đổi gần nhất</h2>
            <a class="btn btn-outline-secondary btn-sm align-self-start align-self-sm-auto" href="{{ route('review.audit-logs.index') }}">Mở lịch sử thay đổi</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($recentAuditLogs as $log)
                <article class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-1">
                        <div>
                            <strong>{{ [
                                'created' => 'Tạo mới',
                                'updated' => 'Cập nhật',
                                'deleted' => 'Xóa mềm',
                            ][$log->action] ?? $log->action }}</strong>
                            <span class="text-secondary"> · {{ [
                                'farms' => 'Nông hộ',
                                'plots' => 'Thửa đất',
                                'crops' => 'Cây trồng',
                                'seasons' => 'Mùa vụ',
                                'diary_events' => 'Nhật ký sản xuất',
                                'harvest_lots' => 'Lô thu hoạch',
                                'season_inspections' => 'Biên bản kiểm định',
                                'materials' => 'Vật tư',
                                'material_batches' => 'Lô vật tư',
                                'stock_movements' => 'Lịch sử kho',
                            ][$log->table_name] ?? $log->table_name }}</span>
                            <p class="small text-secondary mb-0">Bởi {{ $log->user?->name ?? 'Tài khoản đã xóa' }} · Mã bản ghi #{{ $log->record_id }}</p>
                        </div>
                        <time class="small text-secondary text-nowrap" datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('d/m/Y H:i') }}</time>
                    </div>
                </article>
            @empty
                <div class="list-group-item py-3 text-center text-secondary">Chưa có bản ghi thay đổi nào.</div>
            @endforelse
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="recent-seasons-heading">
        <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <h2 id="recent-seasons-heading" class="h5 mb-0">5 mùa vụ gần đây</h2>
            <a class="btn btn-outline-success btn-sm align-self-start align-self-sm-auto" href="{{ route('review.seasons.index') }}">Mở danh sách mùa vụ</a>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($recentSeasons as $season)
                <a class="list-group-item list-group-item-action" href="{{ route('review.seasons.show', $season) }}">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-1">
                        <div>
                            <strong>{{ $season->crop->name }}</strong>
                            <span class="text-secondary"> · {{ $season->plot->name }} · {{ $season->plot->farm->name }}</span>
                        </div>
                        <span class="small text-secondary">{{ $season->started_at->format('d/m/Y') }} · {{ $season->status === 'active' ? 'Đang sản xuất' : 'Đã kết thúc' }}</span>
                    </div>
                </a>
            @empty
                <div class="list-group-item py-3 text-center text-secondary">Chưa có mùa vụ nào.</div>
            @endforelse
        </div>
    </section>

    <section aria-label="Các trang kiểm định">
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="{{ route('review.seasons.index') }}">Mùa vụ</a>
            <a class="btn btn-outline-warning" href="{{ route('review.alerts.index') }}">Cảnh báo</a>
            <a class="btn btn-outline-secondary" href="{{ route('review.audit-logs.index') }}">Lịch sử thay đổi</a>
        </div>
    </section>
</x-app-layout>
