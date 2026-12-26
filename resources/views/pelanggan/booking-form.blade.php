@extends('layouts.app')

@section('judul', 'Pesan di '.$gerai->nama.' — '.config('app.name'))

@php
    $kunci    = array_keys($daftarLangkah);
    $posisi   = array_search($langkah, $kunci, true);
    $url      = fn (string $k) => route('booking.create', [$gerai, ...$pilihan, 'langkah' => $k]);
    $kembali  = $posisi > 0 ? $url($kunci[$posisi - 1]) : route('gerai.show', $gerai);
    $lanjut   = $kunci[$posisi + 1] ?? null;
    $namaKapster = $kapsterId ? $kapster->firstWhere('id', $kapsterId)->nama : 'Siapa saja';

    // kartu pilihan: tandanya mengikuti radio di dalamnya, tanpa JavaScript
    $kartu = 'flex cursor-pointer items-center gap-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-4
              transition-colors duration-200 hover:border-gold-400
              has-checked:border-gold-500 has-checked:bg-gold-500/8 has-checked:ring-1 has-checked:ring-gold-500';
    $judul = 'font-display text-xl font-semibold text-[var(--text-strong)]';
    // menempel di atas navigasi bawah, supaya tombolnya terlihat di daftar yang panjang
    $bilah = 'sticky bottom-[var(--nav-bawah)] z-30 -mx-4 mt-8 border-t border-[var(--border)] bg-[var(--paper)]
              px-4 py-3 sm:mx-0 sm:rounded-2xl sm:border';
@endphp

@section('konten')
<div class="mx-auto max-w-3xl">
    <nav aria-label="Remah roti" class="text-sm text-[var(--text-muted)]">
        <a href="{{ route('gerai.show', $gerai) }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">{{ $gerai->nama }}</a>
        <span aria-hidden="true" class="mx-2">/</span>
        <span class="text-[var(--text-strong)]">Pesan jadwal</span>
    </nav>

    <h1 class="mt-3 font-display text-2xl font-bold text-[var(--text-strong)] sm:text-3xl">
        Pesan jadwal di {{ $gerai->nama }}
    </h1>

    <x-langkah-tautan :daftar="$daftarLangkah" :kini="$langkah" :url="$url" class="mt-6" />

    @if ($errors->any())
        <x-alert variant="critical" title="Pesanan belum bisa diproses" class="mt-6">
            @foreach ($errors->all() as $pesan)
                <p>{{ $pesan }}</p>
            @endforeach
        </x-alert>
    @elseif ($kurang)
        <x-alert variant="warning" class="mt-6">{{ $kurang }}</x-alert>
    @endif

    @if ($langkah !== 'konfirmasi')
    {{-- tiap langkah mengirim pilihannya lewat GET bersama pilihan dari langkah
         lain, jadi tombol Kembali peramban dan muat ulang tidak menghilangkannya --}}
    <form method="GET" action="{{ route('booking.create', $gerai) }}" class="mt-8"
          x-data="wizardBooking" x-on:change="ubah($event)">
        @foreach (Arr::except($pilihan, ['layanan' => ['service'], 'kapster' => ['barber'], 'jadwal' => ['tanggal', 'jam']][$langkah]) as $nama => $nilai)
            <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
        @endforeach

        @if ($langkah === 'layanan')
            {{-- ------------------------------------------------- layanan --}}
            <fieldset class="min-w-0">
                <legend class="{{ $judul }}">Mau layanan apa?</legend>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($layanan as $l)
                        <label class="{{ $kartu }}">
                            <input type="radio" name="service" value="{{ $l->id }}" @checked($terpilih?->id === $l->id)
                                   class="size-4 shrink-0 accent-[var(--gold-600)]">
                            <img src="{{ asset($l->foto) }}" alt="" class="size-12 shrink-0 rounded-xl">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-[var(--text-strong)]">{{ $l->nama }}</span>
                                <span class="block text-sm text-[var(--text-muted)]">{{ $l->durasi_menit }} menit</span>
                            </span>
                            <span class="shrink-0 font-display font-bold text-[var(--text-strong)]">{{ rupiah($l->harga) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

        @elseif ($langkah === 'kapster')
            {{-- ------------------------------------------------- kapster --}}
            <fieldset class="min-w-0">
                <legend class="{{ $judul }}">Mau dilayani siapa?</legend>
                <p class="mt-1 text-sm text-[var(--text-muted)]">Pilihan jam paling banyak kalau kamu memilih "Siapa saja".</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <label class="{{ $kartu }}">
                        <input type="radio" name="barber" value="" @checked($kapsterId === null)
                               class="size-4 shrink-0 accent-[var(--gold-600)]">
                        <span>
                            <span class="block font-semibold text-[var(--text-strong)]">Siapa saja</span>
                            <span class="block text-sm text-[var(--text-muted)]">Kapster yang kosong</span>
                        </span>
                    </label>
                    @foreach ($kapster as $k)
                        <label class="{{ $kartu }}">
                            <input type="radio" name="barber" value="{{ $k->id }}" @checked($kapsterId === $k->id)
                                   class="size-4 shrink-0 accent-[var(--gold-600)]">
                            <x-avatar :foto="$k->foto" :nama="$k->nama" class="size-10 rounded-full" />
                            <span class="min-w-0">
                                <span class="block font-semibold text-[var(--text-strong)]">{{ $k->nama }}</span>
                                <span class="block text-sm text-[var(--text-muted)]">{{ $k->spesialisasi }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

        @else
            {{-- -------------------------------------------------- jadwal --}}
            {{-- `min-w-0`: peramban memberi fieldset lebar minimum sebesar isinya, jadi
                 tanpa ini deretan tanggal memaksa seluruh halaman melebar, bukan
                 menggulir di dalam kotaknya sendiri. `relative` pada deretannya menahan
                 radio yang disembunyikan (absolute) supaya tidak ikut melebarkan halaman --}}
            <fieldset class="min-w-0" x-ref="tanggal">
                <legend class="{{ $judul }}">Tanggal berapa?</legend>
                <div class="relative mt-4 flex min-w-0 gap-2 overflow-x-auto pb-2" x-ref="deretTanggal">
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

            {{-- memuat ulang slot tanpa pindah langkah: dipakai skrip saat tanggal
                 berganti, dan terlihat sebagai tombol biasa kalau JavaScript mati --}}
            <x-button type="submit" name="langkah" value="jadwal" variant="secondary" size="sm" class="mt-3"
                      x-ref="segarkan" x-show="false">Tampilkan jam</x-button>

            <h2 class="mt-8 {{ $judul }}">
                Jam berapa?
                <span class="block font-sans text-sm font-normal text-[var(--text-muted)]">{{ tanggal_id($tanggal, 'l, j F Y') }}</span>
            </h2>

            @if ($sudahAda)
                <x-alert variant="info" class="mt-4" title="Kamu sudah punya booking pada tanggal ini">
                    <p>
                        {{ $sudahAda->barbershop->nama }}, pukul {{ jam_format($sudahAda->jam) }}.
                        Satu hari hanya bisa satu booking.
                        {{ $bisaBatal ? 'Pilih tanggal lain, atau batalkan dulu booking itu dari tiketnya.' : 'Pilih tanggal yang lain ya.' }}
                    </p>
                    <x-button href="{{ route('tiket', $sudahAda->kode_tiket) }}" variant="secondary" size="sm" class="mt-3">
                        Lihat Tiket
                    </x-button>
                </x-alert>
            @elseif ($libur)
                <x-alert variant="warning" class="mt-4">
                    Gerai tutup pada tanggal ini{{ $keteranganLibur ? ' — '.$keteranganLibur : '' }}. Pilih tanggal yang lain.
                </x-alert>
            @elseif ($slotJam->isEmpty())
                <x-alert variant="warning" class="mt-4">Belum ada slot untuk tanggal ini.</x-alert>
            @elseif ($slotJam->contains('alasan', 'libur'))
                <x-alert variant="warning" class="mt-4">
                    @if ($kapsterId)
                        {{ $namaKapster }} libur pada tanggal ini. Pilih tanggal atau kapster yang lain.
                    @else
                        Belum ada kapster yang bertugas pada tanggal ini. Pilih tanggal yang lain.
                    @endif
                </x-alert>
            @else
                <fieldset class="mt-4 min-w-0">
                    <legend class="sr-only">Slot jam yang tersedia</legend>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                        @foreach ($slotJam as $s)
                            <label class="relative {{ $s['tersedia'] ? 'cursor-pointer' : 'cursor-not-allowed' }}">
                                <input type="radio" name="jam" value="{{ $s['jam'] }}" class="sr-only peer"
                                       @disabled(! $s['tersedia']) @checked($jamTerpilih === $s['jam'])>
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
                                        {{ ! $s['tersedia'] ? $s['alasan'] : ($kapsterId ? 'kosong' : $s['sisa'].' kapster') }}
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        @endif

        <div class="{{ $bilah }}">
            @if ($langkah !== 'layanan')
                <p class="mb-2.5 flex justify-between gap-3 px-1 text-sm">
                    <span class="min-w-0 truncate text-[var(--text-muted)]">
                        {{ $terpilih->nama }}@if ($langkah === 'jadwal' && $kapster->isNotEmpty()) · {{ $namaKapster }}@endif
                    </span>
                    <span class="shrink-0 font-semibold text-[var(--text-strong)]">{{ rupiah($terpilih->harga) }}</span>
                </p>
            @endif
            <div class="flex gap-3">
                <x-button href="{{ $kembali }}" variant="secondary">Kembali</x-button>
                @if ($langkah === 'kapster')
                    <x-button type="submit" name="langkah" :value="$lanjut" class="flex-1">Lanjut</x-button>
                @elseif ($langkah === 'layanan' || $slotJam->contains('tersedia', true))
                    {{-- tanpa JavaScript tombolnya selalu aktif, dan server yang mengingatkan --}}
                    <x-button type="submit" name="langkah" :value="$lanjut" class="flex-1" x-bind:disabled="! dipilih">
                        <span x-text="dipilih ? 'Lanjut' : 'Pilih {{ $langkah === 'layanan' ? 'layanan' : 'jam' }} dulu'">Lanjut</span>
                    </x-button>
                @endif
            </div>
        </div>
    </form>

    @else
    {{-- ------------------------------------------------------ konfirmasi --}}
    <form method="POST" action="{{ route('booking.store', $gerai) }}" class="mt-8" x-data="konfirmasiBooking"
          x-on:submit="mengirim ? $event.preventDefault() : mengirim = true"
          x-on:pageshow.window="mengirim = false">
        @csrf
        <input type="hidden" name="service_id" value="{{ $terpilih->id }}">
        <input type="hidden" name="barber_id" value="{{ $kapsterId }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <input type="hidden" name="jam" value="{{ $jamTerpilih }}">

        <h2 class="{{ $judul }}">Sudah benar semua?</h2>

        <div class="mt-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] px-5">
            <dl class="divide-y divide-[var(--border)]">
                @foreach (array_filter([
                    ['Layanan', $terpilih->nama, $terpilih->durasi_menit.' menit', 'layanan'],
                    $kapster->isNotEmpty() ? ['Kapster', $namaKapster, $kapsterId ? null : 'Dipilihkan yang kosong', 'kapster'] : null,
                    ['Jadwal', tanggal_id($tanggal, 'l, j F Y'), 'pukul '.jam_format($jamTerpilih).' WIB', 'jadwal'],
                ]) as [$nama, $isi, $rincian, $k])
                    <div class="flex items-center justify-between gap-4 py-4">
                        <div class="min-w-0">
                            <dt class="text-sm text-[var(--text-muted)]">{{ $nama }}</dt>
                            <dd class="mt-0.5 font-semibold text-[var(--text-strong)]">
                                {{ $isi }}
                                @if ($rincian)<span class="block text-sm font-normal text-[var(--text)]">{{ $rincian }}</span>@endif
                            </dd>
                        </div>
                        <a href="{{ $url($k) }}" class="shrink-0 px-1 py-2 text-sm font-semibold text-gold-600 hover:underline">
                            Ubah<span class="sr-only"> {{ strtolower($nama) }}</span>
                        </a>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="font-semibold text-[var(--text-strong)]">Total</dt>
                    <dd class="font-display text-xl font-bold text-[var(--text-strong)]">{{ rupiah($terpilih->harga) }}</dd>
                </div>
            </dl>
        </div>

        <div class="mt-6 space-y-1.5">
            <label for="catatan" class="block text-sm font-medium text-[var(--text-strong)]">
                Catatan untuk kapster <span class="font-normal text-[var(--text-muted)]">(opsional)</span>
            </label>
            <textarea id="catatan" name="catatan" rows="2" maxlength="200" x-ref="catatan" x-on:input="simpan()"
                      placeholder="Contoh: tidak usah terlalu pendek di bagian samping."
                      class="w-full rounded-xl border border-[var(--border)] bg-[var(--paper)]
                             px-4 py-3 text-[var(--text-strong)] placeholder:text-[var(--text-muted)]
                             hover:border-gold-400 transition-colors duration-200">{{ old('catatan') }}</textarea>
        </div>

        <p class="mt-4 text-sm text-[var(--text-muted)]">
            Pembayaran dilakukan di gerai. Pesanan bisa dibatalkan paling lambat
            {{ \App\Http\Controllers\BookingController::BATAS_BATAL_JAM }} jam sebelum jadwal.
        </p>

        <div class="{{ $bilah }} flex gap-3">
            <x-button href="{{ $kembali }}" variant="secondary">Kembali</x-button>
            <x-button type="submit" class="flex-1" x-bind:disabled="mengirim">
                <span x-text="mengirim ? 'Memproses…' : 'Pesan Sekarang'">Pesan Sekarang</span>
            </x-button>
        </div>
    </form>
    @endif
</div>
@endsection
