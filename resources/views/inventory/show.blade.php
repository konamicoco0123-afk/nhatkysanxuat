<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('officer.inventory.index') }}">← Tồn kho</a>
                <h1 class="h2 mb-1">{{ $material->name }}</h1>
                <p class="text-secondary mb-0">
                    {{ $material->type === 'pesticide' ? 'Thuốc bảo vệ thực vật' : 'Phân bón' }} · Đơn vị: {{ $material->unit }}
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-success" href="{{ route('officer.inventory.movements') }}">Lịch sử nhập/xuất</a>
                <a class="btn btn-success" href="{{ route('officer.inventory.receive') }}">Nhập kho</a>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="card border-0 shadow-sm" aria-labelledby="batch-heading">
        <div class="card-header bg-white">
            <h2 id="batch-heading" class="h5 mb-0">Các lô vật tư</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Mã lô</th>
                        <th scope="col">Nhà cung cấp</th>
                        <th scope="col">Hạn sử dụng</th>
                        <th scope="col">Tình trạng</th>
                        <th scope="col">Đã nhập</th>
                        <th scope="col">Còn lại</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>{{ $batch->batch_no }}</td>
                            <td>{{ $batch->supplier }}</td>
                            <td>{{ $batch->expiry_date->format('d/m/Y') }}</td>
                            <td>
                                @if ($batch->expiry_status === 'expired')
                                    <span class="badge text-bg-danger">Đã hết hạn</span>
                                @elseif ($batch->expiry_status === 'expiring')
                                    <span class="badge text-bg-warning">Sắp hết hạn</span>
                                @else
                                    <span class="badge text-bg-success">Còn hạn</span>
                                @endif
                            </td>
                            <td>{{ number_format((float) $batch->qty_in, 3, ',', '.') }} {{ $material->unit }}</td>
                            <td>{{ number_format((float) $batch->qty_remaining, 3, ',', '.') }} {{ $material->unit }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-secondary">Vật tư này chưa có lô trong kho.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $batches->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
