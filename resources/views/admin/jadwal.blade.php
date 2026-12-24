@extends('layouts.admin')

@section('judul', 'Jadwal — '.config('app.name'))
@section('judul-halaman', 'Jadwal')
@section('subjudul', 'Jam buka mingguan, kuota tamu per jam, dan hari libur')

@section('konten')

<div class="grid gap-4 xl:grid-cols-12">

    {{-- ====================================== jam operasional mingguan --}}
    <form method="POST" action="{{ route('admin.jadwal.update') }}" class="xl:col-span-7">
        @csrf @method('PUT')

        <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
            <header class="border-b border-[var(--border)] px-5 py-4">
                <h2 class="font-display font-semibold text-[var(--text-strong)]">Jam buka mingguan</h2>
                <p class="mt-0.5 text-sm text-[var(--text-muted)]">
                    Slot pemesanan dibuat per jam, mulai dari jam buka sampai sebelum jam tutup.
                </p>
            </header>

            @error('hari')
                <div class="px-5 pt-4"><x-alert variant="critical">{{ $message }}</x-alert></div>
            @enderror

            <ul class="divide-y divide-[var(--border)]">
                @foreach ($hari as $h)
                    @php
                        $baris = $jadwal->get($h);
                        $tutup = old("hari.{$h}.tutup", $baris?->tutup) ? true : false;
                        $buka  = old("hari.{$h}.jam_buka", substr($baris?->jam_buka ?? '10:00:00', 0, 5));
                        $akhir = old("hari.{$h}.jam_tutup", substr($baris?->jam_tutup ?? '22:00:00', 0, 5));
                        $salah = $errors->has("hari.{$h}.jam_buka") || $errors->has("hari.{$h}.jam_tutup");
                    @endphp

                    <li class="px-5 py-3.5" x-data="{ tutup: {{ $tutup ? 'true' : 'false' }} }">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                            <span class="w-20 shrink-0 font-medium text-[var(--text-strong)]">{{ $h }}</span>

                            <div class="flex items-center gap-2" x-show="! tutup">
                                <label for="buka-{{ $h }}" class="sr-only">Jam buka {{ $h }}</label>
                                <input id="buka-{{ $h }}" type="time" name="hari[{{ $h }}][jam_buka]"
                                       value="{{ $buka }}" step="900"
                                       class="h-10 rounded-xl border bg-[var(--paper)] px-3 text-[var(--text-strong)]
                                              transition-colors duration-200
                                              {{ $salah ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">
                                <span class="text-[var(--text-muted)]" aria-hidden="true">–</span>
                                <label for="tutup-{{ $h }}" class="sr-only">Jam tutup {{ $h }}</label>
                                <input id="tutup-{{ $h }}" type="time" name="hari[{{ $h }}][jam_tutup]"
                                       value="{{ $akhir }}" step="900"
                                       class="h-10 rounded-xl border bg-[var(--paper)] px-3 text-[var(--text-strong)]
                                              transition-colors duration-200
                                              {{ $salah ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">
                            </div>

                            <p class="text-sm text-[var(--text-muted)]" x-show="tutup" x-cloak>
                                Gerai tutup sepanjang hari.
                            </p>

                            <label class="-my-1 ml-auto flex cursor-pointer items-center gap-2 py-1 text-sm">
                                <input type="checkbox" name="hari[{{ $h }}][tutup]" value="1"
                                       x-model="tutup" @checked($tutup)
                                       class="size-5 rounded border-[var(--border)] accent-gold-500">
                                <span class="text-[var(--text)]">Tutup</span>
                            </label>
                        </div>

                        @error("hari.{$h}.jam_buka")  <p class="mt-2 text-sm text-critical">{{ $message }}</p> @enderror
                        @error("hari.{$h}.jam_tutup") <p class="mt-2 text-sm text-critical">{{ $message }}</p> @enderror
                    </li>
                @endforeach
            </ul>

            {{-- ------------------------------------------- kuota per jam --}}
            <div class="border-t border-[var(--border)] px-5 py-4">
                <label for="kuota_slot" class="block text-sm font-medium text-[var(--text-strong)]">
                    Kuota tamu per jam
                </label>
                <div class="mt-1.5 flex flex-wrap items-center gap-3">
                    <input id="kuota_slot" name="kuota_slot" type="number" min="1" max="50"
                           value="{{ old('kuota_slot', $gerai->kuota_slot) }}"
                           placeholder="{{ $kapsterAktif }}"
                           class="h-11 w-28 rounded-xl border bg-[var(--paper)] px-4 text-[var(--text-strong)]
                                  transition-colors duration-200
                                  {{ $errors->has('kuota_slot') ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}">
                    <p class="min-w-0 flex-1 text-sm text-[var(--text-muted)]">
                        Kosongkan untuk mengikuti jumlah kapster aktif
                        (sekarang {{ $kapsterAktif }}). Kuota hanya memperketat, tidak menambah:
                        tamu per jam tetap tidak bisa melebihi jumlah kapster yang bekerja hari itu.
                    </p>
                </div>
                @error('kuota_slot') <p class="mt-2 text-sm text-critical">{{ $message }}</p> @enderror
            </div>

            <div class="border-t border-[var(--border)] px-5 py-4">
                <x-button type="submit">Simpan Jam Operasional</x-button>
            </div>
        </div>
    </form>

    {{-- =================================================== hari libur --}}
    <div class="space-y-4 xl:col-span-5">
        <form method="POST" action="{{ route('admin.jadwal.libur') }}"
              class="space-y-4 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
            @csrf
            <div>
                <h2 class="font-display font-semibold text-[var(--text-strong)]">Tambah hari libur</h2>
                <p class="mt-0.5 text-sm text-[var(--text-muted)]">
                    Menutup gerai pada tanggal tertentu, di luar jadwal mingguan.
                </p>
            </div>

            <x-input label="Keterangan" name="keterangan" required placeholder="Libur Lebaran" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-input label="Mulai" name="mulai" type="date" required
                         :value="today()->toDateString()" />
                <x-input label="Selesai" name="selesai" type="date" required
                         :value="today()->toDateString()" />
            </div>

            <x-button type="submit" variant="secondary" class="w-full">Simpan Libur</x-button>
        </form>

        <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
            <header class="border-b border-[var(--border)] px-5 py-4">
                <h2 class="font-display font-semibold text-[var(--text-strong)]">Libur mendatang</h2>
            </header>

            @if ($libur->isEmpty())
                <p class="px-5 py-10 text-center text-sm text-[var(--text-muted)]">
                    Belum ada tanggal libur. Gerai mengikuti jadwal mingguan saja.
                </p>
            @else
                <ul class="divide-y divide-[var(--border)]">
                    @foreach ($libur as $l)
                        <li class="flex items-center gap-3 px-5 py-3.5">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-[var(--text-strong)]">{{ $l->keterangan }}</p>
                                <p class="text-sm text-[var(--text-muted)]">
                                    {{ $l->rentang_format }}
                                    <span class="text-xs">· {{ $l->jumlah_hari }} hari</span>
                                </p>
                            </div>

                            <form method="POST" action="{{ route('admin.jadwal.libur.hapus', $l) }}"
                                  onsubmit="return confirm('Hapus libur {{ $l->keterangan }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" aria-label="Hapus libur {{ $l->keterangan }}"
                                        class="inline-flex size-9 items-center justify-center rounded-xl
                                               text-[var(--text-muted)] transition-colors duration-200
                                               hover:bg-[var(--cream-50)] hover:text-critical
                                               focus-visible:ring-2 focus-visible:ring-gold-500">
                                    <svg class="size-4.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M4 7h16M9 7V5h6v2M6.5 7l1 13h9l1-13M10 11v5M14 11v5"/>
                                    </svg>
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>

@endsection
