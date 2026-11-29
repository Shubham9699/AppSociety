@props([
    'name',
    'label',
    'options' => [],   // value => label
    'value' => null,
    'required' => false,
    'placeholder' => null,
    'help' => null,
    'scope' => null,
])
@php
    $mine = $scope === null || old('_modal') === $scope;
    $id = 'f-'.($scope ? $scope.'-' : '').$name;
    $hasError = $mine && $errors->has($name);
    $current = (string) ($mine ? old($name, $value) : $value);
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($required)<span class="req" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif @if ($hasError) aria-invalid="true" @endif {{ $attributes }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($help)<p class="help">{{ $help }}</p>@endif
    @if ($hasError)<p class="field-error">{{ $errors->first($name) }}</p>@endif
</div>
