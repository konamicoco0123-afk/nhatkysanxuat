<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('review.seasons.index') }}">← Danh sách mùa vụ</a>
                <h1 class="h2 mb-1">{{ $season->crop->name }} · {{ $season->plot->name }}</h1>
                <p class="text-secondary mb-0">{{ $season->plot->farm->name }} · Bắt đầu {{ $season->started_at->format('d/m/Y') }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-outline-success" href="{{ route('review.seasons.report', $season) }}">Xuất sổ nhật ký (PDF)</a>
                <span class="badge text-bg-info align-self-start align-self-sm-center">Chế độ chỉ xem</span>
            </div>
        </div>
    </x-slot>

    <section aria-labelledby="timeline-heading">
        <h2 id="timeline-heading" class="h4 mb-3">Dòng thời gian sản xuất</h2>
        @forelse ($timeline as $activity)
            @php
                $isHarvestLot = $activity instanceof \App\Models\HarvestLot;
                $eventStyles = [
                    'sowing' => ['label' => 'Xuống giống', 'icon' => '🌱', 'class' => 'success'],
                    'fertilizing' => ['label' => 'Bón phân', 'icon' => '🧪', 'class' => 'primary'],
                    'spraying' => ['label' => 'Phun thuốc', 'icon' => '🛡️', 'class' => 'warning'],
                    'harvesting' => ['label' => 'Thu hoạch', 'icon' => '🧺', 'class' => 'success'],
                    'other' => ['label' => 'Hoạt động khác', 'icon' => '📝', 'class' => 'secondary'],
                ];
                $style = $eventStyles[$isHarvestLot ? 'harvesting' : $activity->type] ?? $eventStyles['other'];
            @endphp
            <article class="card border-0 shadow-sm mb-3 border-start border-4 border-{{ $style['class'] }}">
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="fs-4" aria-hidden="true">{{ $style['icon'] }}</span>
                                <h3 class="h5 mb-0">{{ $style['label'] }}</h3>
                                <span class="badge text-bg-{{ $style['class'] }}">
                                    {{ ($isHarvestLot ? $activity->harvested_at : $activity->event_at)->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            @if ($isHarvestLot)
                                <p class="mb-0">
                                    <strong>{{ $activity->lot_code }}</strong>
                                    · {{ number_format((float) $activity->quantity_kg, 3, ',', '.') }} kg
                                </p>
                            @elseif ($activity->materialBatch?->material)
                                <p class="mb-2">
                                    <strong>{{ $activity->materialBatch->material->name }}</strong>
                                    · {{ number_format((float) $activity->quantity, 3, ',', '.') }} {{ $activity->materialBatch->material->unit }}
                                    · Lô {{ $activity->materialBatch->batch_no }}
                                </p>
                            @endif
                            @if (! $isHarvestLot && $activity->note)
                                <p class="text-secondary mb-0">{{ $activity->note }}</p>
                            @endif
                        </div>
                        @unless ($isHarvestLot)
                            <span class="small text-secondary">Ghi bởi {{ $activity->user?->name ?? 'Tài khoản đã xóa' }}</span>
                        @endunless
                    </div>
                </div>
            </article>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center text-secondary">Mùa vụ chưa có sự kiện nhật ký.</div>
            </div>
        @endforelse
    </section>
</x-app-layout>
