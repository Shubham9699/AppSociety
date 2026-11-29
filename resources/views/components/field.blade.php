@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'scope' => null, // popup/form id; errors and old input only show for the form that was submitted
])
@php
    $mine = $scope === null || old('_modal') === $scope;
    $id = 'f-'.($scope ? $scope.'-' : '').$name;
    $hasError = $mine && $errors->has($name);
    $keepsValue = ! in_array($type, ['password', 'file'], true);
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($required)<span class="req" aria-hidden="true">*</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($required) required @endif @if ($hasError) aria-invalid="true" @endif {{ $attributes }}>{{ $mine ? old($name, $value) : $value }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}"
               @if ($keepsValue) value="{{ $mine ? old($name, $value) : $value }}" @endif
               @if ($required) required @endif
               @if ($hasError) aria-invalid="true" @endif
               {{ $attributes }}>
    @endif
    @if ($help)<p class="help">{{ $help }}</p>@endif
    @if ($hasError)<p class="field-error">{{ $errors->first($name) }}</p>@endif
</div>
