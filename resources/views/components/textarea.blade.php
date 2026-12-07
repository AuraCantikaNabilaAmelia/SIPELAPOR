@props([
    'name',
    'label' => null,
    'value' => null,
    'rows' => 3,
    'errorBag' => 'default',
])

@php
    $id = $attributes->get('id', $name);
    $pesanError = $errors->getBag($errorBag)->get($name);
@endphp

<div>
    @if ($label)
        <x-input-label :for="$id" :value="$label" />
    @endif

    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->merge(['class' => 'form-control mt-1 block w-full']) }}>{{ $value ?? old($name) }}</textarea>

    <x-input-error :messages="$pesanError" class="mt-2" />
</div>
