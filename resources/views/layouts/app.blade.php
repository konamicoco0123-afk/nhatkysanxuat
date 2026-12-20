<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Nhật ký sản xuất VietGAP') }}</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <nav class="navbar navbar-expand-lg navbar-dark bg-success">
            <div class="container">
                <a class="navbar-brand fw-semibold" href="/">Nhật ký sản xuất VietGAP</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Mở menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="mainNavigation">
                    <div class="navbar-nav me-auto">
                        <a class="nav-link" href="/">Trang chủ</a>
                        @auth
                            <a class="nav-link" href="{{ route('dashboard') }}">Bảng điều khiển</a>
                            @if (auth()->user()->hasRole('farmer', 'officer'))
                                <a class="nav-link" href="{{ route('profile.edit') }}">Tài khoản</a>
                            @endif
                            @if (auth()->user()->hasRole('officer'))
                                <a class="nav-link" href="{{ route('officer.farms.index') }}">Nông hộ</a>
                                <a class="nav-link" href="{{ route('officer.plots.index') }}">Thửa đất</a>
                                <a class="nav-link" href="{{ route('officer.crops.index') }}">Cây trồng</a>
                                <a class="nav-link" href="{{ route('officer.materials.index') }}">Vật tư</a>
                                <a class="nav-link" href="{{ route('officer.inventory.index') }}">Kho vật tư</a>
                            @endif
                            @if (auth()->user()->hasRole('officer', 'inspector'))
                                <a class="nav-link" href="{{ route('review.seasons.index') }}">Mùa vụ</a>
                                <a class="nav-link" href="{{ route('review.alerts.index') }}">Cảnh báo</a>
                                <a class="nav-link" href="{{ route('review.audit-logs.index') }}">Lịch sử thay đổi</a>
                            @endif
                            @if (auth()->user()->hasRole('farmer'))
                                <a class="nav-link" href="{{ route('farmer.plots.index') }}">Thửa đất</a>
                                <a class="nav-link" href="{{ route('farmer.seasons.index') }}">Mùa vụ & nhật ký</a>
                            @endif
                        @endauth
                    </div>
                    <div class="navbar-nav align-items-lg-center gap-lg-2">
                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="btn btn-outline-light btn-sm" type="submit">Đăng xuất</button>
                            </form>
                        @else
                            <a class="nav-link" href="{{ route('login') }}">Đăng nhập</a>
                            <a class="btn btn-light btn-sm text-success" href="{{ route('register') }}">Đăng ký</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        <main class="container py-4">
            @isset($header)
                <header class="mb-4">
                    {{ $header }}
                </header>
            @endisset
            {{ $slot }}
        </main>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
        @stack('scripts')
    </body>
</html>
