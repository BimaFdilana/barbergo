@php
    $hasil   = session('validasi');
    $tiket   = ($hasil['status'] ?? null) === 'ketemu'
        ? \App\Models\Booking::withoutGlobalScope('tenant')
            ->with(['user:id,name,avatar', 'service:id,nama,durasi_menit', 'barber:id,nama'])
            ->find($hasil['booking_id'])
        : null;
@endphp

<x-chart.card class="xl:col-span-5"
    judul="Validasi tiket"
    keterangan="Ketik kode yang ditunjukkan pelanggan di meja kasir">

    <form method="POST" action="{{ route('admin.validasi') }}" class="flex gap-2">
        @csrf
        <div class="flex-1">
            <label for="kode" class="sr-only">Kode tiket</label>
            <div class="flex h-12 items-center rounded-xl border bg-[var(--paper)] pl-4
                        transition-colors duration-200
                        {{ $errors->has('kode') ? 'border-critical' : 'border-[var(--border)] focus-within:border-gold-500' }}">
                <span class="font-mono text-sm font-semibold text-[var(--text-muted)]">BRG-</span>
                <input id="kode" name="kode" type="text" autocomplete="off" maxlength="10"
                       placeholder="A1B2C3" value="{{ old('kode') }}"
                       class="h-full w-full bg-transparent px-1 font-mono text-lg font-semibold uppercase
                              tracking-wider text-[var(--text-strong)] outline-none
                              placeholder:font-normal placeholder:tracking-normal placeholder:text-[var(--text-muted)]">
            </div>
        </div>
        <x-button type="submit" size="lg">Validasi</x-button>
    </form>

    @error('kode')
        <p class="mt-2 text-sm text-critical">{{ $message }}</p>
    @enderror

    {{-- ---------------------------------------------------- hasil --}}
    @if (($hasil['status'] ?? null) === 'gagal')
        <x-alert variant="critical" title="Tiket tidak bisa divalidasi" class="mt-4">
            {{ $hasil['pesan'] }}
            <span class="mt-1 block text-[var(--text-muted)]">{{ $hasil['saran'] }}</span>
        </x-alert>
    @elseif ($tiket)
        <div class="mt-4 rounded-2xl border border-gold-500 bg-gold-500/8 p-4">
            <div class="flex items-start gap-3">
                <x-avatar :foto="$tiket->user->avatar" :nama="$tiket->user->name" class="size-11 rounded-full" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold text-[var(--text-strong)]">{{ $tiket->user->name }}</p>
                    <p class="truncate text-sm text-[var(--text-muted)]">
                        {{ $tiket->service->nama }} · {{ $tiket->service->durasi_menit }} menit
                        @if ($tiket->barber) · {{ $tiket->barber->nama }} @endif
                    </p>
                </div>
                <p class="shrink-0 font-mono text-sm font-bold text-[var(--text-strong)]">{{ $tiket->kode_tiket }}</p>
            </div>

            <dl class="mt-4 grid grid-cols-3 gap-3 border-t border-gold-500/30 pt-3 text-sm">
                <div>
                    <dt class="text-xs text-[var(--text-muted)]">Jadwal</dt>
                    <dd class="font-medium text-[var(--text-strong)]">
                        {{ tanggal_id($tiket->tanggal, 'j M') }} · {{ jam_format($tiket->jam) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-[var(--text-muted)]">Tarif</dt>
                    <dd class="font-medium text-[var(--text-strong)]">{{ rupiah($tiket->harga) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[var(--text-muted)]">Status</dt>
                    <dd>
                        <x-badge :variant="\App\Models\Booking::STATUS_META[$tiket->status]['warna']">
                            {{ $tiket->status_label }}
                        </x-badge>
                    </dd>
                </div>
            </dl>

            @if ($tiket->catatan)
                <p class="mt-3 rounded-lg bg-[var(--paper)] px-3 py-2 text-sm text-[var(--text)]">
                    <span class="text-[var(--text-muted)]">Catatan:</span> {{ $tiket->catatan }}
                </p>
            @endif

            @if ($tiket->status === 'menunggu')
                <form method="POST" action="{{ route('admin.validasi.selesai', $tiket) }}" class="mt-4">
                    @csrf
                    <x-button type="submit" class="w-full">
                        Tandai Selesai &amp; Catat {{ rupiah($tiket->harga) }}
                    </x-button>
                </form>
                <p class="mt-2 text-center text-xs text-[var(--text-muted)]">
                    Pemasukan tercatat otomatis, tidak perlu diketik ulang di halaman keuangan.
                </p>
            @endif
        </div>
    @endif

    {{-- --------------------------------------- riwayat validasi --}}
    @php
        $riwayat = \App\Models\Booking::withoutGlobalScope('tenant')
            ->with('user:id,name')
            ->where('barbershop_id', auth()->user()->barbershop_id)
            ->where('status', 'selesai')
            // data contoh punya jadwal yang belum lewat; validasi tidak mungkin
            // terjadi di masa depan, jadi yang seperti itu tidak ikut didaftar
            ->whereNotNull('dikonfirmasi_pada')
            ->where('dikonfirmasi_pada', '<=', now())
            ->latest('dikonfirmasi_pada')->take(5)->get();
    @endphp

    @if ($riwayat->isNotEmpty())
        <div class="mt-5 border-t border-[var(--border)] pt-4">
            <h3 class="text-xs font-semibold text-[var(--text-muted)]">Validasi terakhir</h3>
            <ul class="mt-2 space-y-1.5">
                @foreach ($riwayat as $r)
                    <li class="flex items-center gap-3 text-xs">
                        <span class="font-mono font-medium text-[var(--text-strong)]">{{ $r->kode_tiket }}</span>
                        <span class="min-w-0 flex-1 truncate text-[var(--text-muted)]">{{ $r->user->name }}</span>
                        <span class="shrink-0 tabular-nums text-[var(--text-muted)]">
                            {{ $r->dikonfirmasi_pada->diffForHumans(short: true) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</x-chart.card>
