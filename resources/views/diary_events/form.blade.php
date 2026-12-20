<x-app-layout>
    <x-slot name="header">
        <a class="small text-success text-decoration-none" href="{{ route('farmer.seasons.show', $season) }}">← {{ $season->crop->name }} · {{ $season->plot->name }}</a>
        <h1 class="h2 mb-1">{{ $event ? 'Sửa hoạt động sản xuất' : 'Ghi nhận hoạt động sản xuất' }}</h1>
        <p class="text-secondary mb-0">Mùa vụ bắt đầu {{ $season->started_at->format('d/m/Y') }}</p>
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

    <form method="POST" action="{{ $event ? route('farmer.seasons.events.update', [$season, $event]) : route('farmer.seasons.events.store', $season) }}" class="card border-0 shadow-sm">
        @csrf
        @if ($event)
            @method('PUT')
        @endif
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label" for="type">Loại hoạt động <span class="text-danger">*</span></label>
                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                        <option value="sowing" @selected(old('type', $event?->type ?? 'sowing') === 'sowing')>Xuống giống</option>
                        <option value="fertilizing" @selected(old('type', $event?->type) === 'fertilizing')>Bón phân</option>
                        <option value="spraying" @selected(old('type', $event?->type) === 'spraying')>Phun thuốc</option>
                        <option value="other" @selected(old('type', $event?->type) === 'other')>Hoạt động khác</option>
                    </select>
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label" for="event_at">Thời điểm thực hiện <span class="text-danger">*</span></label>
                    <input class="form-control @error('event_at') is-invalid @enderror" id="event_at" type="datetime-local" name="event_at" value="{{ old('event_at', $event?->event_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" required>
                    @error('event_at')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12 col-md-6" id="material-field">
                    <label class="form-label" for="material_batch_id">Lô vật tư <span class="text-danger">*</span></label>
                    <select class="form-select @error('material_batch_id') is-invalid @enderror" id="material_batch_id" name="material_batch_id">
                        <option value="">-- Chọn lô vật tư --</option>
                        @if ($event?->materialBatch && ! $batches->contains('id', $event->material_batch_id))
                            <option value="{{ $event->materialBatch->id }}" data-material-type="{{ $event->materialBatch->material->type }}" selected>
                                {{ $event->materialBatch->material->name }} · {{ $event->materialBatch->batch_no }} (lô cũ)
                            </option>
                        @endif
                        @foreach ($batches as $batch)
                            <option value="{{ $batch->id }}" data-material-type="{{ $batch->material->type }}" @selected((string) old('material_batch_id', $event?->material_batch_id) === (string) $batch->id)>
                                {{ $batch->material->name }} · Lô {{ $batch->batch_no }} · còn {{ number_format((float) $batch->qty_remaining, 3, ',', '.') }} {{ $batch->material->unit }} · HSD {{ $batch->expiry_date->format('d/m/Y') }}
                            </option>
                        @endforeach
                    </select>
                    @error('material_batch_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    @if ($batches->isEmpty())
                        <div class="form-text text-warning">Hiện không có lô vật tư còn hàng, còn hạn và được phép sử dụng.</div>
                    @endif
                </div>
                <div class="col-12 col-md-6" id="quantity-field">
                    <label class="form-label" for="quantity">Liều lượng sử dụng <span class="text-danger">*</span></label>
                    <input class="form-control @error('quantity') is-invalid @enderror" id="quantity" type="number" name="quantity" min="0.001" max="999999999.999" step="0.001" value="{{ old('quantity', $event?->quantity) }}">
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Đơn vị theo vật tư đã chọn; tối đa 3 chữ số thập phân.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="note">Ghi chú</label>
                    <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="3" maxlength="2000">{{ old('note', $event?->note) }}</textarea>
                    @error('note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-end gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('farmer.seasons.show', $season) }}">Hủy</a>
            <button class="btn btn-success" type="submit">{{ $event ? 'Lưu thay đổi' : 'Lưu nhật ký' }}</button>
        </div>
    </form>

    @push('scripts')
        <script>
            const eventType = document.getElementById('type');
            const materialField = document.getElementById('material-field');
            const materialSelect = document.getElementById('material_batch_id');
            const quantityField = document.getElementById('quantity-field');
            const quantityInput = document.getElementById('quantity');

            function updateMaterialFields() {
                const requiresMaterial = ['fertilizing', 'spraying'].includes(eventType.value);
                const requiredMaterialType = eventType.value === 'fertilizing' ? 'fertilizer' : 'pesticide';
                materialField.hidden = !requiresMaterial;
                quantityField.hidden = !requiresMaterial;
                materialSelect.required = requiresMaterial;
                quantityInput.required = requiresMaterial;

                if (!requiresMaterial) {
                    materialSelect.value = '';
                    quantityInput.value = '';
                }

                Array.from(materialSelect.options).forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    option.hidden = requiresMaterial && option.dataset.materialType !== requiredMaterialType;
                });

                if (requiresMaterial && materialSelect.selectedOptions[0]?.hidden) {
                    materialSelect.value = '';
                }
            }

            eventType.addEventListener('change', updateMaterialFields);
            updateMaterialFields();
        </script>
    @endpush
</x-app-layout>
