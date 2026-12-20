<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <h1 class="h2 mb-0">{{ $title }}</h1>
            @if ($canCreate)
                <a class="btn btn-success" href="{{ route($routePrefix . '.' . $resource . '.create') }}">
                    Thêm mới
                </a>
            @endif
        </div>
    </x-slot>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <section class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col">{{ $column['label'] }}</th>
                        @endforeach
                        @if ($canManage)
                            <th scope="col" class="text-end">Thao tác</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            @foreach ($columns as $column)
                                @php($value = data_get($item, $column['key']))
                                <td>
                                    @switch($column['type'] ?? null)
                                        @case('area')
                                            {{ number_format((float) $value, 2, ',', '.') }}
                                            @break
                                        @case('material_type')
                                            {{ $value === 'pesticide' ? 'Thuốc bảo vệ thực vật' : 'Phân bón' }}
                                            @break
                                        @case('allowed')
                                            <span class="badge {{ $value ? 'text-bg-success' : 'text-bg-secondary' }}">
                                                {{ $value ? 'Được phép' : 'Không được phép' }}
                                            </span>
                                            @break
                                        @default
                                            {{ $value ?? '—' }}
                                    @endswitch
                                </td>
                            @endforeach
                            @if ($canManage)
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-success" href="{{ route($routePrefix . '.' . $resource . '.edit', $item) }}">Sửa</a>
                                    <form class="d-inline" method="POST" action="{{ route($routePrefix . '.' . $resource . '.destroy', $item) }}" onsubmit="return confirm('Bạn có chắc muốn xóa mục này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + ($canManage ? 1 : 0) }}" class="py-4 text-center text-secondary">
                                Chưa có dữ liệu.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-3">
        {{ $items->links('pagination::bootstrap-5') }}
    </div>
</x-app-layout>
