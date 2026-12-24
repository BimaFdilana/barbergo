@php $baru = ! $layanan->exists; @endphp

@extends('layouts.admin')

@section('judul', ($baru ? 'Layanan Baru' : 'Ubah '.$layanan->nama).' — '.config('app.name'))
@section('judul-halaman', $baru ? 'Layanan Baru' : 'Ubah Layanan')
@section('subjudul', $baru ? 'Tambahkan layanan yang bisa dipesan pelanggan' : $layanan->nama)

@section('konten')

<form method="POST" enctype="multipart/form-data"
      action="{{ $baru ? route('admin.layanan.store') : route('admin.layanan.update', $layanan) }}"
      class="max-w-2xl space-y-4">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <div class="space-y-5 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
        <x-input label="Nama layanan" name="nama" :value="$layanan->nama" required
                 placeholder="Regular Hair Cut" autofocus />

        <div class="space-y-1.5">
            <label for="deskripsi" class="block text-sm font-medium text-[var(--text-strong)]">
                Deskripsi
            </label>
            <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="500"
                      placeholder="Potong rambut rapi dengan keramas dan pijat ringan."
                      class="w-full rounded-xl border bg-[var(--paper)] px-4 py-3 text-[var(--text-strong)]
                             transition-colors duration-200 placeholder:text-[var(--text-muted)]
                             {{ $errors->has('deskripsi') ? 'border-critical' : 'border-[var(--border)] hover:border-gold-400' }}"
                      >{{ old('deskripsi', $layanan->deskripsi) }}</textarea>
            @error('deskripsi')
                <p class="text-sm text-critical">{{ $message }}</p>
            @else
                <p class="text-sm text-[var(--text-muted)]">Ditampilkan di halaman gerai. Boleh dikosongkan.</p>
            @enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input label="Tarif" name="harga" inputmode="numeric" required
                     :value="$layanan->harga" placeholder="45000"
                     hint="Dalam rupiah, tanpa titik."
                     icon='<span class="text-sm font-medium">Rp</span>' class="pl-11" />

            <x-input label="Durasi (menit)" name="durasi_menit" type="number" required
                     :value="$layanan->durasi_menit ?? 30" min="15" max="240" step="5"
                     hint="Antara 15 dan 240 menit." />
        </div>

        <x-foto-unggah name="foto" label="Foto layanan" :value="$layanan->foto" />

        <label class="flex items-start gap-3">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $layanan->aktif ?? true))
                   class="mt-0.5 size-5 shrink-0 rounded border-[var(--border)] accent-gold-500">
            <span class="text-sm">
                <span class="font-medium text-[var(--text-strong)]">Tampilkan di halaman pemesanan</span>
                <span class="block text-[var(--text-muted)]">
                    Layanan nonaktif tetap tersimpan beserta riwayat bookingnya, hanya tidak bisa dipesan lagi.
                </span>
            </span>
        </label>
    </div>

    <div class="flex items-center gap-3">
        <x-button type="submit">{{ $baru ? 'Simpan Layanan' : 'Simpan Perubahan' }}</x-button>
        <x-button href="{{ route('admin.layanan.index') }}" variant="ghost">Batal</x-button>
    </div>
</form>

@endsection
