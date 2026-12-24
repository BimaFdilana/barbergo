{{-- Satu baris penyaring di atas seluruh angka: periode dulu, baru saringan
     isi tabel. Periode ikut terbawa ke laporan dan ekspor lewat query string. --}}
<form method="GET" x-data="{ kustom: {{ $rentang['kustom'] ? 'true' : 'false' }} }"
      class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-4">

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm font-medium text-[var(--text-strong)]">Periode</span>

        @foreach ($pilihan as $nilai => $teks)
            <label class="cursor-pointer">
                <input type="radio" name="periode" value="{{ $nilai }}" class="peer sr-only"
                       @checked(! $rentang['kustom'] && $rentang['kunci'] === $nilai)
                       x-on:change="kustom = false; $el.form.requestSubmit()">
                <span class="block rounded-lg border px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                             peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                             {{ ! $rentang['kustom'] && $rentang['kunci'] === $nilai
                                ? 'border-gold-500 bg-gold-500 text-ink-900'
                                : 'border-[var(--border)] text-[var(--text-muted)] hover:border-gold-400 hover:text-[var(--text-strong)]' }}">
                    {{ $teks }}
                </span>
            </label>
        @endforeach

        <button type="button" x-on:click="kustom = ! kustom"
                class="rounded-lg border px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                       focus-visible:ring-2 focus-visible:ring-gold-500
                       {{ $rentang['kustom']
                          ? 'border-gold-500 bg-gold-500 text-ink-900'
                          : 'border-[var(--border)] text-[var(--text-muted)] hover:border-gold-400 hover:text-[var(--text-strong)]' }}">
            Rentang sendiri
        </button>
    </div>

    <div x-show="kustom" x-cloak x-collapse class="mt-3 flex flex-wrap items-end gap-3">
        <div>
            <label for="dari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Dari</label>
            <input id="dari" name="dari" type="date" value="{{ request('dari') }}"
                   class="h-11 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3
                          text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
        </div>
        <div>
            <label for="sampai" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Sampai</label>
            <input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}"
                   class="h-11 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3
                          text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
        </div>
        <x-button type="submit" variant="secondary" class="h-11">Terapkan rentang</x-button>
    </div>

    {{-- halaman laporan hanya memakai bagian periode: saringan isi tabel
         tidak dikirim ke sana, jadi baris keduanya tidak ikut dirender --}}
    @if (isset($kategori) && isset($saringan))
        <div class="mt-4 flex flex-wrap items-end gap-3 border-t border-[var(--border)] pt-4">
            <div class="min-w-50 flex-1">
                <label for="cari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">
                    Cari transaksi
                </label>
                <input id="cari" name="cari" type="search" value="{{ $saringan['cari'] }}"
                       placeholder="Keterangan atau kategori"
                       class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                              text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
            </div>

            <div>
                <label for="jenis" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Jenis</label>
                <select id="jenis" name="jenis" x-on:change="$el.form.requestSubmit()"
                        class="h-11 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3
                               text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    <option value="">Semua</option>
                    <option value="pemasukan" @selected($saringan['jenis'] === 'pemasukan')>Pemasukan</option>
                    <option value="pengeluaran" @selected($saringan['jenis'] === 'pengeluaran')>Pengeluaran</option>
                </select>
            </div>

            <div>
                <label for="kategori" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Kategori</label>
                <select id="kategori" name="kategori" x-on:change="$el.form.requestSubmit()"
                        class="h-11 max-w-45 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3
                               text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    <option value="">Semua</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k }}" @selected($saringan['kategori'] === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="sumber" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Sumber</label>
                <select id="sumber" name="sumber" x-on:change="$el.form.requestSubmit()"
                        class="h-11 rounded-xl border border-[var(--border)] bg-[var(--paper)] px-3
                               text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
                    <option value="">Semua</option>
                    <option value="otomatis" @selected($saringan['sumber'] === 'otomatis')>Dari booking</option>
                    <option value="manual" @selected($saringan['sumber'] === 'manual')>Dicatat manual</option>
                </select>
            </div>

            <x-button type="submit" variant="secondary" class="h-11">Terapkan</x-button>

            @if ($saringan['cari'] || $saringan['jenis'] || $saringan['kategori'] || $saringan['sumber'])
                <a href="{{ route('admin.keuangan', request()->only('periode', 'dari', 'sampai')) }}"
                   class="h-11 px-2 text-sm leading-11 text-[var(--text-muted)] underline
                          underline-offset-4 hover:text-[var(--text-strong)]">
                    Bersihkan saringan
                </a>
            @endif
        </div>
    @endif
</form>
