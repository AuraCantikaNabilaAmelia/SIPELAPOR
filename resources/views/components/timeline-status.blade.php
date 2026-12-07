@props(['log'])

@if ($log->isEmpty())
    <p class="text-sm text-ink-500">Belum ada riwayat status. Laporan masih draft dan belum pernah diajukan.</p>
@else
    <ol {{ $attributes->merge(['class' => 'space-y-4 border-l border-border pl-5']) }}>
        @foreach ($log as $entri)
            <li class="relative">
                <span class="absolute -left-[26px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-primary-500"></span>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :status="$entri->isPengembalian() ? 'dikembalikan' : $entri->status_ke">{{ $entri->labelAksi() }}</x-badge>
                    <span class="text-xs text-ink-500">
                        {{ $entri->pengguna->name }} · {{ $entri->created_at->format('d-m-Y H:i') }}
                    </span>
                </div>
                @if ($entri->catatan)
                    <p class="mt-1 text-sm text-ink-700">“{{ $entri->catatan }}”</p>
                @endif
            </li>
        @endforeach
    </ol>
@endif
