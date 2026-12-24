@php $baru = ! $kapster->exists; @endphp

@extends('layouts.admin')

@section('judul', ($baru ? 'Kapster Baru' : 'Ubah '.$kapster->nama).' — '.config('app.name'))
@section('judul-halaman', $baru ? 'Kapster Baru' : 'Ubah Kapster')
@section('subjudul', $baru ? 'Tambahkan kapster beserta hari kerjanya' : $kapster->nama)

@section('konten')

<form method="POST" enctype="multipart/form-data"
      action="{{ $baru ? route('admin.kapster.store') : route('admin.kapster.update', $kapster) }}"
      class="max-w-2xl space-y-4">
    @csrf
    @unless ($baru) @method('PUT') @endunless

    <div class="space-y-5 rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
        <x-input label="Nama kapster" name="nama" :value="$kapster->nama" required
                 placeholder="Dimas Aryo" autofocus />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input label="Spesialisasi" name="spesialisasi" :value="$kapster->spesialisasi"
                     placeholder="Fade & undercut" hint="Ditampilkan saat pelanggan memilih kapster." />

            <x-input label="Nomor telepon" name="telp" type="tel" :value="$kapster->telp"
                     placeholder="0812-3456-7890" hint="Untuk dihubungi internal. Boleh dikosongkan." />
        </div>

        <x-foto-unggah name="foto" label="Foto kapster" :value="$kapster->foto" bulat />
    </div>

    <fieldset class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
        <legend class="px-1 text-sm font-medium text-[var(--text-strong)]">Hari kerja</legend>
        <p class="mt-1 text-sm text-[var(--text-muted)]">
            Kapster hanya muncul sebagai pilihan pada hari yang dicentang.
        </p>

        @php $terpilih = old('hari_kerja', $kapster->hari_kerja ?? $hari); @endphp

        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
            @foreach ($hari as $h)
                <li>
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-2.5
                                  transition-colors duration-200 has-checked:border-gold-500
                                  has-checked:bg-gold-500/10 border-[var(--border)]">
                        <input type="checkbox" name="hari_kerja[]" value="{{ $h }}"
                               @checked(in_array($h, (array) $terpilih, true))
                               class="size-4.5 shrink-0 rounded border-[var(--border)] accent-gold-500">
                        <span class="text-sm font-medium text-[var(--text-strong)]">{{ $h }}</span>
                    </label>
                </li>
            @endforeach
        </ul>

        @error('hari_kerja')
            <p class="mt-3 text-sm text-critical">{{ $message }}</p>
        @enderror

        <label class="mt-5 flex items-start gap-3 border-t border-[var(--border)] pt-5">
            <input type="hidden" name="aktif" value="0">
            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $kapster->aktif ?? true))
                   class="mt-0.5 size-5 shrink-0 rounded border-[var(--border)] accent-gold-500">
            <span class="text-sm">
                <span class="font-medium text-[var(--text-strong)]">Aktif</span>
                <span class="block text-[var(--text-muted)]">
                    Kapster nonaktif tidak kebagian jadwal baru, tapi riwayat bookingnya tetap utuh.
                </span>
            </span>
        </label>
    </fieldset>

    <div class="flex items-center gap-3">
        <x-button type="submit">{{ $baru ? 'Simpan Kapster' : 'Simpan Perubahan' }}</x-button>
        <x-button href="{{ route('admin.kapster.index') }}" variant="ghost">Batal</x-button>
    </div>
</form>

@endsection
