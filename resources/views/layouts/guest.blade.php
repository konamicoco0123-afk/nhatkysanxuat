<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Nhật ký sản xuất VietGAP') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        <main class="container min-vh-100 d-flex align-items-center py-4">
            <div class="row justify-content-center w-100">
                <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                    <a class="d-block text-center text-success fw-semibold fs-4 text-decoration-none mb-4" href="/">
                        Nhật ký sản xuất VietGAP
                    </a>
                    <div class="card shadow-sm">
                        <div class="card-body p-4 p-sm-5">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </body>
</html>
