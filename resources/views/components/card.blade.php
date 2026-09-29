@props([
    'title' => null,
    'subtitle' => null,
    'action' => null,
    'footer' => null,
    'padding' => true,
])

<app-card
    @if($title) title="{{ $title }}" @endif
    @if($subtitle) subtitle="{{ $subtitle }}" @endif
    :padding="{{ $padding ? 'true' : 'false' }}"
    {{ $attributes }}
>
    @if ($action)
        <template #action>
            {{ $action }}
        </template>
    @endif

    {{ $slot }}

    @if ($footer)
        <template #footer>
            {{ $footer }}
        </template>
    @endif
</app-card>
