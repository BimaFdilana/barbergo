@extends('layouts.admin')

@php $baru = ! $transaksi->exists; @endphp

@section('judul', ($baru ? 'Catat Transaksi' : 'Ubah Transaksi').' — '.config('app.name'))
@section('judul-halaman', $baru ? 'Catat Transaksi' : 'Ubah Transaksi')
@section('subjudul', $baru
    ? 'Pengeluaran gerai, atau pemasukan di luar booking'
    : 'Transaksi yang dicatat manual')

@section('konten')

<form method="POST" class="max-w-2xl"
      action="{{ $baru ? route('admin.keuangan.store') : route('admin.keuangan.update', $transaksi) }}"
      x-data="{ jenis: @js(old('jenis', $transaksi->jenis ?? 'pengeluaran')) }">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <x-flash />

    @if ($errors->any())
        <x-alert variant="critical" class="mb-4">
            Ada {{ $errors->count() }} isian yang perlu diperbaiki.
        </x-alert>
    @endif

    <div class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">

        {{-- jenis: menentukan daftar kategori di bawahnya --}}
        <fieldset>
            <legend class="mb-1.5 text-sm font-medium text-[var(--text-strong)]">
                Jenis transaksi <span class="text-[var(--status-critical)]">*</span>
            </legend>

            <div class="flex flex-wrap gap-2">
                @foreach (['pengeluaran' => 'Pengeluaran', 'pemasukan' => 'Pemasukan di luar booking'] as $nilai => $teks)
                    <label class="cursor-pointer">
                        <input type="radio" name="jenis" value="{{ $nilai }}" class="peer sr-only"
                               x-model="jenis" @checked(old('jenis', $transaksi->jenis ?? 'pengeluaran') === $nilai)>
                        <span class="block rounded-xl border border-[var(--border)] px-4 py-2.5 text-sm font-medium
                                     text-[var(--text-muted)] transition-colors duration-200
                                     hover:border-gold-400 peer-checked:border-gold-500
                                     peer-checked:bg-gold-500 peer-checked:text-ink-900
                                     peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500">
                            {{ $teks }}
                        </span>
                    </label>
                @endforeach
            </div>

            <p class="mt-2 text-sm text-[var(--text-muted)]">
                Pemasukan dari booking yang selesai sudah tercatat sendiri — tidak perlu ditulis ulang di sini.
            </p>
            @error('jenis') <p class="mt-1.5 text-sm text-[var(--status-critical)]">{{ $message }}</p> @enderror
        </fieldset>

        {{-- kategori: dua daftar, yang tidak terpakai dilepas dari DOM supaya
             tidak ikut terkirim --}}
        <div class="mt-5">
            <label for="kategori" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">
                Kategori <span class="text-[var(--status-critical)]">*</span>
            </label>

            <template x-if="jenis === 'pengeluaran'">
                <select id="kategori" name="kategori"
                        class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                               text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    @foreach (\App\Models\Transaction::KATEGORI_PENGELUARAN as $k)
                        <option value="{{ $k }}" @selected(old('kategori', $transaksi->kategori) === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </template>

            <template x-if="jenis === 'pemasukan'">
                <select id="kategori" name="kategori"
                        class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                               text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    @foreach (\App\Http\Requests\Admin\TransaksiRequest::KATEGORI_PEMASUKAN as $k)
                        <option value="{{ $k }}" @selected(old('kategori', $transaksi->kategori) === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </template>

            @error('kategori') <p class="mt-1.5 text-sm text-[var(--status-critical)]">{{ $message }}</p> @enderror
        </div>

        <x-input class="mt-5" name="deskripsi" label="Keterangan" required
                 :value="old('deskripsi', $transaksi->deskripsi)"
                 placeholder="Misalnya: Bayar listrik Desember"
                 hint="Tulis sejelas mungkin — ini yang akan terbaca di laporan nanti." />

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <x-input name="nominal" label="Nominal" required inputmode="numeric"
                     :value="old('nominal', $transaksi->nominal ? number_format($transaksi->nominal, 0, ',', '.') : '')"
                     placeholder="150.000" hint="Rupiah, tanpa koma." />

            <x-input name="tanggal" label="Tanggal" type="date" required
                     :value="old('tanggal', optional($transaksi->tanggal)->format('Y-m-d') ?? today()->toDateString())"
                     :max="today()->toDateString()"
                     hint="Boleh mundur untuk mencatat nota lama." />
        </div>
    </div>

    <div class="mt-5 flex flex-wrap items-center gap-3">
        <x-button type="submit">{{ $baru ? 'Simpan Transaksi' : 'Simpan Perubahan' }}</x-button>
        <x-button href="{{ route('admin.keuangan') }}" variant="ghost">Batal</x-button>
    </div>
</form>

@endsection
