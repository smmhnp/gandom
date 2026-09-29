@props([
    'variant' => 'neutral',
    'size' => 'md',
])

<app-badge variant="{{ $variant }}" size="{{ $size }}" {{ $attributes }}>
    {{ $slot }}
</app-badge>
