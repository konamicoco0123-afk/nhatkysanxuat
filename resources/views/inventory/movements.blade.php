<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('officer.inventory.index') }}">← Tồn kho</a>
                <h1 class="h2 mb-0">Lịch sử nhập/xuất kho</h1>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('officer.inventory.export-movements') }}">Tải CSV lịch sử nhập/xuất</a>
                <a class="btn btn-success" href="{{ route('officer.inventory.receive') }}">Nhập kho</a>
            </div>
        </div>
    </x-slot>

    <section class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Thời điểm</th>
                        <th scope="col">Vật tư</th>
                        <th scope="col">Mã lô</th>
                        <th scope="col">Loại phiếu</th>
                        <th scope="col">Số lượng</th>
                        <th scope="col">Nguồn</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ $movement->moved_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->materialBatch->material->name }}</td>
                            <td>{{ $movement->materialBatch->batch_no }}</td>
                            <td>
                                @if ($movement->type === 'in')
                                    @if ($movement->diary_event_id)
                                        <span class="badge text-bg-info">Hoàn kho</span>
                                    @else
                                        <span class="badge text-bg-success">Nhập kho</span>
                                    @endif
                                @else
                                    <span class="badge text-bg-primary">Xuất kho</span>
                                @endif
                            </td>
                            <td>{{ number_format((float) $movement->qty, 3, ',', '.') }} {{ $movement->materialBatch->material->unit }}</td>
                            <td>
                                @if ($movement->diary_event_id)
                                    Nhật ký #{{ $movement->diary_event_id }}
                                @elseif ($movement->type === 'in')
                                    Phiếu nhập kho
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-secondary">Chưa có giao dịch kho.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $movements->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
