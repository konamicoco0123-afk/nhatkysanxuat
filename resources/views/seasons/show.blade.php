<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('farmer.seasons.index') }}">← Mùa vụ</a>
                <h1 class="h2 mb-1">{{ $season->crop->name }} · {{ $season->plot->name }}</h1>
                <p class="text-secondary mb-2">
                    Bắt đầu {{ $season->started_at->format('d/m/Y') }}
                    @if ($season->ended_at)
                        · Kết thúc {{ $season->ended_at->format('d/m/Y') }}
                    @endif
                </p>
                @if ($season->status === 'active')
                    <span class="badge text-bg-success">Đang sản xuất</span>
                @else
                    <span class="badge text-bg-secondary">Đã kết thúc</span>
                @endif
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-success" href="{{ route('farmer.seasons.report', $season) }}">Xuất sổ nhật ký (PDF)</a>
                @if ($season->status === 'active')
                    <a class="btn btn-outline-success" href="{{ route('farmer.seasons.harvest-lots.create', $season) }}">Tạo lô thu hoạch</a>
                    @if ($season->harvestLots->isEmpty())
                        <a class="btn btn-success" href="{{ route('farmer.seasons.events.create', $season) }}">Thêm hoạt động</a>
                    @endif
                    <form method="POST" action="{{ route('farmer.seasons.close', $season) }}" onsubmit="return confirm('Bạn có chắc chắn muốn đóng mùa vụ này?');">
                        @csrf
                        <button class="btn btn-outline-danger" type="submit">Đóng mùa vụ</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section aria-labelledby="timeline-heading">
        <h2 id="timeline-heading" class="h4 mb-3">Dòng thời gian sản xuất</h2>
        @forelse ($season->diaryEvents as $event)
            @php
                $eventStyles = [
                    'sowing' => ['label' => 'Xuống giống', 'icon' => '🌱', 'class' => 'success'],
                    'fertilizing' => ['label' => 'Bón phân', 'icon' => '🧪', 'class' => 'primary'],
                    'spraying' => ['label' => 'Phun thuốc', 'icon' => '🛡️', 'class' => 'warning'],
                    'other' => ['label' => 'Hoạt động khác', 'icon' => '📝', 'class' => 'secondary'],
                ];
                $style = $eventStyles[$event->type] ?? $eventStyles['other'];
            @endphp
            <article class="card border-0 shadow-sm mb-3 border-start border-4 border-{{ $style['class'] }}">
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="fs-4" aria-hidden="true">{{ $style['icon'] }}</span>
                                <h3 class="h5 mb-0">{{ $style['label'] }}</h3>
                                <span class="badge text-bg-{{ $style['class'] }}">{{ $event->event_at->format('d/m/Y H:i') }}</span>
                            </div>
                            @if ($event->materialBatch)
                                <p class="mb-2">
                                    <strong>{{ $event->materialBatch->material->name }}</strong>
                                    · {{ number_format((float) $event->quantity, 3, ',', '.') }} {{ $event->materialBatch->material->unit }}
                                    · Lô {{ $event->materialBatch->batch_no }}
                                </p>
                            @endif
                            @if ($event->note)
                                <p class="text-secondary mb-0">{{ $event->note }}</p>
                            @endif
                        </div>
                        @if ($season->status === 'active' && $season->harvestLots->isEmpty())
                            <div class="d-flex align-items-start gap-2">
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('farmer.seasons.events.edit', [$season, $event]) }}">Sửa</a>
                                <form method="POST" action="{{ route('farmer.seasons.events.destroy', [$season, $event]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body py-4 text-center text-secondary">Chưa có sự kiện nào. Hãy ghi nhận hoạt động đầu tiên của mùa vụ.</div>
            </div>
        @endforelse
    </section>

    <section class="mt-4" aria-labelledby="harvest-lots-heading">
        <h2 id="harvest-lots-heading" class="h4 mb-3">Lô thu hoạch</h2>
        <div class="list-group shadow-sm">
            @forelse ($season->harvestLots as $harvestLot)
                <a class="list-group-item list-group-item-action d-flex flex-column flex-sm-row justify-content-between gap-2" href="{{ route('farmer.seasons.harvest-lots.show', [$season, $harvestLot]) }}">
                    <span>
                        <strong>{{ $harvestLot->lot_code }}</strong>
                        · {{ number_format((float) $harvestLot->quantity_kg, 3, ',', '.') }} kg
                    </span>
                    <span class="text-secondary">{{ $harvestLot->harvested_at->format('d/m/Y H:i') }}</span>
                </a>
            @empty
                <div class="list-group-item text-secondary">Chưa có lô thu hoạch cho mùa vụ này.</div>
            @endforelse
        </div>
    </section>

    <section class="card border-0 shadow-sm mt-4" aria-labelledby="inspections-heading">
        <div class="card-header bg-white">
            <h2 id="inspections-heading" class="h5 mb-0">Kết quả kiểm định</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($season->inspections as $inspection)
                @php
                    $inspectionStyles = [
                        'passed' => ['label' => 'Đạt', 'class' => 'success'],
                        'needs_fix' => ['label' => 'Cần khắc phục', 'class' => 'warning'],
                        'failed' => ['label' => 'Không đạt', 'class' => 'danger'],
                    ];
                    $inspectionStyle = $inspectionStyles[$inspection->result] ?? ['label' => $inspection->result, 'class' => 'secondary'];
                @endphp
                <article class="list-group-item">
                    <span class="badge text-bg-{{ $inspectionStyle['class'] }}">{{ $inspectionStyle['label'] }}</span>
                    <span class="small text-secondary ms-1">{{ $inspection->inspected_at->format('d/m/Y H:i') }}</span>
                    <p class="small text-secondary mt-2 mb-1">Kiểm định viên: {{ $inspection->inspector?->name ?? 'Tài khoản đã xóa' }}</p>
                    @if ($inspection->notes)
                        <p class="mb-0">{{ $inspection->notes }}</p>
                    @endif
                </article>
            @empty
                <div class="list-group-item text-secondary">Chưa có kết quả kiểm định cho mùa vụ này.</div>
            @endforelse
        </div>
    </section>
</x-app-layout>
