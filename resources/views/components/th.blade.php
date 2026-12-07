@props(['colspan' => null, 'rowspan' => null])

<th @if ($colspan) colspan="{{ $colspan }}" @endif @if ($rowspan) rowspan="{{ $rowspan }}" @endif
    {{ $attributes->merge(['class' => 'whitespace-nowrap border-b border-border px-2 py-2 text-center text-xs font-medium']) }}>
    {{ $slot }}
</th>
