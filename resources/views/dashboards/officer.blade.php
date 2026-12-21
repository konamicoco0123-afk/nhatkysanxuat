<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển cán bộ HTX</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}.</p>
    </x-slot>

    <section class="mb-4" aria-label="Tổng quan sản xuất và kho">
        <div class="row g-3">
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Nông hộ</p>
                    <p class="h3 mb-0">{{ number_format($farmCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Thửa đất</p>
                    <p class="h3 mb-0">{{ number_format($plotCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Mùa vụ đang chạy</p>
                    <p class="h3 mb-0">{{ number_format($activeSeasonCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Lô thu hoạch</p>
                    <p class="h3 mb-0">{{ number_format((int) $harvestStats->total_lots, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Sản lượng thu hoạch</p>
                    <p class="h3 mb-0">{{ number_format((float) $harvestStats->total_quantity_kg, 3, ',', '.') }} <span class="fs-6 fw-normal">kg</span></p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Vật tư tồn thấp</p>
                    <p class="h3 mb-0">{{ number_format($lowStockCount, 0, ',', '.') }}</p>
                    <p class="small text-secondary mb-0">Tồn còn hạn dưới 10</p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Lô hết hạn còn tồn</p>
                    <p class="h3 mb-0">{{ number_format($expiredBatchCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
            <div class="col-6 col-xl-3">
                <article class="card h-100 border-0 shadow-sm"><div class="card-body">
                    <p class="small text-secondary mb-1">Lô sắp hết hạn (30 ngày)</p>
                    <p class="h3 mb-0">{{ number_format($expiringBatchCount, 0, ',', '.') }}</p>
                </div></article>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="seasons-heading">
        <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <h2 id="seasons-heading" class="h5 mb-0">5 mùa vụ gần đây</h2>
            <a class="btn btn-outline-success btn-sm align-self-start align-self-sm-auto" href="{{ route('review.seasons.index') }}">Xem tất cả mùa vụ</a>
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

    <section class="mb-4" aria-labelledby="stock-alerts-heading">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <h2 id="stock-alerts-heading" class="h4 mb-0">Cảnh báo kho nổi bật</h2>
            <a class="btn btn-outline-warning btn-sm align-self-start align-self-sm-auto" href="{{ route('review.alerts.index') }}">Mở tất cả cảnh báo</a>
        </div>
        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white"><h3 class="h6 mb-0">Vật tư tồn thấp</h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($lowStockMaterials as $material)
                            <div class="list-group-item d-flex justify-content-between gap-2">
                                <span>{{ $material->name }}</span>
                                <span class="text-nowrap">{{ number_format((float) ($material->qty_remaining_total ?? 0), 3, ',', '.') }} {{ $material->unit }}</span>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">Không có vật tư tồn thấp.</div>
                        @endforelse
                    </div>
                </article>
            </div>
            <div class="col-12 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white"><h3 class="h6 mb-0">Lô đã hết hạn còn tồn</h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($expiredBatches as $batch)
                            <div class="list-group-item">
                                <strong>{{ $batch->material->name }}</strong>
                                <div class="small text-secondary">{{ $batch->batch_no }} · Hết hạn {{ $batch->expiry_date->format('d/m/Y') }}</div>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">Không có lô hết hạn còn tồn.</div>
                        @endforelse
                    </div>
                </article>
            </div>
            <div class="col-12 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-header bg-white"><h3 class="h6 mb-0">Lô sắp hết hạn</h3></div>
                    <div class="list-group list-group-flush">
                        @forelse ($expiringBatches as $batch)
                            <div class="list-group-item">
                                <strong>{{ $batch->material->name }}</strong>
                                <div class="small text-secondary">{{ $batch->batch_no }} · Hạn {{ $batch->expiry_date->format('d/m/Y') }}</div>
                            </div>
                        @empty
                            <div class="list-group-item text-secondary">Không có lô sắp hết hạn trong 30 ngày.</div>
                        @endforelse
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="crop-harvests-heading">
        <div class="card-header bg-white">
            <h2 id="crop-harvests-heading" class="h5 mb-0">Sản lượng thu hoạch theo cây trồng</h2>
        </div>
        <div class="card-body">
            @php($maxCropHarvest = (float) $cropHarvests->max('quantity_kg'))
            @forelse ($cropHarvests as $cropHarvest)
                @php($percentage = $maxCropHarvest > 0 ? min(100, (float) $cropHarvest->quantity_kg / $maxCropHarvest * 100) : 0)
                <div class="mb-3">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <span>{{ $cropHarvest->name }}</span>
                        <strong class="text-nowrap">{{ number_format((float) $cropHarvest->quantity_kg, 3, ',', '.') }} kg</strong>
                    </div>
                    <div class="progress" role="progressbar" aria-label="Sản lượng {{ $cropHarvest->name }}" aria-valuenow="{{ number_format($percentage, 1, '.', '') }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: {{ number_format($percentage, 1, '.', '') }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-secondary mb-0">Chưa có sản lượng thu hoạch để thống kê.</p>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="management-heading">
        <h2 id="management-heading" class="h4">Quản lý hệ thống</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-success" href="{{ route('officer.farms.index') }}">Nông hộ</a>
            <a class="btn btn-outline-success" href="{{ route('officer.plots.index') }}">Thửa đất</a>
            <a class="btn btn-outline-success" href="{{ route('officer.crops.index') }}">Cây trồng</a>
            <a class="btn btn-outline-success" href="{{ route('officer.materials.index') }}">Vật tư</a>
            <a class="btn btn-outline-success" href="{{ route('officer.inventory.index') }}">Kho vật tư</a>
            <a class="btn btn-outline-warning" href="{{ route('review.alerts.index') }}">Cảnh báo</a>
            <a class="btn btn-outline-secondary" href="{{ route('review.audit-logs.index') }}">Lịch sử thay đổi</a>
        </div>
    </section>
</x-app-layout>
