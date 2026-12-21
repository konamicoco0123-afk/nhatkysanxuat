<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <h1 class="h2 mb-1">Tồn kho vật tư</h1>
                <p class="text-secondary mb-0">Theo dõi số lượng tồn và hạn sử dụng theo từng vật tư.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('officer.inventory.export-stock') }}">Tải CSV tồn kho</a>
                <a class="btn btn-outline-success" href="{{ route('officer.inventory.movements') }}">Lịch sử nhập/xuất</a>
                <a class="btn btn-success" href="{{ route('officer.inventory.receive') }}">Nhập kho</a>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($lowStockMaterials->isNotEmpty())
        <section class="alert alert-warning" aria-labelledby="low-stock-heading">
            <h2 id="low-stock-heading" class="h5">Cảnh báo tồn kho thấp</h2>
            <ul class="mb-0">
                @foreach ($lowStockMaterials as $material)
                    <li>
                        <a class="alert-link" href="{{ route('officer.inventory.materials.show', $material) }}">{{ $material->name }}</a>:
                        còn {{ number_format((float) ($material->qty_remaining_total ?? 0), 3, ',', '.') }} {{ $material->unit }}
                        (ngưỡng cảnh báo dưới 10 đơn vị).
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($expiryAlerts->isNotEmpty())
        <section class="alert alert-light border" aria-labelledby="expiry-heading">
            <h2 id="expiry-heading" class="h5">Cảnh báo hạn sử dụng</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 text-nowrap">
                    <thead>
                        <tr>
                            <th scope="col">Vật tư</th>
                            <th scope="col">Mã lô</th>
                            <th scope="col">Hạn sử dụng</th>
                            <th scope="col">Tình trạng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expiryAlerts as $batch)
                            <tr>
                                <td><a href="{{ route('officer.inventory.materials.show', $batch->material) }}">{{ $batch->material->name }}</a></td>
                                <td>{{ $batch->batch_no }}</td>
                                <td>{{ $batch->expiry_date->format('d/m/Y') }}</td>
                                <td>
                                    @if ($batch->expiry_status === 'expired')
                                        <span class="badge text-bg-danger">Đã hết hạn</span>
                                    @else
                                        <span class="badge text-bg-warning">Sắp hết hạn</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        @if ($expiryAlerts->hasPages())
            <div class="mt-3">{{ $expiryAlerts->links('pagination::bootstrap-5') }}</div>
        @endif
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="stock-heading">
        <div class="card-header bg-white">
            <h2 id="stock-heading" class="h5 mb-0">Tổng hợp theo vật tư</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Vật tư</th>
                        <th scope="col">Loại</th>
                        <th scope="col">Số lô</th>
                        <th scope="col">Tồn còn hạn</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col" class="text-end">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materials as $material)
                        @php($remaining = (float) ($material->qty_remaining_total ?? 0))
                        <tr>
                            <td>{{ $material->name }}</td>
                            <td>{{ $material->type === 'pesticide' ? 'Thuốc BVTV' : 'Phân bón' }}</td>
                            <td>{{ $material->batches_count }}</td>
                            <td>{{ number_format($remaining, 3, ',', '.') }} {{ $material->unit }}</td>
                            <td>
                                @if ($remaining < 10)
                                    <span class="badge text-bg-warning">Tồn thấp</span>
                                @else
                                    <span class="badge text-bg-success">Đủ tồn</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-success" href="{{ route('officer.inventory.materials.show', $material) }}">Xem lô</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-secondary">Chưa có vật tư trong danh mục.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $materials->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
