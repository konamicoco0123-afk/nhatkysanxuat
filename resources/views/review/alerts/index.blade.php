<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Cảnh báo tuân thủ và kho vật tư</h1>
        <p class="text-secondary mb-0">Danh sách chỉ đọc về hạn dùng, tồn kho và vật tư không còn được phép sử dụng.</p>
    </x-slot>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="expired-heading">
        <div class="card-header bg-white">
            <h2 id="expired-heading" class="h5 mb-0">Lô vật tư đã hết hạn <span class="badge text-bg-danger">{{ $expiredBatches->total() }}</span></h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Vật tư</th>
                        <th scope="col">Mã lô</th>
                        <th scope="col">Hạn dùng</th>
                        <th scope="col">Tồn còn lại</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expiredBatches as $batch)
                        <tr>
                            <td>{{ $batch->material->name }}</td>
                            <td>{{ $batch->batch_no }}</td>
                            <td>{{ $batch->expiry_date->format('d/m/Y') }}</td>
                            <td>{{ number_format((float) $batch->qty_remaining, 3, ',', '.') }} {{ $batch->material->unit }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-center text-secondary">Không có lô vật tư còn tồn đã hết hạn.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expiredBatches->hasPages())
            <div class="card-footer bg-white">{{ $expiredBatches->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="expiring-heading">
        <div class="card-header bg-white">
            <h2 id="expiring-heading" class="h5 mb-0">Lô vật tư sắp hết hạn (30 ngày tới) <span class="badge text-bg-warning">{{ $expiringBatches->total() }}</span></h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Vật tư</th>
                        <th scope="col">Mã lô</th>
                        <th scope="col">Hạn dùng</th>
                        <th scope="col">Tồn còn lại</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($expiringBatches as $batch)
                        <tr>
                            <td>{{ $batch->material->name }}</td>
                            <td>{{ $batch->batch_no }}</td>
                            <td>{{ $batch->expiry_date->format('d/m/Y') }}</td>
                            <td>{{ number_format((float) $batch->qty_remaining, 3, ',', '.') }} {{ $batch->material->unit }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-3 text-center text-secondary">Không có lô vật tư sắp hết hạn còn tồn trong 30 ngày tới.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expiringBatches->hasPages())
            <div class="card-footer bg-white">{{ $expiringBatches->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="low-stock-heading">
        <div class="card-header bg-white">
            <h2 id="low-stock-heading" class="h5 mb-0">Vật tư tồn thấp <span class="badge text-bg-warning">{{ $lowStockMaterials->total() }}</span></h2>
            <p class="small text-secondary mb-0">Ngưỡng cảnh báo: tổng tồn dưới {{ $lowStockThreshold }} đơn vị.</p>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Vật tư</th>
                        <th scope="col">Tồn còn hạn</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lowStockMaterials as $material)
                        <tr>
                            <td>{{ $material->name }}</td>
                            <td>{{ number_format((float) ($material->qty_remaining_total ?? 0), 3, ',', '.') }} {{ $material->unit }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-3 text-center text-secondary">Không có vật tư dưới ngưỡng tồn thấp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($lowStockMaterials->hasPages())
            <div class="card-footer bg-white">{{ $lowStockMaterials->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>

    <section class="card border-0 shadow-sm" aria-labelledby="disallowed-heading">
        <div class="card-header bg-white">
            <h2 id="disallowed-heading" class="h5 mb-0">Sự kiện dùng vật tư không còn được phép <span class="badge text-bg-danger">{{ $disallowedEvents->total() }}</span></h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($disallowedEvents as $event)
                <article class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                        <div>
                            <strong>{{ $event->materialBatch->material->name }}</strong>
                            · Lô {{ $event->materialBatch->batch_no }}
                            · {{ $event->type === 'spraying' ? 'Phun thuốc' : 'Bón phân' }}
                            <p class="mb-1">{{ $event->season->crop->name }} · {{ $event->season->plot->name }} · {{ $event->season->plot->farm->name }}</p>
                            @if ($event->note)
                                <p class="small text-secondary mb-0">{{ $event->note }}</p>
                            @endif
                        </div>
                        <span class="text-secondary">{{ $event->event_at->format('d/m/Y H:i') }}</span>
                    </div>
                </article>
            @empty
                <div class="list-group-item py-3 text-center text-secondary">Không có sự kiện nào dùng vật tư đã bị ngừng cho phép.</div>
            @endforelse
        </div>
        @if ($disallowedEvents->hasPages())
            <div class="card-footer bg-white">{{ $disallowedEvents->links('pagination::bootstrap-5') }}</div>
        @endif
    </section>
</x-app-layout>
