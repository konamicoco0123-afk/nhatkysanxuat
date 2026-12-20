<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển cán bộ HTX</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}.</p>
    </x-slot>

    <section aria-label="Chức năng quản lý">
        <div class="row g-3">
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Nông hộ và thửa đất</h2>
                        <p class="text-secondary mb-0">Quản lý thông tin các nông hộ và khu vực sản xuất.</p>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Danh mục vật tư</h2>
                        <p class="text-secondary mb-0">Theo dõi phân bón, thuốc bảo vệ thực vật và thời gian cách ly.</p>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Kho vật tư</h2>
                        <p class="text-secondary mb-0">Quản lý nhập kho, tồn kho và các lô vật tư.</p>
                        <a class="btn btn-outline-success btn-sm mt-3" href="{{ route('officer.inventory.index') }}">Mở kho vật tư</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Theo dõi sản xuất</h2>
                        <p class="text-secondary mb-0">Xem mùa vụ, nhật ký, cảnh báo tuân thủ và lịch sử thay đổi.</p>
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            <a class="btn btn-outline-success btn-sm" href="{{ route('review.seasons.index') }}">Mùa vụ</a>
                            <a class="btn btn-outline-warning btn-sm" href="{{ route('review.alerts.index') }}">Cảnh báo</a>
                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('review.audit-logs.index') }}">Lịch sử</a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</x-app-layout>
