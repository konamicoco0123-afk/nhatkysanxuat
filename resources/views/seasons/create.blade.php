<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Tạo mùa vụ</h1>
        <p class="text-secondary mb-0">Chọn thửa đất thuộc nông hộ và cây trồng cho mùa vụ mới.</p>
    </x-slot>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-2">Vui lòng kiểm tra lại thông tin:</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($plots->isEmpty() || $crops->isEmpty())
        <div class="alert alert-warning" role="status">
            @if ($plots->isEmpty())
                Nông hộ chưa có thửa đất. Vui lòng thêm thửa đất trước khi tạo mùa vụ.
            @else
                Chưa có cây trồng trong danh mục. Vui lòng liên hệ cán bộ HTX.
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('farmer.seasons.store') }}" class="card border-0 shadow-sm">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="plot_id">Thửa đất <span class="text-danger">*</span></label>
                        <select class="form-select @error('plot_id') is-invalid @enderror" id="plot_id" name="plot_id" required>
                            <option value="">-- Chọn thửa đất --</option>
                            @foreach ($plots as $plot)
                                <option value="{{ $plot->id }}" @selected((string) old('plot_id') === (string) $plot->id)>{{ $plot->name }}</option>
                            @endforeach
                        </select>
                        @error('plot_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="crop_id">Cây trồng <span class="text-danger">*</span></label>
                        <select class="form-select @error('crop_id') is-invalid @enderror" id="crop_id" name="crop_id" required>
                            <option value="">-- Chọn cây trồng --</option>
                            @foreach ($crops as $crop)
                                <option value="{{ $crop->id }}" @selected((string) old('crop_id') === (string) $crop->id)>{{ $crop->name }}</option>
                            @endforeach
                        </select>
                        @error('crop_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="started_at">Ngày bắt đầu <span class="text-danger">*</span></label>
                        <input class="form-control @error('started_at') is-invalid @enderror" id="started_at" type="date" name="started_at" value="{{ old('started_at', today()->toDateString()) }}" required>
                        @error('started_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('farmer.seasons.index') }}">Hủy</a>
                <button class="btn btn-success" type="submit">Lưu mùa vụ</button>
            </div>
        </form>
    @endif
</x-app-layout>
