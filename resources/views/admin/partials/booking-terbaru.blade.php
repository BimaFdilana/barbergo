{{-- Baris diklik membuka panel samping berisi detail lengkap, sehingga
     tabelnya tetap ringkas tapi tidak kehilangan informasi. --}}
@php
    $baris = $terbaru->map(fn ($b) => [
        'kode'     => $b->kode_tiket,
        'tanggal'  => tanggal_id($b->tanggal, 'l, j F Y'),
        'jam'      => jam_format($b->jam),
        'pelanggan'=> $b->user->name,
        'layanan'  => $b->service->nama,
        'kapster'  => $b->barber?->nama ?? 'Belum ditentukan',
        'harga'    => rupiah($b->harga),
        'status'   => \App\Models\Booking::STATUS_META[$b->status]['label'],
        'catatan'  => $b->catatan,
        'tiket'    => route('tiket', $b->kode_tiket),
    ])->values();
@endphp

<section class="mt-4 min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]"
         x-data="{ pilih: null }" aria-labelledby="judul-terbaru">
    <header class="flex items-center justify-between gap-4 px-5 pt-5">
        <div>
            <h2 id="judul-terbaru" class="font-display font-semibold text-[var(--text-strong)]">
                Booking terbaru
            </h2>
            <p class="mt-0.5 text-sm text-[var(--text-muted)]">
                Sepuluh pesanan terakhir · klik baris untuk detail
            </p>
        </div>
        <x-button href="{{ route('admin.booking', ['status' => 'semua']) }}" variant="secondary" size="sm">
            Semua Booking
        </x-button>
    </header>

    @if ($terbaru->isEmpty())
        <p class="px-5 py-12 text-center text-sm text-[var(--text-muted)]">
            Belum ada booking masuk.
        </p>
    @else
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-sm">
                <caption class="sr-only">Sepuluh booking terbaru di gerai ini</caption>
                <thead class="border-y border-[var(--border)] bg-[var(--cream-50)]">
                    <tr class="text-left text-[var(--text-muted)]">
                        <th scope="col" class="px-5 py-2.5 font-semibold">Jadwal</th>
                        <th scope="col" class="px-5 py-2.5 font-semibold">Kode</th>
                        <th scope="col" class="px-5 py-2.5 font-semibold">Pelanggan</th>
                        <th scope="col" class="px-5 py-2.5 font-semibold">Layanan</th>
                        <th scope="col" class="px-5 py-2.5 font-semibold">Kapster</th>
                        <th scope="col" class="px-5 py-2.5 text-right font-semibold">Harga</th>
                        <th scope="col" class="px-5 py-2.5 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border)]">
                    @foreach ($terbaru as $i => $b)
                        @php $meta = \App\Models\Booking::STATUS_META[$b->status]; @endphp
                        <tr tabindex="0" x-on:click="pilih = {{ $i }}" x-on:keydown.enter="pilih = {{ $i }}"
                            class="cursor-pointer transition-colors duration-150 hover:bg-[var(--cream-50)]
                                   focus-visible:bg-[var(--cream-50)] focus-visible:outline-2
                                   focus-visible:outline-offset-[-2px] focus-visible:outline-gold-500">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <span class="block text-[var(--text-strong)]">{{ tanggal_id($b->tanggal, 'j M') }}</span>
                                <span class="block text-xs text-[var(--text-muted)]">{{ jam_format($b->jam) }}</span>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-[var(--text-strong)]">{{ $b->kode_tiket }}</td>
                            <td class="px-5 py-3">
                                <span class="flex items-center gap-2.5">
                                    <x-avatar :foto="$b->user->avatar" :nama="$b->user->name" class="size-7 rounded-full" />
                                    <span class="truncate text-[var(--text-strong)]">{{ $b->user->name }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3 text-[var(--text)]">{{ $b->service->nama }}</td>
                            <td class="px-5 py-3 text-[var(--text-muted)]">{{ $b->barber?->nama ?? '–' }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-[var(--text-strong)]">{{ rupiah($b->harga) }}</td>
                            <td class="px-5 py-3">
                                <x-badge :variant="$meta['warna']">{{ $meta['label'] }}</x-badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- panel samping --}}
    <div x-show="pilih !== null" x-cloak class="fixed inset-0 z-50" role="dialog" aria-modal="true"
         aria-label="Detail booking" x-data="{ baris: @js($baris) }">
        <div class="absolute inset-0 bg-ink-900/40" x-on:click="pilih = null"></div>

        <div class="absolute inset-y-0 right-0 flex w-full max-w-sm flex-col border-l
                    border-[var(--border)] bg-[var(--paper)] shadow-lg"
             x-on:keydown.escape.window="pilih = null"
             x-transition:enter="transition-transform duration-200 ease-out"
             x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition-transform duration-150 ease-in"
             x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">

            <template x-if="pilih !== null">
                <div class="flex h-full flex-col">
                    <header class="flex items-start justify-between gap-4 border-b border-[var(--border)] p-5">
                        <div class="min-w-0">
                            <p class="font-mono text-sm font-bold text-gold-600" x-text="baris[pilih].kode"></p>
                            <h4 class="mt-1 truncate font-display text-lg font-semibold text-[var(--text-strong)]"
                                x-text="baris[pilih].pelanggan"></h4>
                        </div>
                        <button type="button" x-on:click="pilih = null" aria-label="Tutup detail"
                                class="rounded-lg p-1.5 text-[var(--text-muted)] hover:bg-[var(--cream-50)]
                                       focus-visible:ring-2 focus-visible:ring-gold-500">
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </header>

                    <dl class="flex-1 space-y-4 overflow-y-auto p-5 text-sm">
                        <template x-for="[label, kunci] in [['Jadwal','tanggal'],['Jam','jam'],['Layanan','layanan'],['Kapster','kapster'],['Harga','harga'],['Status','status'],['Catatan','catatan']]" :key="kunci">
                            <div x-show="baris[pilih][kunci]" class="flex items-start justify-between gap-4">
                                <dt class="shrink-0 text-[var(--text-muted)]" x-text="label"></dt>
                                <dd class="text-right font-medium text-[var(--text-strong)]" x-text="baris[pilih][kunci]"></dd>
                            </div>
                        </template>
                    </dl>

                    <footer class="border-t border-[var(--border)] p-5">
                        <a x-bind:href="baris[pilih].tiket" target="_blank" rel="noopener"
                           class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-gold-500
                                  font-semibold text-ink-900 transition-colors duration-200 hover:bg-gold-400
                                  focus-visible:ring-2 focus-visible:ring-gold-500">
                            Buka Tiket
                        </a>
                    </footer>
                </div>
            </template>
        </div>
    </div>
</section>
