<x-app-layout>
    <x-slot name="header">
        <h1 class="h2 mb-0">{{ $title }}</h1>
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

    <form method="POST" action="{{ $action }}" class="card border-0 shadow-sm">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="card-body">
            <div class="row g-3">
                @foreach ($fields as $field)
                    @php($fieldValue = old($field['name'], data_get($record ?? null, $field['name'], $field['default'] ?? '')))
                    @if (($field['type'] ?? null) === 'checkbox')
                        <div class="col-12">
                            <input type="hidden" name="{{ $field['name'] }}" value="0">
                            <div class="form-check">
                                <input
                                    class="form-check-input @error($field['name']) is-invalid @enderror"
                                    id="{{ $field['name'] }}"
                                    type="checkbox"
                                    name="{{ $field['name'] }}"
                                    value="1"
                                    @checked((bool) $fieldValue)
                                >
                                <label class="form-check-label" for="{{ $field['name'] }}">{{ $field['label'] }}</label>
                                @error($field['name'])
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    @else
                        <div
                            class="col-12 col-md-6 {{ ($field['conditional'] ?? null) === 'pesticide' && ($fieldValue === '' || ($record->type ?? null) !== 'pesticide') ? 'd-none' : '' }}"
                            @if (($field['conditional'] ?? null) === 'pesticide') id="phi-days-field" @endif
                        >
                            <label class="form-label" for="{{ $field['name'] }}">{{ $field['label'] }} @if ($field['required'] ?? false)<span class="text-danger">*</span>@endif</label>

                            @if (($field['type'] ?? null) === 'textarea')
                                <textarea
                                    class="form-control @error($field['name']) is-invalid @enderror"
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    rows="3"
                                    @required($field['required'] ?? false)
                                >{{ $fieldValue }}</textarea>
                            @elseif (($field['type'] ?? null) === 'select')
                                <select
                                    class="form-select @error($field['name']) is-invalid @enderror"
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    @required($field['required'] ?? false)
                                >
                                    <option value="">-- Chọn {{ mb_strtolower($field['label']) }} --</option>
                                    @foreach ($field['options'] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $fieldValue === (string) $optionValue)>
                                            {{ $optionLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input
                                    class="form-control @error($field['name']) is-invalid @enderror"
                                    id="{{ $field['name'] }}"
                                    type="{{ $field['type'] ?? 'text' }}"
                                    name="{{ $field['name'] }}"
                                    value="{{ $fieldValue }}"
                                    @foreach (['step', 'min', 'max'] as $attribute)
                                        @if (isset($field[$attribute])) {{ $attribute }}="{{ $field[$attribute] }}" @endif
                                    @endforeach
                                    @required($field['required'] ?? false)
                                    @if (($field['conditional'] ?? null) === 'pesticide' && $fieldValue === '') disabled @endif
                                >
                            @endif

                            @error($field['name'])
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="card-footer bg-white d-flex flex-column flex-sm-row gap-2 justify-content-end">
            <a class="btn btn-outline-secondary" href="{{ $indexRoute }}">Hủy</a>
            <button class="btn btn-success" type="submit">{{ $submitLabel }}</button>
        </div>
    </form>

    @if ($resource === 'materials')
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const materialType = document.getElementById('type');
                    const phiDaysField = document.getElementById('phi-days-field');

                    if (!materialType || !phiDaysField) {
                        return;
                    }

                    const phiDaysInput = phiDaysField.querySelector('input');
                    const updatePhiDaysVisibility = function () {
                        const isPesticide = materialType.value === 'pesticide';

                        phiDaysField.classList.toggle('d-none', !isPesticide);
                        phiDaysInput.disabled = !isPesticide;
                        phiDaysInput.required = isPesticide;

                        if (!isPesticide) {
                            phiDaysInput.value = '';
                        }
                    };

                    materialType.addEventListener('change', updatePhiDaysVisibility);
                    updatePhiDaysVisibility();
                });
            </script>
        @endpush
    @endif
</x-app-layout>
