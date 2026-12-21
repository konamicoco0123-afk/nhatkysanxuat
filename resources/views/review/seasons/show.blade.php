<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <a class="small text-success text-decoration-none" href="{{ route('review.seasons.index') }}">← Danh sách mùa vụ</a>
                <h1 class="h2 mb-1">{{ $season->crop->name }} · {{ $season->plot->name }}</h1>
                <p class="text-secondary mb-0">{{ $season->plot->farm->name }} · Bắt đầu {{ $season->started_at->format('d/m/Y') }}</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-outline-success" href="{{ route('review.seasons.report', $season) }}">Xuất sổ nhật ký (PDF)</a>
                @if (auth()->user()->hasRole('officer'))
                    <span class="badge text-bg-info align-self-start align-self-sm-center">Chế độ chỉ xem</span>
                @else
                    <span class="badge text-bg-info align-self-start align-self-sm-center">Chỉ xem nhật ký</span>
                @endif
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card border-0 shadow-sm mb-4" aria-labelledby="inspections-heading">
        <div class="card-header bg-white">
            <h2 id="inspections-heading" class="h5 mb-0">Biên bản kiểm định</h2>
        </div>
        <div class="list-group list-group-flush">
            @forelse ($season->inspections as $inspection)
                @php
                    $inspectionStyles = [
                        'passed' => ['label' => 'Đạt', 'class' => 'success'],
                        'needs_fix' => ['label' => 'Cần khắc phục', 'class' => 'warning'],
                        'failed' => ['label' => 'Không đạt', 'class' => 'danger'],
                    ];
                    $inspectionStyle = $inspectionStyles[$inspection->result] ?? ['label' => $inspection->result, 'class' => 'secondary'];
                @endphp
                <article class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                        <div>
                            <span class="badge text-bg-{{ $inspectionStyle['class'] }}">{{ $inspectionStyle['label'] }}</span>
                            <span class="text-secondary ms-1">{{ $inspection->inspected_at->format('d/m/Y H:i') }}</span>
                            <p class="small text-secondary mt-2 mb-1">Kiểm định viên: {{ $inspection->inspector?->name ?? 'Tài khoản đã xóa' }}</p>
                            @if ($inspection->notes)
                                <p class="mb-0">{{ $inspection->notes }}</p>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="list-group-item text-secondary">Chưa có biên bản kiểm định cho mùa vụ này.</div>
            @endforelse
        </div>
    </section>

    @if (auth()->user()->hasRole('inspector'))
        <section class="card border-0 shadow-sm mb-4" aria-labelledby="inspection-form-heading">
            <div class="card-header bg-white">
                <h2 id="inspection-form-heading" class="h5 mb-0">Lập biên bản kiểm định</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('inspector.seasons.inspections.store', $season) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="result">Kết quả kiểm định</label>
                            <select class="form-select @error('result') is-invalid @enderror" id="result" name="result" required>
                                <option value="">Chọn kết quả</option>
                                <option value="passed" @selected(old('result') === 'passed')>Đạt</option>
                                <option value="needs_fix" @selected(old('result') === 'needs_fix')>Cần khắc phục</option>
                                <option value="failed" @selected(old('result') === 'failed')>Không đạt</option>
                            </select>
                            @error('result')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="inspected_at">Thời điểm kiểm định</label>
                            <input class="form-control @error('inspected_at') is-invalid @enderror" id="inspected_at" name="inspected_at" type="datetime-local" value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
                            @error('inspected_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Ghi chú (bắt buộc nếu cần khắc phục hoặc không đạt)</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <button class="btn btn-success" type="submit">Lưu biên bản kiểm định</button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    @endif

    <section aria-labelledby="timeline-heading">
        <h2 id="timeline-heading" class="h4 mb-3">Dòng thời gian sản xuất</h2>
        @forelse ($timeline as $activity)
            @php
                $isHarvestLot = $activity instanceof \App\Models\HarvestLot;
                $eventStyles = [
                    'sowing' => ['label' => 'Xuống giống', 'icon' => '🌱', 'class' => 'success'],
                    'fertilizing' => ['label' => 'Bón phân', 'icon' => '🧪', 'class' => 'primary'],
                    'spraying' => ['label' => 'Phun thuốc', 'icon' => '🛡️', 'class' => 'warning'],
                    'harvesting' => ['label' => 'Thu hoạch', 'icon' => '🧺', 'class' => 'success'],
                    'other' => ['label' => 'Hoạt động khác', 'icon' => '📝', 'class' => 'secondary'],
                ];
                $style = $eventStyles[$isHarvestLot ? 'harvesting' : $activity->type] ?? $eventStyles['other'];
            @endphp
            <article class="card border-0 shadow-sm mb-3 border-start border-4 border-{{ $style['class'] }}">
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="fs-4" aria-hidden="true">{{ $style['icon'] }}</span>
                                <h3 class="h5 mb-0">{{ $style['label'] }}</h3>
                                <span class="badge text-bg-{{ $style['class'] }}">
                                    {{ ($isHarvestLot ? $activity->harvested_at : $activity->event_at)->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            @if ($isHarvestLot)
                                <p class="mb-0">
                                    <strong>{{ $activity->lot_code }}</strong>
                                    · {{ number_format((float) $activity->quantity_kg, 3, ',', '.') }} kg
                                </p>
                            @elseif ($activity->materialBatch?->material)
                                <p class="mb-2">
                                    <strong>{{ $activity->materialBatch->material->name }}</strong>
                                    · {{ number_format((float) $activity->quantity, 3, ',', '.') }} {{ $activity->materialBatch->material->unit }}
                                    · Lô {{ $activity->materialBatch->batch_no }}
                                </p>
                            @endif
                            @if (! $isHarvestLot && $activity->note)
                                <p class="text-secondary mb-0">{{ $activity->note }}</p>
                            @endif
                        </div>
                        @unless ($isHarvestLot)
                            <span class="small text-secondary">Ghi bởi {{ $activity->user?->name ?? 'Tài khoản đã xóa' }}</span>
                        @endunless
                    </div>
                </div>
            </article>
        @empty
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center text-secondary">Mùa vụ chưa có sự kiện nhật ký.</div>
            </div>
        @endforelse
    </section>
</x-app-layout>
