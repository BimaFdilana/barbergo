{{-- Timeline jam demi jam: pemilik bisa melihat kapan ada jeda dan kapan padat. --}}
<x-chart.card class="xl:col-span-7"
    judul="Jadwal hari ini"
    :keterangan="now()->translatedFormat('l, j F Y')">

    <x-slot:aksi>
        <span class="rounded-full bg-[var(--cream-50)] px-2.5 py-1 text-xs font-medium text-[var(--text-muted)]">
            {{ $jadwal->sum(fn ($j) => $j->isi->count()) }} terisi
        </span>
    </x-slot:aksi>

    <ol class="relative max-h-[28rem] space-y-1 overflow-y-auto pr-1">
        @foreach ($jadwal as $j)
            <li class="flex gap-4 {{ $j->lewat ? 'opacity-55' : '' }}">
                {{-- kolom jam --}}
                <div class="relative w-12 shrink-0 pt-2 text-right">
                    <span class="text-xs font-medium tabular-nums text-[var(--text-muted)]">{{ $j->jam }}</span>
                    @if ($j->sekarang)
                        <span class="absolute -right-[22px] top-3.5 flex items-center" aria-hidden="true">
                            <span class="size-2 rounded-full bg-gold-500 ring-4 ring-[var(--paper)]"></span>
                        </span>
                    @endif
                </div>

                {{-- isi jam --}}
                <div class="min-w-0 flex-1 border-l border-[var(--border)] pb-1 pl-4
                            {{ $j->sekarang ? 'border-l-2 border-gold-500' : '' }}">
                    @if ($j->isi->isEmpty())
                        <p class="py-2.5 text-xs text-[var(--text-muted)]">
                            {{ $j->lewat ? 'Tidak ada tamu' : 'Tersedia' }}
                        </p>
                    @else
                        <ul class="space-y-1.5 py-1">
                            @foreach ($j->isi as $b)
                                @php $meta = \App\Models\Booking::STATUS_META[$b->status]; @endphp
                                <li class="flex items-center gap-3 rounded-xl border border-[var(--border)]
                                           bg-[var(--cream-50)] px-3 py-2">
                                    <x-avatar :foto="$b->user->avatar" :nama="$b->user->name" class="size-8 rounded-full" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-[var(--text-strong)]">
                                            {{ $b->user->name }}
                                        </p>
                                        <p class="truncate text-xs text-[var(--text-muted)]">
                                            {{ $b->service->nama }}@if ($b->barber) · {{ $b->barber->nama }} @endif
                                        </p>
                                    </div>
                                    <x-badge :variant="$meta['warna']" class="shrink-0">{{ $meta['label'] }}</x-badge>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</x-chart.card>
