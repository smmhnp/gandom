@props([
    'name' => '',
    'id' => null,
    'value' => null,
    'options' => [],
    'placeholder' => 'انتخاب کنید...',
    'searchable' => true,
    'clearable' => true,
    'creatable' => false,
    'submitOnChange' => false,
    'class' => '',
])

@php
    $inputId = $id ?? ($name ? 'hz_sel_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_sel_' . uniqid());
    
    // Normalize options into list of ['value' => ..., 'label' => ...]
    $normalizedOptions = [];
    foreach ($options as $k => $opt) {
        if (is_array($opt)) {
            $normalizedOptions[] = [
                'value' => (string)($opt['value'] ?? $opt['id'] ?? $k),
                'label' => (string)($opt['label'] ?? $opt['name'] ?? $opt['title'] ?? ''),
            ];
        } elseif (is_object($opt)) {
            $normalizedOptions[] = [
                'value' => (string)($opt->value ?? $opt->id ?? $k),
                'label' => (string)($opt->label ?? $opt->name ?? $opt->title ?? ''),
            ];
        } else {
            $normalizedOptions[] = [
                'value' => (string)$k,
                'label' => (string)$opt,
            ];
        }
    }
    
    $jsonOptions = json_encode($normalizedOptions, JSON_UNESCAPED_UNICODE);
@endphp

<div
    class="hz-select {{ $class }}"
    data-hz-select
    data-name="{{ $name }}"
    data-value="{{ $value ?? '' }}"
    data-placeholder="{{ $placeholder }}"
    data-creatable="{{ $creatable ? 'true' : 'false' }}"
    data-submit-on-change="{{ $submitOnChange ? 'true' : 'false' }}"
    id="{{ $inputId }}_wrapper"
>
    <script type="application/json" class="hz-select__data-options">{!! $jsonOptions !!}</script>

    <div class="hz-select__hidden-inputs">
        <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ $value }}">
    </div>

    <div class="hz-select__trigger" tabindex="0">
        <span class="hz-select__value hz-select__value--placeholder">{{ $placeholder }}</span>
        <span class="hz-select__arrow">
            <i class="fa-solid fa-chevron-down"></i>
        </span>
    </div>

    <div class="hz-select__dropdown" style="display: none;">
        @if($searchable)
            <div class="hz-select__search-wrapper">
                <i class="fa-solid fa-magnifying-glass hz-select__search-icon"></i>
                <input type="text" class="hz-select__search" placeholder="جستجو..." autocomplete="off">
                <button type="button" class="hz-select__search-clear" title="پاک کردن">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        <div class="hz-select__options"></div>

        <div class="hz-select__empty" style="display: none;">
            <i class="fa-regular fa-folder-open"></i>
            <span>موردی یافت نشد</span>
        </div>
    </div>
</div>
