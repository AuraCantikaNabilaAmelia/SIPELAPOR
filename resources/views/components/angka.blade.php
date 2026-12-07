@props(['nilai' => 0, 'tebal' => false])

<td {{ $attributes->merge(['class' => 'whitespace-nowrap px-2 py-2 text-center '.($tebal ? 'font-semibold text-ink-900' : 'text-ink-700')]) }}>
    @if ((int) $nilai === 0)
        <span class="text-ink-400">–</span>
    @else
        {{ $nilai }}
    @endif
    {{ $slot }}
</td>
