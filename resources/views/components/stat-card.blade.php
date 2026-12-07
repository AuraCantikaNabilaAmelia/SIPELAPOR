@props(['label', 'value', 'hint' => null, 'href' => null, 'tautan' => null])

<x-card {{ $attributes->merge(['class' => $href ? 'transition hover:border-primary-300' : '']) }}>
    <p class="text-sm text-ink-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold text-ink-900">{{ $value }}</p>

    @if ($hint)
        <p class="mt-1 text-xs text-ink-500">{{ $hint }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif

    @if ($href)
        <a href="{{ $href }}" class="mt-3 inline-block text-sm text-primary-700 hover:underline">{{ $tautan ?? 'Lihat' }} &rarr;</a>
    @endif
</x-card>
