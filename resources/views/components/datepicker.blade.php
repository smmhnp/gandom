@props([
    'name' => '',
    'id' => null,
    'value' => null,
    'placeholder' => 'انتخاب تاریخ...',
    'withTime' => false,
    'clearable' => true,
    'defaultCalendar' => 'jalali',
    'submitOnChange' => false,
])

@php
    $inputId = $id ?? ($name ? 'hz_dp_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_dp_' . uniqid());
    $formattedVal = $value;
    if ($value instanceof \DateTimeInterface) {
        $formattedVal = $withTime ? $value->format('Y-m-d H:i:s') : $value->format('Y-m-d');
    }
@endphp

<app-date-picker
    name="{{ $name }}"
    id="{{ $inputId }}"
    model-value="{{ $formattedVal ?? '' }}"
    placeholder="{{ $placeholder }}"
    :with-time="{{ $withTime ? 'true' : 'false' }}"
    :clearable="{{ $clearable ? 'true' : 'false' }}"
    default-calendar="{{ $defaultCalendar }}"
    :submit-on-change="{{ $submitOnChange ? 'true' : 'false' }}"
    {{ $attributes }}
></app-date-picker>
