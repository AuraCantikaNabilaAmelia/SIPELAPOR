@php
    $pengguna = auth()->user();
    $jumlahBelumDibaca = $pengguna->unreadNotifications()->count();
    $terbaru = $pengguna->notifications()->limit(8)->get();
@endphp

<x-dropdown align="right" width="w-80">
    <x-slot name="trigger">
        <button type="button" class="relative rounded p-2 text-ink-500 hover:bg-paper-100" aria-label="Notifikasi">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 3a5 5 0 0 0-5 5v3l-1.5 2.5h13L15 11V8a5 5 0 0 0-5-5ZM8 16a2 2 0 0 0 4 0" />
            </svg>
            @if ($jumlahBelumDibaca > 0)
                <span class="absolute right-1 top-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-status-dikembalikan px-1 text-[10px] font-semibold text-white">
                    {{ $jumlahBelumDibaca > 9 ? '9+' : $jumlahBelumDibaca }}
                </span>
            @endif
        </button>
    </x-slot>

    <x-slot name="content">
        <div class="flex items-center justify-between border-b border-border px-4 py-2">
            <span class="text-sm font-medium text-ink-900">Notifikasi</span>
            @if ($jumlahBelumDibaca > 0)
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="text-xs text-primary-700 hover:underline">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        @forelse ($terbaru as $notifikasi)
            <a href="{{ route('notifikasi.buka', $notifikasi->id) }}" class="block border-b border-border px-4 py-2 last:border-0 hover:bg-paper-100">
                <p class="text-sm {{ $notifikasi->read_at ? 'text-ink-500' : 'font-medium text-ink-900' }}">{{ $notifikasi->data['pesan'] ?? '' }}</p>
                <p class="mt-0.5 text-xs text-ink-400">{{ $notifikasi->created_at->diffForHumans() }}</p>
            </a>
        @empty
            <p class="px-4 py-3 text-sm text-ink-500">Belum ada notifikasi.</p>
        @endforelse
    </x-slot>
</x-dropdown>
