@props([
    'name' => '',
    'id' => null,
    'value' => [],
    'options' => [],
    'placeholder' => 'انتخاب کنید...',
    'searchable' => true,
    'clearable' => true,
    'creatable' => false,
])

@php
    $inputId = $id ?? ($name ? 'hz_msel_' . str_replace(['[', ']', '.'], '_', $name) : 'hz_msel_' . uniqid());
    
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
@endphp

<app-multi-select
    name="{{ $name }}"
    id="{{ $inputId }}"
    :model-value='@json($valArray)'
    :options='@json($normalizedOptions)'
    placeholder="{{ $placeholder }}"
    :searchable="{{ $searchable ? 'true' : 'false' }}"
    :clearable="{{ $clearable ? 'true' : 'false' }}"
    :creatable="{{ $creatable ? 'true' : 'false' }}"
    {{ $attributes }}
></app-multi-select>
