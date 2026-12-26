@extends('layouts.app')

@section('judul', 'Pesan di '.$gerai->nama.' — '.config('app.name'))

@section('konten')
<nav aria-label="Remah roti" class="text-sm text-[var(--text-muted)]">
    <a href="{{ route('cari') }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">Cari barbershop</a>
    <span aria-hidden="true" class="mx-2">/</span>
    <a href="{{ route('gerai.show', $gerai) }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">{{ $gerai->nama }}</a>
    <span aria-hidden="true" class="mx-2">/</span>
    <span class="text-[var(--text-strong)]">Pesan jadwal</span>
</nav>

<h1 class="mt-5 font-display text-3xl font-bold text-[var(--text-strong)]">
    Pesan jadwal di {{ $gerai->nama }}
</h1>

@if ($errors->any())
    <x-alert variant="critical" title="Pesanan belum bisa diproses" class="mt-6">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </x-alert>
@endif

{{-- Pilihan dikirim ulang lewat GET supaya daftar slot dihitung server.
     Formulir tetap bisa dipakai walau JavaScript mati: ada tombol kirim
     cadangan di tiap bagian. --}}
<form method="GET" action="{{ route('booking.create', $gerai) }}" id="pilihan"
      autocomplete="off" x-data="pilihanBooking" x-on:change="kirim($event)">
    <input type="hidden" name="jam" value="">

    {{-- ----------------------------------------------------- 1. layanan --}}
    <section class="mt-8" aria-labelledby="langkah-1">
        <h2 id="langkah-1" class="font-display text-lg font-semibold text-[var(--text-strong)]">
            1. Pilih layanan
        </h2>

        <fieldset class="mt-4">
            <legend class="sr-only">Daftar layanan</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($layanan as $l)
                    <label class="flex cursor-pointer items-center gap-4 rounded-2xl border p-4
                                  transition-colors duration-200
                                  {{ $terpilih->id === $l->id
                                     ? 'border-gold-500 bg-gold-500/8 ring-1 ring-gold-500'
                                     : 'border-[var(--border)] bg-[var(--paper)] hover:border-gold-400' }}">
                        <input type="radio" name="service" value="{{ $l->id }}"
                               @checked($terpilih->id === $l->id)
                               class="size-4 shrink-0 accent-[var(--gold-600)]">
                        <img src="{{ asset($l->foto) }}" alt="" class="size-12 shrink-0 rounded-xl">
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold text-[var(--text-strong)]">{{ $l->nama }}</span>
                            <span class="block text-sm text-[var(--text-muted)]">{{ $l->durasi_menit }} menit</span>
                        </span>
                        <span class="shrink-0 font-display font-bold text-[var(--text-strong)]">
                            {{ rupiah($l->harga) }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    </section>

    {{-- ----------------------------------------------------- 2. kapster --}}
    @if ($kapster->isNotEmpty())
        <section class="mt-8" aria-labelledby="langkah-2">
            <h2 id="langkah-2" class="font-display text-lg font-semibold text-[var(--text-strong)]">
                2. Pilih kapster
            </h2>
            <p class="mt-1 text-sm text-[var(--text-muted)]">
                Biarkan "siapa saja" kalau kamu tidak keberatan dilayani kapster mana pun —
                pilihan jamnya jadi lebih banyak.
            </p>

            <fieldset class="mt-4">
                <legend class="sr-only">Daftar kapster</legend>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <label class="flex cursor-pointer items-center gap-3 rounded-2xl border p-4
                                  transition-colors duration-200
                                  {{ $kapsterId === null
                                     ? 'border-gold-500 bg-gold-500/8 ring-1 ring-gold-500'
                                     : 'border-[var(--border)] bg-[var(--paper)] hover:border-gold-400' }}">
                        <input type="radio" name="barber" value="" @checked($kapsterId === null)
                               class="size-4 shrink-0 accent-[var(--gold-600)]">
                        <span>
                            <span class="block font-semibold text-[var(--text-strong)]">Siapa saja</span>
                            <span class="block text-sm text-[var(--text-muted)]">Kapster yang kosong</span>
                        </span>
                    </label>

                    @foreach ($kapster as $k)
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl border p-4
                                      transition-colors duration-200
                                      {{ $kapsterId === $k->id
                                         ? 'border-gold-500 bg-gold-500/8 ring-1 ring-gold-500'
                                         : 'border-[var(--border)] bg-[var(--paper)] hover:border-gold-400' }}">
                            <input type="radio" name="barber" value="{{ $k->id }}"
                                   @checked($kapsterId === $k->id)
                                   class="size-4 shrink-0 accent-[var(--gold-600)]">
                            <x-avatar :foto="$k->foto" :nama="$k->nama" class="size-10 rounded-full" />
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-[var(--text-strong)]">{{ $k->nama }}</span>
                                <span class="block truncate text-sm text-[var(--text-muted)]">{{ $k->spesialisasi }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </section>
    @endif

    {{-- ----------------------------------------------------- 3. tanggal --}}
    <section class="mt-8" aria-labelledby="langkah-3">
        <h2 id="langkah-3" class="font-display text-lg font-semibold text-[var(--text-strong)]">
            {{ $kapster->isNotEmpty() ? '3' : '2' }}. Pilih tanggal
        </h2>

        {{-- `min-w-0`: peramban memberi fieldset lebar minimum sebesar isinya, jadi
             tanpa ini deretan tanggal memaksa seluruh halaman melebar, bukan
             menggulir di dalam kotaknya sendiri. `relative` pada deretannya menahan
             radio yang disembunyikan (absolute) supaya tidak ikut melebarkan halaman --}}
        <fieldset class="mt-4 min-w-0">
            <legend class="sr-only">Tanggal dalam dua minggu ke depan</legend>
            <div class="relative flex min-w-0 gap-2 overflow-x-auto pb-2" x-ref="deretTanggal">
                @foreach ($tanggalTersedia as $t)
                    <label class="shrink-0 {{ $t['libur'] ? 'cursor-not-allowed' : 'cursor-pointer' }}"
                           @if ($t['keterangan']) title="{{ $t['keterangan'] }}" @endif>
                        <input type="radio" name="tanggal" value="{{ $t['tanggal'] }}" class="sr-only peer"
                               @checked($tanggal === $t['tanggal']) @disabled($t['libur'])>
                        <span class="flex w-16 flex-col items-center gap-0.5 rounded-xl border px-2 py-3
                                     transition-colors duration-200
                                     peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                                     {{ $t['libur']
                                        ? 'border-[var(--border)] bg-[var(--cream-50)] text-[var(--text-muted)] opacity-50'
                                        : ($tanggal === $t['tanggal']
                                           ? 'border-gold-500 bg-gold-500 text-ink-900'
                                           : 'border-[var(--border)] bg-[var(--paper)] text-[var(--text-strong)] hover:border-gold-400') }}">
                            <span class="text-xs opacity-70">{{ $t['hari'] }}</span>
                            <span class="font-display text-lg font-bold">{{ $t['angka'] }}</span>
                            <span class="text-xs {{ $terpakai->has($t['tanggal']) ? 'font-semibold' : 'opacity-70' }}">
                                {{ $terpakai->has($t['tanggal']) ? 'dipesan' : ($t['libur'] ? 'tutup' : $t['bulan']) }}
                            </span>
                            @if ($t['keterangan'])
                                <span class="sr-only">{{ $t['keterangan'] }}</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <noscript>
            <x-button type="submit" variant="secondary" size="sm" class="mt-3">
                Tampilkan slot untuk pilihan ini
            </x-button>
        </noscript>
    </section>
</form>

{{-- --------------------------------------------------------- 4. slot --}}
<form method="POST" action="{{ route('booking.store', $gerai) }}" class="mt-8"
      x-data="{ jam: @js($jamTerpilih), mengirim: false }"
      x-on:submit="mengirim ? $event.preventDefault() : mengirim = true"
      x-on:pageshow.window="mengirim = false">
    @csrf
    <input type="hidden" name="service_id" value="{{ $terpilih->id }}">
    <input type="hidden" name="barber_id" value="{{ $kapsterId }}">
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">

    <section aria-labelledby="langkah-4">
        <h2 id="langkah-4" class="font-display text-lg font-semibold text-[var(--text-strong)]">
            {{ $kapster->isNotEmpty() ? '4' : '3' }}. Pilih jam
            <span class="font-sans text-sm font-normal text-[var(--text-muted)]">
                — {{ tanggal_id($tanggal, 'l, j F Y') }}
            </span>
        </h2>

        @if ($sudahAda)
            <x-alert variant="info" class="mt-4" title="Kamu sudah punya booking pada tanggal ini">
                <p>
                    {{ $sudahAda->barbershop->nama }}, pukul {{ jam_format($sudahAda->jam) }}.
                    Satu hari hanya bisa satu booking.
                    @if ($bisaBatal)
                        Pilih tanggal lain, atau batalkan dulu booking itu dari tiketnya.
                    @else
                        Pilih tanggal yang lain ya.
                    @endif
                </p>
                <x-button href="{{ route('tiket', $sudahAda->kode_tiket) }}" variant="secondary" size="sm" class="mt-3">
                    Lihat Tiket
                </x-button>
            </x-alert>
        @elseif ($libur)
            <x-alert variant="warning" class="mt-4">
                @if ($keteranganLibur)
                    Gerai tutup pada tanggal ini — {{ $keteranganLibur }}. Pilih tanggal yang lain.
                @else
                    Gerai tutup pada tanggal ini. Pilih tanggal yang lain.
                @endif
            </x-alert>
        @elseif ($slotJam->isEmpty())
            <x-alert variant="warning" class="mt-4">
                Belum ada slot untuk tanggal ini.
            </x-alert>
        @elseif ($slotJam->contains('alasan', 'libur'))
            <x-alert variant="warning" class="mt-4">
                @if ($kapsterId)
                    {{ $kapster->firstWhere('id', $kapsterId)->nama }} libur pada tanggal ini.
                    Pilih tanggal atau kapster yang lain.
                @else
                    Belum ada kapster yang bertugas pada tanggal ini. Pilih tanggal yang lain.
                @endif
            </x-alert>
        @else
            <fieldset class="mt-4">
                <legend class="sr-only">Slot jam yang tersedia</legend>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                    @foreach ($slotJam as $s)
                        <label class="relative {{ $s['tersedia'] ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                            {{-- radio ini yang mengirim jam, jadi formulir tetap jalan tanpa JavaScript --}}
                            <input type="radio" name="jam" value="{{ $s['jam'] }}" class="sr-only peer"
                                   @disabled(! $s['tersedia']) x-on:change="jam = '{{ $s['jam'] }}'"
                                   @checked($jamTerpilih === $s['jam'])>
                            <span class="flex flex-col items-center gap-0.5 rounded-xl border px-2 py-3
                                         transition-colors duration-200
                                         peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                                         peer-checked:border-gold-500 peer-checked:bg-gold-500
                                         peer-checked:text-ink-900
                                         {{ $s['tersedia']
                                            ? 'border-[var(--border)] bg-[var(--paper)] text-[var(--text-strong)] hover:border-gold-400'
                                            : 'border-[var(--border)] bg-[var(--cream-50)] text-[var(--text-muted)] opacity-45' }}">
                                {{-- warna teks diwarisi dari kotak ini: varian peer-checked hanya
                                     berlaku pada saudara kandung input, bukan pada keturunannya --}}
                                <span class="font-semibold">{{ $s['label'] }}</span>
                                <span class="text-xs opacity-70">
                                    @if (! $s['tersedia'])
                                        {{ $s['alasan'] === 'lewat' ? 'lewat' : 'penuh' }}
                                    @elseif ($kapsterId)
                                        kosong
                                    @else
                                        {{ $s['sisa'] }} kapster
                                    @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif
    </section>

    {{-- ----------------------------------------------------- ringkasan --}}
    @unless ($sudahAda)
    <section class="mt-8" aria-labelledby="ringkasan">
        <h2 id="ringkasan" class="sr-only">Ringkasan pesanan</h2>

        <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-6">
            <dl class="space-y-3 text-sm">
                <div class="flex items-start justify-between gap-4">
                    <dt class="text-[var(--text-muted)]">Gerai</dt>
                    <dd class="text-right font-medium text-[var(--text-strong)]">{{ $gerai->nama }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4">
                    <dt class="text-[var(--text-muted)]">Layanan</dt>
                    <dd class="text-right font-medium text-[var(--text-strong)]">
                        {{ $terpilih->nama }} · {{ $terpilih->durasi_menit }} menit
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4">
                    <dt class="text-[var(--text-muted)]">Kapster</dt>
                    <dd class="text-right font-medium text-[var(--text-strong)]">
                        {{ $kapsterId ? $kapster->firstWhere('id', $kapsterId)->nama : 'Siapa saja' }}
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4">
                    <dt class="text-[var(--text-muted)]">Jadwal</dt>
                    <dd class="text-right font-medium text-[var(--text-strong)]">
                        {{ tanggal_id($tanggal, 'j F Y') }},
                        <span x-text="jam ? jam.replace(':', '.') : 'belum dipilih'">{{ $jamTerpilih ? str_replace(':', '.', $jamTerpilih) : 'belum dipilih' }}</span>
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-4 border-t border-[var(--border)] pt-3">
                    <dt class="font-semibold text-[var(--text-strong)]">Total</dt>
                    <dd class="font-display text-xl font-bold text-[var(--text-strong)]">
                        {{ rupiah($terpilih->harga) }}
                    </dd>
                </div>
            </dl>

            <div class="mt-5 space-y-1.5">
                <label for="catatan" class="block text-sm font-medium text-[var(--text-strong)]">
                    Catatan untuk kapster <span class="font-normal text-[var(--text-muted)]">(opsional)</span>
                </label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="200"
                          placeholder="Contoh: tidak usah terlalu pendek di bagian samping."
                          class="w-full rounded-xl border border-[var(--border)] bg-[var(--paper)]
                                 px-4 py-3 text-[var(--text-strong)] placeholder:text-[var(--text-muted)]
                                 hover:border-gold-400 transition-colors duration-200">{{ old('catatan') }}</textarea>
            </div>

            <x-button type="submit" size="lg" class="mt-5 w-full" x-bind:disabled="! jam || mengirim">
                <span x-text="mengirim ? 'Memproses…' : (jam ? 'Pesan Sekarang' : 'Pilih jam dulu')">Pesan Sekarang</span>
            </x-button>

            <p class="mt-3 text-center text-xs text-[var(--text-muted)]">
                Pembayaran dilakukan di gerai. Pesanan bisa dibatalkan paling lambat
                {{ \App\Http\Controllers\BookingController::BATAS_BATAL_JAM }} jam sebelum jadwal.
            </p>
        </div>
    </section>
    @endunless
</form>
@endsection
