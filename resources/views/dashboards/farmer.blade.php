<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển nông dân</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}.</p>
    </x-slot>

    @if ($farm)
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 text-success mb-1">{{ $farm->name }}</h2>
                <p class="text-secondary mb-0">{{ $farm->address }}</p>
            </div>
        </section>
    @else
        <div class="alert alert-warning" role="status">
            Tài khoản chưa được gán vào nông hộ. Vui lòng liên hệ cán bộ HTX.
        </div>
    @endif

    <section class="mb-4" aria-label="Tổng quan sản xuất">
        <div class="row g-3">
            <div class="col-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="small text-secondary mb-1">Thửa đất</p>
                        <p class="h3 mb-0">{{ number_format($plotCount, 0, ',', '.') }}</p>
                    </div>
                </article>
            </div>
            <div class="col-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="small text-secondary mb-1">Mùa vụ đang sản xuất</p>
                        <p class="h3 mb-0">{{ number_format($activeSeasonCount, 0, ',', '.') }}</p>
                    </div>
                </article>
            </div>
            <div class="col-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="small text-secondary mb-1">Mùa vụ đã kết thúc</p>
                        <p class="h3 mb-0">{{ number_format($closedSeasonCount, 0, ',', '.') }}</p>
                    </div>
                </article>
            </div>
            <div class="col-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="small text-secondary mb-1">Lô thu hoạch</p>
                        <p class="h3 mb-0">{{ number_format((int) $harvestStats->total_lots, 0, ',', '.') }}</p>
                    </div>
                </article>
            </div>
            <div class="col-12 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <p class="small text-secondary mb-1">Tổng sản lượng thu hoạch</p>
                        <p class="h3 mb-0">{{ number_format((float) $harvestStats->total_quantity_kg, 3, ',', '.') }} <span class="fs-6 fw-normal">kg</span></p>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="mb-4" aria-labelledby="plots-heading">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <h2 id="plots-heading" class="h4 mb-0">Thửa đất của nông hộ</h2>
            <a class="btn btn-outline-success btn-sm align-self-start align-self-sm-auto" href="{{ route('farmer.plots.index') }}">Quản lý thửa đất</a>
        </div>
        <div class="row g-3">
            @forelse ($plots as $plot)
                <div class="col-12 col-sm-6 col-xl-4">
                    <article class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="h5">{{ $plot->name }}</h3>
                            <p class="text-secondary mb-1">Diện tích: {{ number_format((float) $plot->area_m2, 0, ',', '.') }} m²</p>
                            <p class="text-secondary mb-3">Số mùa vụ: {{ number_format($plot->seasons_count, 0, ',', '.') }}</p>
                            <a class="btn btn-outline-success btn-sm" href="{{ route('farmer.seasons.index') }}">Xem mùa vụ</a>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-secondary">Nông hộ chưa có thửa đất nào.</p>
                </div>
            @endforelse
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="recent-activities-heading">
        <div class="card-header bg-white">
            <h2 id="recent-activities-heading" class="h5 mb-0">5 hoạt động nhật ký gần nhất</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($recentActivities as $event)
                <article class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                        <div>
                            <strong>{{ [
                                'sowing' => 'Xuống giống',
                                'fertilizing' => 'Bón phân',
                                'spraying' => 'Phun thuốc',
                                'harvesting' => 'Thu hoạch',
                                'other' => 'Hoạt động khác',
                            ][$event->type] ?? 'Hoạt động sản xuất' }}</strong>
                            @if ($event->season?->crop)
                                <span class="text-secondary"> · {{ $event->season->crop->name }}</span>
                            @endif
                            @if ($event->note)
                                <p class="small text-secondary mb-1">{{ $event->note }}</p>
                            @endif
                            <p class="small text-secondary mb-0">Ghi bởi {{ $event->user?->name ?? 'Tài khoản đã xóa' }}</p>
                            <a class="small" href="{{ route('farmer.seasons.show', $event->season) }}">Xem chi tiết mùa vụ</a>
                        </div>
                        <time class="small text-secondary text-nowrap" datetime="{{ $event->event_at->toIso8601String() }}">{{ $event->event_at->format('d/m/Y H:i') }}</time>
                    </div>
                </article>
            @empty
                <div class="list-group-item py-3 text-center text-secondary">Chưa có hoạt động nhật ký nào.</div>
            @endforelse
        </div>
    </section>

    <section aria-labelledby="farmer-menu-heading">
        <h2 id="farmer-menu-heading" class="h4">Chức năng sản xuất</h2>
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Mùa vụ</h3>
                        <p class="text-secondary">Theo dõi mùa vụ và thửa đất đang canh tác.</p>
                        <a class="btn btn-outline-success btn-sm" href="{{ route('farmer.seasons.index') }}">Quản lý mùa vụ</a>
                    </div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Nhật ký sản xuất</h3>
                        <p class="text-secondary">Ghi lại hoạt động canh tác theo thời gian.</p>
                        <a class="btn btn-outline-success btn-sm" href="{{ route('farmer.seasons.index') }}">Chọn mùa vụ để ghi nhật ký</a>
                    </div>
                </article>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Thu hoạch</h3>
                        <p class="text-secondary">Quản lý lô sản phẩm và truy xuất nguồn gốc.</p>
                        <a class="btn btn-outline-success btn-sm" href="{{ route('farmer.seasons.index') }}">Chọn mùa vụ để thu hoạch</a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</x-app-layout>
