@props([
    'title' => 'موردی یافت نشد',
    'description' => 'برای شروع اولین مورد را اضافه کنید.',
    'icon' => 'box',
    'action' => null,
])

<app-empty-state
    title="{{ $title }}"
    description="{{ $description }}"
    icon="{{ $icon }}"
    {{ $attributes }}
>
    @if ($action)
        <template #action>
            {{ $action }}
        </template>
    @endif
    {{ $slot }}
</app-empty-state>
