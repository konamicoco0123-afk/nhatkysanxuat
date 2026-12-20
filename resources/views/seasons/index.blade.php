<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <h1 class="h2 mb-1">Mùa vụ và nhật ký</h1>
                <p class="text-secondary mb-0">Theo dõi quy trình sản xuất của nông hộ theo từng mùa vụ.</p>
            </div>
            <a class="btn btn-success" href="{{ route('farmer.seasons.create') }}">Tạo mùa vụ</a>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Thửa đất</th>
                        <th scope="col">Cây trồng</th>
                        <th scope="col">Ngày bắt đầu</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Sự kiện</th>
                        <th scope="col" class="text-end">Nhật ký</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seasons as $season)
                        <tr>
                            <td>{{ $season->plot->name }}</td>
                            <td>{{ $season->crop->name }}</td>
                            <td>{{ $season->started_at->format('d/m/Y') }}</td>
                            <td>
                                @if ($season->status === 'active')
                                    <span class="badge text-bg-success">Đang sản xuất</span>
                                @else
                                    <span class="badge text-bg-secondary">Đã kết thúc</span>
                                @endif
                            </td>
                            <td>{{ $season->diary_events_count }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-success" href="{{ route('farmer.seasons.show', $season) }}">Xem nhật ký</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-secondary">Nông hộ chưa có mùa vụ nào.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $seasons->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
