<x-app-layout>
    @php
        $activityLabels = [
            'sowing' => 'Xuống giống',
            'fertilizing' => 'Bón phân',
            'spraying' => 'Phun thuốc',
            'harvesting' => 'Thu hoạch',
            'other' => 'Hoạt động khác',
        ];
        $backUrl = auth()->user()->hasRole('farmer')
            ? route('farmer.seasons.show', $season)
            : route('review.seasons.show', $season);
    @endphp

    <div class="d-flex flex-wrap gap-2 mb-3 d-print-none">
        <button class="btn btn-success" type="button" onclick="window.print()">In / Lưu PDF</button>
        <a class="btn btn-outline-secondary" href="{{ $backUrl }}">Quay lại</a>
    </div>

    <article class="report-sheet card border-0 shadow-sm">
        <div class="card-body">
            <header class="text-center border-bottom pb-3 mb-4">
                <h1 class="h2 mb-2">Sổ nhật ký sản xuất điện tử</h1>
                <p class="text-secondary mb-0">Hồ sơ sản xuất phục vụ kiểm tra chứng nhận VietGAP</p>
            </header>

            <section class="mb-4" aria-labelledby="season-info-heading">
                <h2 id="season-info-heading" class="h5 border-bottom pb-2">Thông tin mùa vụ</h2>
                <div class="row g-2">
                    <div class="col-12 col-md-6"><strong>Nông hộ:</strong> {{ $season->plot->farm->name }}</div>
                    <div class="col-12 col-md-6"><strong>Địa chỉ nông hộ:</strong> {{ $season->plot->farm->address ?: '—' }}</div>
                    <div class="col-12 col-md-6"><strong>Thửa đất:</strong> {{ $season->plot->name }}</div>
                    <div class="col-12 col-md-6"><strong>Diện tích:</strong> {{ number_format((float) $season->plot->area_m2, 2, ',', '.') }} m²</div>
                    <div class="col-12 col-md-6"><strong>Vị trí thửa:</strong> {{ $season->plot->location ?: '—' }}</div>
                    <div class="col-12 col-md-6"><strong>Cây trồng:</strong> {{ $season->crop->name }}</div>
                    <div class="col-12 col-md-6"><strong>Ngày bắt đầu:</strong> {{ $season->started_at->format('d/m/Y') }}</div>
                    <div class="col-12 col-md-6"><strong>Ngày kết thúc:</strong> {{ $season->ended_at?->format('d/m/Y') ?? 'Chưa kết thúc' }}</div>
                    <div class="col-12"><strong>Trạng thái:</strong> {{ $season->status === 'active' ? 'Đang sản xuất' : 'Đã kết thúc' }}</div>
                </div>
            </section>

            <section class="mb-4" aria-labelledby="diary-heading">
                <h2 id="diary-heading" class="h5 border-bottom pb-2">Nhật ký sản xuất</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle report-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Thời điểm</th>
                                <th scope="col">Loại hoạt động</th>
                                <th scope="col">Vật tư và mã lô</th>
                                <th scope="col">Liều lượng</th>
                                <th scope="col">Ghi chú</th>
                                <th scope="col">Người ghi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($season->diaryEvents as $event)
                                <tr>
                                    <td class="text-nowrap">{{ $event->event_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $activityLabels[$event->type] ?? 'Hoạt động khác' }}</td>
                                    <td>
                                        @if ($event->materialBatch)
                                            {{ $event->materialBatch->material?->name ?? 'Vật tư đã xóa' }}
                                            <br><span class="text-secondary">Lô {{ $event->materialBatch->batch_no }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($event->quantity !== null)
                                            {{ number_format((float) $event->quantity, 3, ',', '.') }}
                                            {{ $event->materialBatch?->material?->unit }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $event->note ?: '—' }}</td>
                                    <td>{{ $event->user?->name ?? 'Tài khoản đã xóa' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-secondary">Chưa có sự kiện nhật ký.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mb-4" aria-labelledby="harvest-heading">
                <h2 id="harvest-heading" class="h5 border-bottom pb-2">Các lô thu hoạch</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle report-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Mã lô</th>
                                <th scope="col">Thời điểm thu hoạch</th>
                                <th scope="col" class="text-end">Sản lượng (kg)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($season->harvestLots as $harvestLot)
                                <tr>
                                    <td>{{ $harvestLot->lot_code }}</td>
                                    <td>{{ $harvestLot->harvested_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-end">{{ number_format((float) $harvestLot->quantity_kg, 3, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-secondary">Chưa có lô thu hoạch.</td></tr>
                            @endforelse
                            <tr class="table-light">
                                <th colspan="2" scope="row">Tổng sản lượng</th>
                                <th class="text-end">{{ number_format((float) $totalHarvestKg, 3, ',', '.') }} kg</th>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mb-4" aria-labelledby="inspections-heading">
                <h2 id="inspections-heading" class="h5 border-bottom pb-2">Tóm tắt biên bản kiểm định</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle report-table">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Ngày kiểm định</th>
                                <th scope="col">Kết quả</th>
                                <th scope="col">Kiểm định viên</th>
                                <th scope="col">Ghi chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($season->inspections as $inspection)
                                <tr>
                                    <td class="text-nowrap">{{ $inspection->inspected_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ [
                                        'passed' => 'Đạt',
                                        'needs_fix' => 'Cần khắc phục',
                                        'failed' => 'Không đạt',
                                    ][$inspection->result] ?? $inspection->result }}</td>
                                    <td>{{ $inspection->inspector?->name ?? 'Tài khoản đã xóa' }}</td>
                                    <td>{{ $inspection->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-secondary">Chưa có biên bản kiểm định.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="report-signatures mt-5" aria-label="Ký xác nhận">
                <div class="row g-3 text-center">
                    <div class="col-4">
                        <strong>Nông hộ</strong>
                        <p class="small text-secondary">(Ký, ghi rõ họ tên)</p>
                        <div class="signature-space"></div>
                    </div>
                    <div class="col-4">
                        <strong>Cán bộ HTX</strong>
                        <p class="small text-secondary">(Ký, ghi rõ họ tên)</p>
                        <div class="signature-space"></div>
                    </div>
                    <div class="col-4">
                        <strong>Kiểm định viên</strong>
                        <p class="small text-secondary">(Ký, ghi rõ họ tên)</p>
                        <div class="signature-space"></div>
                    </div>
                </div>
            </section>
        </div>
    </article>

    <style>
        .report-sheet {
            max-width: 210mm;
            margin-inline: auto;
        }

        .signature-space {
            height: 24mm;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            body,
            .bg-light {
                background: #fff !important;
            }

            .navbar,
            .d-print-none {
                display: none !important;
            }

            main.container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .report-sheet {
                max-width: none;
                margin: 0;
                border: 0 !important;
                box-shadow: none !important;
            }

            .report-sheet .card-body {
                padding: 0;
            }

            .report-table {
                font-size: 8pt;
            }

            .report-table th,
            .report-table td {
                padding: 3px;
            }

            .report-table thead {
                display: table-header-group;
            }

            .report-table tr,
            .report-signatures {
                break-inside: avoid;
            }

            .table-responsive {
                overflow: visible !important;
            }

            .signature-space {
                height: 24mm;
            }
        }
    </style>
</x-app-layout>
