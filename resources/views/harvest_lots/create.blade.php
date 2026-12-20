<x-app-layout>
    <x-slot name="header">
        <a class="small text-success text-decoration-none" href="{{ route('farmer.seasons.show', $season) }}">← {{ $season->crop->name }} · {{ $season->plot->name }}</a>
        <h1 class="h2 mb-1">Tạo lô thu hoạch</h1>
        <p class="text-secondary mb-0">Ghi nhận ngày thu hoạch và sản lượng cho mùa vụ.</p>
    </x-slot>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-2">Không thể tạo lô thu hoạch:</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($withholdingPeriod)
        <div class="alert alert-warning" role="status">
            Lần phun quyết định thời gian cách ly: {{ $withholdingPeriod['last_sprayed_at']->format('d/m/Y') }}.
            Thời gian cách ly của thuốc {{ $withholdingPeriod['material_name'] }}: {{ $withholdingPeriod['phi_days'] }} ngày.
            Có thể thu hoạch từ {{ $withholdingPeriod['required_date']->format('d/m/Y') }}.
        </div>
    @else
        <div class="alert alert-info" role="status">Mùa vụ chưa có lần phun thuốc cần áp dụng thời gian cách ly.</div>
    @endif

    <form method="POST" action="{{ route('farmer.seasons.harvest-lots.store', $season) }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="harvested_at">Thời điểm thu hoạch <span class="text-danger">*</span></label>
                    <input
                        class="form-control @error('harvested_at') is-invalid @enderror"
                        id="harvested_at"
                        type="datetime-local"
                        name="harvested_at"
                        value="{{ old('harvested_at', now()->format('Y-m-d\TH:i')) }}"
                        @if ($withholdingPeriod) min="{{ $withholdingPeriod['required_date']->format('Y-m-d\TH:i') }}" @endif
                        required
                    >
                    @error('harvested_at')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="quantity_kg">Sản lượng (kg) <span class="text-danger">*</span></label>
                    <input class="form-control @error('quantity_kg') is-invalid @enderror" id="quantity_kg" type="number" name="quantity_kg" min="0.001" max="999999999.999" step="0.001" value="{{ old('quantity_kg') }}" required>
                    @error('quantity_kg')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('farmer.seasons.show', $season) }}">Hủy</a>
            <button class="btn btn-success" type="submit">Tạo lô và mã QR</button>
        </div>
    </form>
</x-app-layout>
