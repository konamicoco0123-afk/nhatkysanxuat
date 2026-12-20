<x-app-layout>
    <x-slot name="header">
        <p class="text-success fw-semibold text-uppercase small mb-2">Truy xuất nguồn gốc</p>
        <h1 class="h2 mb-1">{{ $season->crop->name }}</h1>
        <p class="text-secondary mb-0">Mã lô {{ $harvestLot->lot_code }}</p>
    </x-slot>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="origin-heading">
        <div class="card-body">
            <h2 id="origin-heading" class="h5 text-success">Thông tin sản xuất</h2>
            <dl class="row mb-0">
                <dt class="col-5 col-sm-4">Nông hộ</dt>
                <dd class="col-7 col-sm-8">{{ $season->plot->farm->name }}</dd>
                <dt class="col-5 col-sm-4">Thửa đất</dt>
                <dd class="col-7 col-sm-8">
                    {{ $season->plot->name }}
                    @if ($season->plot->location)
                        · {{ $season->plot->location }}
                    @endif
                </dd>
                <dt class="col-5 col-sm-4">Cây trồng</dt>
                <dd class="col-7 col-sm-8">{{ $season->crop->name }}</dd>
                <dt class="col-5 col-sm-4">Xuống giống</dt>
                <dd class="col-7 col-sm-8">
                    {{ $sowingEvent?->event_at?->format('d/m/Y') ?? 'Chưa ghi nhận' }}
                </dd>
                <dt class="col-5 col-sm-4">Thu hoạch</dt>
                <dd class="col-7 col-sm-8">
                    {{ $harvestLot->harvested_at->format('d/m/Y') }}
                    · {{ number_format((float) $harvestLot->quantity_kg, 3, ',', '.') }} kg
                </dd>
            </dl>
        </div>
    </section>

    <section aria-labelledby="production-heading">
        <h2 id="production-heading" class="h4 mb-3">Quá trình chăm sóc</h2>
        <div class="list-group shadow-sm">
            @forelse ($materialEvents as $event)
                <article class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-1">
                        <strong>{{ $event->type === 'fertilizing' ? 'Bón phân' : 'Phun thuốc' }}</strong>
                        <time datetime="{{ $event->event_at->toIso8601String() }}" class="text-secondary">{{ $event->event_at->format('d/m/Y') }}</time>
                    </div>
                    <p class="mb-0 mt-1">
                        {{ $event->materialBatch->material->name }}
                        · {{ number_format((float) $event->quantity, 3, ',', '.') }} {{ $event->materialBatch->material->unit }}
                    </p>
                </article>
            @empty
                <div class="list-group-item text-secondary">Chưa có thông tin bón phân hoặc phun thuốc.</div>
            @endforelse
        </div>
    </section>

    <footer class="text-center text-secondary small mt-4">
        Thông tin được trích từ nhật ký sản xuất điện tử của lô thu hoạch.
    </footer>
</x-app-layout>
