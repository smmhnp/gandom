@props([
    'name' => '',
    'id' => null,
    'value' => null,
    'placeholder' => 'انتخاب تاریخ...',
    'withTime' => false,
    'clearable' => true,
    'defaultCalendar' => 'jalali',
    'submitOnChange' => false,
    'class' => '',
])

@php
    $inputId = $id ?? ($name ? 'hz_dp_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_dp_' . uniqid());
    $formattedVal = $value;
    if ($value instanceof \DateTimeInterface) {
        $formattedVal = $withTime ? $value->format('Y-m-d H:i:s') : $value->format('Y-m-d');
    }
@endphp

<div
    class="hz-select hz-datepicker {{ $class }}"
    data-hz-datepicker
    data-placeholder="{{ $placeholder }}"
    data-with-time="{{ $withTime ? 'true' : 'false' }}"
    data-clearable="{{ $clearable ? 'true' : 'false' }}"
    data-default-calendar="{{ $defaultCalendar }}"
    data-submit-on-change="{{ $submitOnChange ? 'true' : 'false' }}"
    id="{{ $inputId }}_wrapper"
>
    <input type="hidden" name="{{ $name }}" id="{{ $inputId }}" value="{{ $formattedVal }}">

    <div class="hz-select__trigger hz-datepicker__trigger" tabindex="0">
        <i class="fa-regular fa-calendar hz-datepicker__icon"></i>
        <span class="hz-select__value hz-select__value--placeholder">{{ $placeholder }}</span>

        @if($clearable)
            <span class="hz-datepicker__clear" title="پاک کردن" style="display: none;">
                <i class="fa-solid fa-xmark"></i>
            </span>
        @endif

        <span class="hz-select__arrow">
            <i class="fa-solid fa-chevron-down"></i>
        </span>
    </div>

    <!-- Dropdown content rendered & controlled dynamically by hz-components.js -->
    <div class="hz-datepicker__dropdown" style="display: none;"></div>
</div>
