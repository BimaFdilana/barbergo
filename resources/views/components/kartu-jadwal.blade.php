@props(['booking'])

{{-- Kartu jadwal yang mengingatkan sendiri. Keadaannya dihitung server, lalu
     diperbarui peramban selama halaman terbuka:
       nanti  — masih lama
       segera — 20 menit terakhir sebelum jam mulai (emas)
       masuk  — jam mulai sampai durasi layanannya habis (hijau)
       lewat  — sudah lewat dan belum ditandai gerai --}}
<li {{ $attributes->merge(['class' => 'group/jadwal overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--paper)]
        transition-colors duration-200
        data-[keadaan=segera]:border-gold-500 data-[keadaan=segera]:bg-[color-mix(in_oklab,var(--gold-500)_18%,var(--paper))]
        data-[keadaan=masuk]:border-[var(--status-good)] data-[keadaan=masuk]:bg-[color-mix(in_oklab,var(--status-good)_14%,var(--paper))]
        data-[keadaan=segera]:[--text-muted:var(--text)] data-[keadaan=masuk]:[--text-muted:var(--text)]']) }}
    data-keadaan="{{ $booking->keadaanJadwal() }}"
    x-data="kartuJadwal({{ $booking->mulai()->timestamp }}, {{ $booking->perkiraanSelesai()->timestamp }}, {{ \App\Models\Booking::MENIT_PENGINGAT }})">

    <p class="hidden bg-gold-500 px-5 py-2.5 text-sm font-semibold text-ink-900 group-data-[keadaan=segera]/jadwal:block">
        <span x-text="menit">{{ $booking->menitMenujuJadwal() }}</span> menit lagi, siap-siap ke barbershop
    </p>
    <p class="hidden bg-[var(--status-good)] px-5 py-2.5 text-sm font-semibold text-[var(--paper)] group-data-[keadaan=masuk]/jadwal:block">
        Jadwalmu sudah masuk, tunjukkan tiketmu
    </p>

    <div class="flex flex-wrap items-start gap-4 p-5">
        <img src="{{ asset($booking->barbershop->gambar) }}" alt="" class="size-14 shrink-0 rounded-xl object-cover">

        <div class="min-w-0 flex-1 basis-40">
            <p class="truncate font-display text-lg font-semibold text-[var(--text-strong)]">{{ $booking->service->nama }}</p>
            <p class="truncate text-sm text-[var(--text-muted)]">
                {{ $booking->barbershop->nama }}@if ($booking->barber) · {{ $booking->barber->nama }} @endif
            </p>
            <p class="mt-2 text-sm font-medium text-[var(--text-strong)]">
                {{ $booking->tanggal->isToday() ? 'Hari ini' : tanggal_id($booking->tanggal, 'l, j F') }} · pukul {{ jam_format($booking->jam) }}
            </p>
            <p class="mt-1 hidden text-sm text-[var(--text-muted)] group-data-[keadaan=lewat]/jadwal:block">
                Jadwalnya sudah lewat, belum ditandai gerai.
            </p>
        </div>

        {{-- di ponsel kode dan tombolnya sebaris di bawah, supaya kartunya pendek --}}
        <div class="flex w-full shrink-0 items-center justify-between gap-3 sm:block sm:w-auto sm:text-right">
            <p class="font-mono text-sm font-semibold text-[var(--text-strong)]">{{ $booking->kode_tiket }}</p>
            <x-button href="{{ route('tiket', $booking->kode_tiket) }}" variant="secondary" size="sm" class="sm:mt-2">Lihat Tiket</x-button>
        </div>
    </div>
</li>
