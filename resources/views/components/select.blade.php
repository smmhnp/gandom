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
])

@php
    $inputId = $id ?? ($name ? 'hz_sel_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_sel_' . uniqid());
    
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
@endphp

<app-select
    name="{{ $name }}"
    id="{{ $inputId }}"
    model-value="{{ $value ?? '' }}"
    :options='@json($normalizedOptions)'
    placeholder="{{ $placeholder }}"
    :searchable="{{ $searchable ? 'true' : 'false' }}"
    :clearable="{{ $clearable ? 'true' : 'false' }}"
    :creatable="{{ $creatable ? 'true' : 'false' }}"
    :submit-on-change="{{ $submitOnChange ? 'true' : 'false' }}"
    {{ $attributes }}
></app-select>
