@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
])

<app-button
    variant="{{ $variant }}"
    size="{{ $size }}"
    @if($href) href="{{ $href }}" @endif
    type="{{ $type }}"
    @if($icon) icon="{{ $icon }}" @endif
    {{ $attributes }}
>
    {{ $slot }}
</app-button>
