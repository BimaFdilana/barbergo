@extends('layouts.super')

@section('judul', $mitra->nama.' — '.config('app.name'))
@section('judul-halaman', $mitra->nama)
@section('subjudul', $mitra->statusLabel().' · terdaftar '.tanggal_id($mitra->created_at, 'j F Y'))

@section('aksi-topbar')
    <x-button href="{{ route('super.mitra') }}" variant="ghost" size="sm">Semua mitra</x-button>
@endsection

@section('konten')

<x-flash />

@if ($mitra->catatan_admin && in_array($mitra->status, ['ditolak', 'nonaktif'], true))
    <x-alert variant="warning" class="mb-4">
        <strong>Catatan keputusan:</strong> {{ $mitra->catatan_admin }}
    </x-alert>
@endif

<div class="grid gap-4 lg:grid-cols-3">

    {{-- keputusan dulu: itu alasan halaman ini dibuka --}}
    <section class="order-first rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5 lg:order-last">
        <h2 class="font-display font-semibold text-[var(--text-strong)]">Status mitra</h2>

        <p class="mt-1 text-sm text-[var(--text-muted)]">
            @if ($mitra->menungguVerifikasi())
                Gerai ini belum tayang. Periksa alamat, jam buka, dan kontaknya sebelum menyetujui.
            @elseif ($mitra->tayang())
                Tayang di pencarian pelanggan sejak
                {{ $mitra->diverifikasi_pada ? tanggal_id($mitra->diverifikasi_pada, 'j F Y') : 'awal' }}.
            @else
                Tidak tayang di pencarian pelanggan.
            @endif
        </p>

        <form method="POST" action="{{ route('super.mitra.status', $mitra) }}" class="mt-4"
              x-data="{ status: @js(old('status', $mitra->status)) }">
            @csrf @method('PATCH')

            <fieldset>
                <legend class="mb-2 text-sm font-medium text-[var(--text-strong)]">Ubah status</legend>

                <div class="space-y-2">
                    @foreach (\App\Models\Barbershop::STATUS_META as $nilai => $meta)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border px-4 py-3
                                      transition-colors duration-200 has-checked:border-gold-500
                                      has-checked:bg-[var(--cream-50)] border-[var(--border)]
                                      hover:border-gold-400">
                            <input type="radio" name="status" value="{{ $nilai }}" x-model="status"
                                   @checked(old('status', $mitra->status) === $nilai)
                                   class="mt-0.5 size-4 shrink-0 accent-gold-500">
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-[var(--text-strong)]">{{ $meta['label'] }}</span>
                                <span class="block text-xs text-[var(--text-muted)]">
                                    {{ [
                                        'menunggu' => 'Kembalikan ke antrean pemeriksaan.',
                                        'aktif'    => 'Tayang di pencarian dan bisa menerima booking.',
                                        'ditolak'  => 'Pendaftaran tidak diterima; data tetap tersimpan.',
                                        'nonaktif' => 'Bekukan gerai yang bermasalah; booking lama tidak ikut batal.',
                                    ][$nilai] }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('status') <p class="mt-1.5 text-sm text-[var(--status-critical)]">{{ $message }}</p> @enderror
            </fieldset>

            {{-- alasan hanya diminta untuk keputusan yang merugikan mitra --}}
            <div x-show="status === 'ditolak' || status === 'nonaktif'" x-cloak x-collapse class="mt-4">
                <label for="catatan" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">
                    Alasan <span class="text-[var(--status-critical)]">*</span>
                </label>
                <textarea id="catatan" name="catatan" rows="3"
                          placeholder="Misalnya: alamat tidak ditemukan saat survei."
                          class="w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4 py-3
                                 text-[var(--text-strong)] transition-colors duration-200
                                 hover:border-gold-400">{{ old('catatan', $mitra->catatan_admin) }}</textarea>
                <p class="mt-1.5 text-xs text-[var(--text-muted)]">
                    Tersimpan di catatan gerai supaya keputusannya bisa dibaca ulang.
                </p>
                @error('catatan') <p class="mt-1.5 text-sm text-[var(--status-critical)]">{{ $message }}</p> @enderror
            </div>

            <x-button type="submit" class="mt-4 w-full">Simpan Status</x-button>
        </form>
    </section>

    <div class="space-y-4 lg:col-span-2">

        {{-- ringkasan angka --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Booking', number_format($mitra->bookings_count, 0, ',', '.'), $menunggu.' belum selesai'],
                ['Omzet', rupiah($omzet), 'Seluruh riwayat'],
                ['Rating', $mitra->rating ? number_format($mitra->rating, 1, ',', '.') : '—', $mitra->reviews_count.' ulasan'],
                ['Kapasitas', $mitra->services_count.' / '.$mitra->barbers_count, 'Layanan / kapster'],
            ] as [$label, $nilai, $sub])
                <x-kpi :label="$label" :nilai="$nilai" :bandingan="$sub" />
            @endforeach
        </div>

        {{-- profil gerai --}}
        <section class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
            <h2 class="font-display font-semibold text-[var(--text-strong)]">Profil gerai</h2>

            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    ['Pemilik', $pemilik?->name ?? 'Belum ada pemilik'],
                    ['Email pemilik', $pemilik?->email ?? '—'],
                    ['Telepon gerai', $mitra->telp ?? '—'],
                    // koordinat selalu bertitik: dengan koma desimal, satu pasang
                    // lintang-bujur terbaca seperti empat angka terpisah
                    ['Koordinat', number_format($mitra->lat, 6, '.', '').', '.number_format($mitra->lng, 6, '.', '')],
                ] as [$label, $nilai])
                    <div class="min-w-0">
                        <dt class="text-sm text-[var(--text-muted)]">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words text-[var(--text-strong)]">{{ $nilai }}</dd>
                    </div>
                @endforeach

                <div class="min-w-0 sm:col-span-2">
                    <dt class="text-sm text-[var(--text-muted)]">Alamat</dt>
                    <dd class="mt-0.5 text-[var(--text-strong)]">{{ $mitra->alamat }}</dd>
                </div>
            </dl>

            <h3 class="mt-6 text-sm font-medium text-[var(--text-strong)]">Jam operasional</h3>
            <ul class="mt-2 grid gap-x-6 gap-y-1 sm:grid-cols-2">
                @foreach (\App\Models\OperatingHour::HARI as $hari)
                    @php $j = $jam[$hari] ?? null; @endphp
                    <li class="flex items-baseline justify-between gap-3 text-sm">
                        <span class="text-[var(--text-muted)]">{{ $hari }}</span>
                        <span class="tabular-nums {{ $j && ! $j->tutup ? 'text-[var(--text-strong)]' : 'text-[var(--text-muted)]' }}">
                            {{ $j === null ? 'belum diatur' : ($j->tutup ? 'tutup' : jam_format($j->jam_buka).'–'.jam_format($j->jam_tutup)) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- suara pelanggan --}}
        <section class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
            <h2 class="font-display font-semibold text-[var(--text-strong)]">Ulasan terbaru</h2>

            @if ($ulasan->isEmpty())
                <p class="mt-3 text-sm text-[var(--text-muted)]">Belum ada ulasan untuk gerai ini.</p>
            @else
                <ul class="mt-4 space-y-4">
                    @foreach ($ulasan as $u)
                        <li class="flex gap-3">
                            <x-avatar :foto="$u->user?->avatar" :nama="$u->user?->name" class="size-9 rounded-lg" />
                            <div class="min-w-0">
                                <p class="text-sm">
                                    <span class="font-medium text-[var(--text-strong)]">{{ $u->user?->name ?? 'Pelanggan' }}</span>
                                    <span class="text-[var(--text-muted)]">
                                        · {{ $u->rating }} dari 5 · {{ tanggal_id($u->created_at, 'j M Y') }}
                                    </span>
                                </p>
                                @if ($u->komentar)
                                    <p class="mt-1 text-sm text-[var(--text)]">{{ $u->komentar }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>

@endsection
