@props(['active'])

<a {{ $attributes->class(['nav-link', 'active' => $active ?? false]) }}>
    {{ $slot }}
</a>
