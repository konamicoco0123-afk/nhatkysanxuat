<x-app-layout>
    <section class="bg-white rounded-3 shadow-sm p-4 p-md-5 mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <p class="text-success fw-semibold mb-2">Sản xuất minh bạch - Nông sản an toàn</p>
                <h1 class="display-6 fw-bold">Nhật ký sản xuất nông nghiệp điện tử</h1>
                <p class="lead text-secondary mb-4">
                    Theo dõi mùa vụ, vật tư và lịch sử canh tác theo định hướng VietGAP, sẵn sàng truy xuất nguồn gốc.
                </p>
                <a class="btn btn-success btn-lg" href="{{ route('register') }}">Bắt đầu sử dụng</a>
                <a class="btn btn-outline-success btn-lg ms-2" href="{{ route('login') }}">Đăng nhập</a>
            </div>
            <div class="col-lg-4">
                <div class="border-start border-success border-4 ps-3">
                    <h2 class="h5">Quản lý trên một nền tảng</h2>
                    <p class="text-secondary mb-0">Nhật ký mùa vụ, kho vật tư và truy xuất từng lô nông sản.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-3" aria-label="Chức năng chính">
        <div class="col-md-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 text-success">Nhật ký mùa vụ</h2>
                    <p class="text-secondary mb-0">Ghi lại xuống giống, chăm sóc, bón phân và phun thuốc theo dòng thời gian.</p>
                </div>
            </article>
        </div>
        <div class="col-md-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 text-success">Kho vật tư</h2>
                    <p class="text-secondary mb-0">Theo dõi lô vật tư, hạn sử dụng và lượng tồn trong quá trình sản xuất.</p>
                </div>
            </article>
        </div>
        <div class="col-md-4">
            <article class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 text-success">Truy xuất nguồn gốc</h2>
                    <p class="text-secondary mb-0">Kết nối thông tin canh tác và thu hoạch với mã QR trên nhãn sản phẩm.</p>
                </div>
            </article>
        </div>
    </section>
</x-app-layout>
