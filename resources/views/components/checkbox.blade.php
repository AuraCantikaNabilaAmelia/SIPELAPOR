@props(['name', 'label', 'value' => 1, 'checked' => false])

<label class="inline-flex items-center gap-2 text-sm text-ink-700">
    <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked)
        {{ $attributes->merge(['class' => 'rounded border-border text-primary-500']) }}>
    <span>{{ $label }}</span>
</label>
