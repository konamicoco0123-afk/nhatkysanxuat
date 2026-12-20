@props(['name', 'show' => false, 'maxWidth' => '2xl', 'focusable' => false])

@php
$dialogSize = [
    'sm' => 'modal-sm',
    'md' => '',
    'lg' => 'modal-lg',
    'xl' => 'modal-xl',
    '2xl' => '',
][$maxWidth];
@endphp

<div
    class="modal fade"
    id="{{ $name }}"
    tabindex="-1"
    aria-labelledby="{{ $name }}-title"
    aria-hidden="true"
    @if ($show) data-bs-show-on-load @endif
>
    <div class="modal-dialog {{ $dialogSize }} modal-dialog-centered">
        {{ $slot }}
    </div>
</div>
