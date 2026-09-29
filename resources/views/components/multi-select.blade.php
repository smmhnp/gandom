@props([
    'name' => '',
    'id' => null,
    'value' => [],
    'options' => [],
    'placeholder' => 'انتخاب کنید...',
    'searchable' => true,
    'clearable' => true,
    'creatable' => false,
    'class' => '',
])

@php
    $inputId = $id ?? ($name ? 'hz_msel_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_msel_' . uniqid());
    
    // Normalize options
    $normalizedOptions = [];
    foreach ($options as $k => $opt) {
        if (is_array($opt)) {
            $normalizedOptions[] = [
                'value' => (string)($opt['value'] ?? $opt['id'] ?? $k),
                'label' => (string)($opt['label'] ?? $opt['name'] ?? $opt['title'] ?? ''),
            ];
        } elseif (is_object($opt)) {
            $normalizedOptions[] = [
                'value' => (string)$opt->id,
                'label' => (string)($opt->name ?? $opt->title ?? ''),
            ];
        } else {
            $normalizedOptions[] = [
                'value' => (string)$k,
                'label' => (string)$opt,
            ];
        }
    }

    $valArray = is_array($value) ? array_map('strval', $value) : (is_null($value) ? [] : [strval($value)]);
    $jsonOptions = json_encode($normalizedOptions, JSON_UNESCAPED_UNICODE);
    $jsonValue = json_encode($valArray, JSON_UNESCAPED_UNICODE);
@endphp

<div
    class="hz-select hz-select--multi {{ $class }}"
    data-hz-select
    data-name="{{ $name }}"
    data-value="{{ $jsonValue }}"
    data-placeholder="{{ $placeholder }}"
    data-creatable="{{ $creatable ? 'true' : 'false' }}"
    id="{{ $inputId }}_wrapper"
>
    <script type="application/json" class="hz-select__data-options">{!! $jsonOptions !!}</script>

    <div class="hz-select__hidden-inputs">
        @foreach($valArray as $val)
            <input type="hidden" name="{{ $name }}[]" value="{{ $val }}">
        @endforeach
    </div>

    <div class="hz-select__trigger" tabindex="0">
        <div class="hz-select__value">
            <span class="hz-select__value--placeholder">{{ $placeholder }}</span>
        </div>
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

        <div class="hz-select__toolbar">
            <button type="button" class="hz-select__toolbar-btn">
                <i class="fa-solid fa-check-double"></i> انتخاب همه
            </button>
            <button type="button" class="hz-select__toolbar-btn hz-select__toolbar-btn--danger">
                <i class="fa-solid fa-trash-can"></i> پاک کردن همه
            </button>
        </div>

        <div class="hz-select__options"></div>

        <div class="hz-select__empty" style="display: none;">
            <i class="fa-regular fa-folder-open"></i>
            <span>موردی یافت نشد</span>
        </div>
    </div>
</div>
