<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Mùa vụ và nhật ký sản xuất</h1>
        <p class="text-secondary mb-0">Tra cứu hồ sơ sản xuất của tất cả nông hộ ở chế độ chỉ đọc.</p>
    </x-slot>

    <form method="GET" action="{{ route('review.seasons.index') }}" class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="farm_id">Nông hộ</label>
                    <select class="form-select" id="farm_id" name="farm_id">
                        <option value="">Tất cả nông hộ</option>
                        @foreach ($farms as $farm)
                            <option value="{{ $farm->id }}" @selected(($filters['farm_id'] ?? '') == $farm->id)>{{ $farm->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="crop_id">Cây trồng</label>
                    <select class="form-select" id="crop_id" name="crop_id">
                        <option value="">Tất cả cây trồng</option>
                        @foreach ($crops as $crop)
                            <option value="{{ $crop->id }}" @selected(($filters['crop_id'] ?? '') == $crop->id)>{{ $crop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Trạng thái</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Tất cả trạng thái</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Đang sản xuất</option>
                        <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Đã kết thúc</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-success flex-grow-1" type="submit">Lọc</button>
                    <a class="btn btn-outline-secondary" href="{{ route('review.seasons.index') }}">Xóa lọc</a>
                </div>
            </div>
        </div>
    </form>

    <section class="card border-0 shadow-sm" aria-labelledby="seasons-heading">
        <div class="card-header bg-white">
            <h2 id="seasons-heading" class="h5 mb-0">Danh sách mùa vụ</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Nông hộ</th>
                        <th scope="col">Thửa đất</th>
                        <th scope="col">Cây trồng</th>
                        <th scope="col">Ngày bắt đầu</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Sự kiện</th>
                        <th scope="col" class="text-end">Hồ sơ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($seasons as $season)
                        <tr>
                            <td>{{ $season->plot->farm->name }}</td>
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
                                <a class="btn btn-sm btn-outline-success" href="{{ route('review.seasons.show', $season) }}">Xem nhật ký</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-4 text-center text-secondary">Không tìm thấy mùa vụ phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">{{ $seasons->links('pagination::bootstrap-5') }}</div>
</x-app-layout>
