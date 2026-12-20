<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('farmer.seasons.show', $season) }}">← {{ $season->crop->name }} · {{ $season->plot->name }}</a>
                <h1 class="h2 mb-1">Lô thu hoạch {{ $harvestLot->lot_code }}</h1>
                <p class="text-secondary mb-0">{{ $season->plot->farm->name }} · {{ $season->plot->name }}</p>
            </div>
            <div id="print-controls" class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-success" href="{{ $traceUrl }}" target="_blank" rel="noopener">Xem trang truy xuất</a>
                <button class="btn btn-success" id="print-label" type="button">In nhãn</button>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="row g-4 align-items-start">
        <div class="col-12 col-lg-7">
            <section class="card border-0 shadow-sm" aria-labelledby="lot-details-heading">
                <div class="card-body">
                    <h2 id="lot-details-heading" class="h5">Thông tin thu hoạch</h2>
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Mã lô</dt>
                        <dd class="col-sm-7">{{ $harvestLot->lot_code }}</dd>
                        <dt class="col-sm-5">Sản phẩm</dt>
                        <dd class="col-sm-7">{{ $season->crop->name }}</dd>
                        <dt class="col-sm-5">Nông hộ</dt>
                        <dd class="col-sm-7">{{ $season->plot->farm->name }}</dd>
                        <dt class="col-sm-5">Thửa đất</dt>
                        <dd class="col-sm-7">{{ $season->plot->name }}</dd>
                        <dt class="col-sm-5">Ngày thu hoạch</dt>
                        <dd class="col-sm-7">{{ $harvestLot->harvested_at->format('d/m/Y H:i') }}</dd>
                        <dt class="col-sm-5">Sản lượng</dt>
                        <dd class="col-sm-7">{{ number_format((float) $harvestLot->quantity_kg, 3, ',', '.') }} kg</dd>
                    </dl>
                </div>
            </section>
            <p class="small text-secondary mt-3 mb-0">Mã QR dẫn đến trang truy xuất công khai của lô này.</p>
        </div>
        <div class="col-12 col-lg-5">
            <section class="card border-0 shadow-sm text-center" aria-labelledby="qr-heading">
                <div class="card-body">
                    <h2 id="qr-heading" class="h5">Mã QR truy xuất</h2>
                    <div class="mx-auto qr-preview">{{ $qrCodeSvg }}</div>
                    <a class="small text-break" href="{{ $traceUrl }}">{{ $traceUrl }}</a>
                </div>
            </section>
        </div>
    </div>

    <section id="lot-label" class="label-preview mx-auto mt-4" aria-label="Nhãn lô thu hoạch">
        <div class="label-qr">{{ $qrCodeSvg }}</div>
        <div class="label-details">
            <strong class="label-code">{{ $harvestLot->lot_code }}</strong>
            <span>{{ $season->crop->name }}</span>
            <span>{{ $season->plot->farm->name }}</span>
            <span>{{ $harvestLot->harvested_at->format('d/m/Y') }}</span>
        </div>
    </section>

    <style>
        .qr-preview svg {
            max-width: 100%;
            height: auto;
        }

        .label-preview {
            align-items: center;
            background: #fff;
            border: 1px dashed #6c757d;
            display: flex;
            gap: 3mm;
            max-width: 100%;
            min-height: 45mm;
            padding: 3mm;
            width: 70mm;
        }

        .label-qr {
            flex: 0 0 36mm;
            line-height: 0;
        }

        .label-qr svg {
            height: auto;
            max-width: 100%;
            width: 36mm;
        }

        .label-details {
            display: flex;
            flex-direction: column;
            font-size: 7pt;
            gap: 1.5mm;
            overflow-wrap: anywhere;
        }

        .label-code {
            font-size: 8pt;
        }

        @media print {
            @page {
                margin: 0;
                size: 70mm 45mm;
            }

            body * {
                visibility: hidden !important;
            }

            #lot-label,
            #lot-label * {
                visibility: visible !important;
            }

            #lot-label {
                border: 0;
                height: 45mm;
                left: 0;
                margin: 0;
                max-width: none;
                padding: 2mm;
                position: absolute;
                top: 0;
                width: 70mm;
            }
        }
    </style>

    @push('scripts')
        <script>
            document.getElementById('print-label').addEventListener('click', () => window.print());
        </script>
    @endpush
</x-app-layout>
