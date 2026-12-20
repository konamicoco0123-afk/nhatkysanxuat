<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Bảng điều khiển nông dân</h1>
        <p class="text-secondary mb-0">Chào {{ auth()->user()->name }}.</p>
    </x-slot>

    @if ($farm)
        <section class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 text-success mb-1">{{ $farm->name }}</h2>
                <p class="text-secondary mb-0">{{ $farm->address }}</p>
            </div>
        </section>

        <section class="mb-4" aria-labelledby="plots-heading">
            <h2 id="plots-heading" class="h4">Thửa đất của nông hộ</h2>
            <div class="row g-3">
                @forelse ($plots as $plot)
                    <div class="col-md-6 col-lg-4">
                        <article class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <h3 class="h5">{{ $plot->name }}</h3>
                                <p class="text-secondary mb-1">Diện tích: {{ number_format((float) $plot->area_m2, 0, ',', '.') }} m²</p>
                                <p class="text-secondary mb-0">Mùa vụ: {{ $plot->seasons_count }}</p>
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <p class="text-secondary">Nông hộ chưa có thửa đất nào.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @else
        <div class="alert alert-warning" role="status">
            Tài khoản chưa được gán vào nông hộ. Vui lòng liên hệ cán bộ HTX.
        </div>
    @endif

    <section aria-labelledby="farmer-menu-heading">
        <h2 id="farmer-menu-heading" class="h4">Chức năng sản xuất</h2>
        <div class="row g-3">
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Mùa vụ</h3>
                        <p class="text-secondary mb-0">Theo dõi mùa vụ và thửa đất đang canh tác.</p>
                        <a class="stretched-link" href="{{ route('farmer.seasons.index') }}">Quản lý mùa vụ</a>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Nhật ký sản xuất</h3>
                        <p class="text-secondary mb-0">Ghi lại hoạt động canh tác theo thời gian.</p>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 text-success">Thu hoạch</h3>
                        <p class="text-secondary mb-0">Quản lý lô sản phẩm và truy xuất nguồn gốc.</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</x-app-layout>
