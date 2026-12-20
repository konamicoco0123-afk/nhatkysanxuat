<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển kiểm định viên</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}. Tài khoản này chỉ có quyền xem.</p>
    </x-slot>

    <section aria-label="Chức năng kiểm định">
        <div class="row g-3">
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Mùa vụ và nhật ký</h2>
                        <p class="text-secondary mb-0">Xem hồ sơ canh tác của các nông hộ.</p>
                        <a class="btn btn-outline-success btn-sm mt-3" href="{{ route('review.seasons.index') }}">Xem mùa vụ</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Cảnh báo tuân thủ</h2>
                        <p class="text-secondary mb-0">Theo dõi các vấn đề cần kiểm tra.</p>
                        <a class="btn btn-outline-warning btn-sm mt-3" href="{{ route('review.alerts.index') }}">Xem cảnh báo</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 text-success">Lịch sử thay đổi</h2>
                        <p class="text-secondary mb-0">Tra cứu nhật ký chỉnh sửa dữ liệu.</p>
                        <a class="btn btn-outline-secondary btn-sm mt-3" href="{{ route('review.audit-logs.index') }}">Xem lịch sử</a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</x-app-layout>
