<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-1">Nhập kho vật tư</h1>
        <p class="text-secondary mb-0">Lưu thông tin lô và tự động ghi phiếu nhập kho.</p>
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

    @if ($materials->isEmpty())
        <div class="alert alert-warning" role="status">
            Chưa có vật tư để nhập kho.
            <a class="alert-link" href="{{ route('officer.materials.create') }}">Thêm vật tư vào danh mục</a>
            trước khi lập phiếu nhập.
        </div>
    @else
        <form method="POST" action="{{ route('officer.inventory.store') }}" class="card border-0 shadow-sm">
            @csrf
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="material_id">Vật tư <span class="text-danger">*</span></label>
                        <select class="form-select @error('material_id') is-invalid @enderror" id="material_id" name="material_id" required>
                            <option value="">-- Chọn vật tư --</option>
                            @foreach ($materials as $material)
                                <option value="{{ $material->id }}" @selected((string) old('material_id') === (string) $material->id)>
                                    {{ $material->name }} ({{ $material->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('material_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="supplier">Nhà cung cấp <span class="text-danger">*</span></label>
                        <input class="form-control @error('supplier') is-invalid @enderror" id="supplier" name="supplier" value="{{ old('supplier') }}" maxlength="255" required>
                        @error('supplier')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="batch_no">Mã lô <span class="text-danger">*</span></label>
                        <input class="form-control @error('batch_no') is-invalid @enderror" id="batch_no" name="batch_no" value="{{ old('batch_no') }}" maxlength="255" required>
                        @error('batch_no')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="expiry_date">Hạn sử dụng <span class="text-danger">*</span></label>
                        <input class="form-control @error('expiry_date') is-invalid @enderror" id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" min="{{ $minimumExpiryDate }}" required>
                        @error('expiry_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="qty">Số lượng nhập <span class="text-danger">*</span></label>
                        <input class="form-control @error('qty') is-invalid @enderror" id="qty" type="number" name="qty" value="{{ old('qty') }}" min="0.001" max="999999999.999" step="0.001" required>
                        @error('qty')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Số lượng phải lớn hơn 0, tối đa 3 chữ số thập phân.</div>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('officer.inventory.index') }}">Hủy</a>
                <button class="btn btn-success" type="submit">Lưu phiếu nhập</button>
            </div>
        </form>
    @endif
</x-app-layout>
