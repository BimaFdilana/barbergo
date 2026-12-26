@extends('layouts.app')

@section('judul', $gerai->nama.' — '.config('app.name'))

@section('konten')
<nav aria-label="Remah roti" class="text-sm text-[var(--text-muted)]">
    <a href="{{ route('cari') }}" class="-my-1 inline-block py-1 hover:text-gold-600 hover:underline">Cari barbershop</a>
    <span aria-hidden="true" class="mx-2">/</span>
    <span class="text-[var(--text-strong)]">{{ $gerai->nama }}</span>
</nav>

{{-- ------------------------------------------------------------ profil --}}
<header class="mt-5 grid grid-cols-[minmax(0,1fr)] gap-6 {{ $gerai->foto ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:items-center lg:gap-10' : '' }}">
    @if ($gerai->foto)
        <img src="{{ asset($gerai->foto) }}" alt="Tampilan {{ $gerai->nama }}"
             class="aspect-4/3 w-full rounded-3xl object-cover lg:order-2" width="1200" height="900">
    @endif

    <div class="min-w-0">
        <img src="{{ asset($gerai->logo) }}" alt="" class="mb-4 size-16 rounded-full" width="64" height="64">
        <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
            <h1 class="font-display text-3xl font-bold text-[var(--text-strong)]">{{ $gerai->nama }}</h1>
            @if ($jarak)
                <span class="rounded-full bg-gold-500/15 px-3.5 py-1.5 text-sm font-semibold text-[var(--text-strong)]">
                    {{ $jarak }} dari titik kamu
                </span>
            @endif
        </div>

        <p class="mt-2 max-w-2xl text-[var(--text-muted)]">{{ $gerai->alamat }}</p>

        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            <span class="flex items-center gap-1.5">
                <svg class="size-4 text-gold-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                </svg>
                @if ($gerai->rata_rating)
                    <strong class="text-[var(--text-strong)]">{{ number_format($gerai->rata_rating, 1, ',', '.') }}</strong>
                    <span class="text-[var(--text-muted)]">({{ $gerai->reviews_count }} ulasan)</span>
                @else
                    <span class="text-[var(--text-muted)]">Belum ada ulasan</span>
                @endif
            </span>

            @if ($gerai->sedang_buka)
                <x-badge variant="good">Buka sampai {{ jam_format($gerai->jam_hari_ini['tutup']) }}</x-badge>
            @else
                <x-badge variant="neutral">{{ $gerai->buka_nanti ? 'Tutup · buka '.jam_format($gerai->buka_nanti) : 'Tutup' }}</x-badge>
            @endif

            @if ($gerai->telp)
                <span class="text-[var(--text-muted)]">{{ $gerai->telp }}</span>
            @endif
        </div>

        @if ($gerai->deskripsi)
            <p class="mt-4 max-w-2xl leading-relaxed text-[var(--text)]">{{ $gerai->deskripsi }}</p>
        @endif

        <x-button href="{{ route('booking.create', $gerai) }}" size="lg" class="mt-6">
            Pesan Jadwal
        </x-button>
    </div>
</header>

<div class="mt-8 grid gap-8 lg:grid-cols-[1fr_minmax(0,20rem)] lg:items-start">
    <div class="space-y-10">
        {{-- ------------------------------------------------------ layanan --}}
        <section aria-labelledby="judul-layanan">
            <h2 id="judul-layanan" class="font-display text-xl font-bold text-[var(--text-strong)]">
                Layanan &amp; tarif
            </h2>

            <ul class="mt-4 divide-y divide-[var(--border)] overflow-hidden rounded-2xl
                       border border-[var(--border)] bg-[var(--paper)]">
                @foreach ($layanan as $l)
                    <li class="flex items-center gap-4 p-5">
                        <img src="{{ asset($l->foto) }}" alt="" class="size-14 shrink-0 rounded-xl">
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold text-[var(--text-strong)]">{{ $l->nama }}</h3>
                            @if ($l->deskripsi)
                                <p class="mt-0.5 line-clamp-1 text-sm text-[var(--text-muted)]">{{ $l->deskripsi }}</p>
                            @endif
                            <p class="mt-1 text-sm text-[var(--text-muted)]">{{ $l->durasi_menit }} menit</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-display text-lg font-bold text-[var(--text-strong)]">
                                {{ rupiah($l->harga) }}
                            </p>
                            <x-button href="{{ route('booking.create', [$gerai, 'service' => $l->id]) }}"
                                      variant="secondary" size="sm" class="mt-2">
                                Pesan
                            </x-button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- ------------------------------------------------------ kapster --}}
        @if ($kapster->isNotEmpty())
            <section aria-labelledby="judul-kapster">
                <h2 id="judul-kapster" class="font-display text-xl font-bold text-[var(--text-strong)]">
                    Kapster
                </h2>

                <ul class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($kapster as $k)
                        <li class="flex items-center gap-4 rounded-2xl border border-[var(--border)]
                                   bg-[var(--paper)] p-4">
                            <x-avatar :foto="$k->foto" :nama="$k->nama" class="size-12 rounded-full" />
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold text-[var(--text-strong)]">{{ $k->nama }}</h3>
                                <p class="truncate text-sm text-[var(--text-muted)]">{{ $k->spesialisasi }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- ------------------------------------------------------- ulasan --}}
        @if ($ulasan->isNotEmpty())
            <section aria-labelledby="judul-ulasan">
                <h2 id="judul-ulasan" class="font-display text-xl font-bold text-[var(--text-strong)]">
                    Ulasan terbaru
                </h2>

                <ul class="mt-4 space-y-4">
                    @foreach ($ulasan as $u)
                        <li class="rounded-2xl border border-[var(--border)] bg-[var(--paper)] p-5">
                            <div class="flex items-center gap-3">
                                <x-avatar :foto="$u->user->avatar" :nama="$u->user->name" class="size-10 rounded-full" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-[var(--text-strong)]">{{ $u->user->name }}</p>
                                    <p class="text-sm text-[var(--text-muted)]">{{ tanggal_id($u->tanggal, 'j F Y') }}</p>
                                </div>
                                <p class="flex shrink-0 items-center gap-1" aria-label="Rating {{ $u->rating }} dari 5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="size-4 {{ $i <= $u->rating ? 'text-gold-600' : 'text-[var(--border)]' }}"
                                             viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path d="M10 1.8l2.5 5.1 5.6.8-4 3.9 1 5.6-5.1-2.7-5 2.7 1-5.6-4-3.9 5.5-.8z"/>
                                        </svg>
                                    @endfor
                                </p>
                            </div>
                            @if ($u->komentar)
                                <p class="mt-3 leading-relaxed text-[var(--text)]">{{ $u->komentar }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    {{-- ------------------------------------------------- jam operasional --}}
    <aside class="lg:sticky lg:top-24">
        <x-card title="Jam operasional">
            <dl class="space-y-2.5 text-sm">
                @foreach ($jamBuka as $j)
                    @php $iniHari = now()->translatedFormat('l') === $j->hari; @endphp
                    <div class="flex items-center justify-between gap-4
                                {{ $iniHari ? 'font-semibold text-[var(--text-strong)]' : '' }}">
                        <dt class="{{ $iniHari ? '' : 'text-[var(--text-muted)]' }}">
                            {{ $j->hari }}@if ($iniHari) <span class="text-gold-600">· hari ini</span>@endif
                        </dt>
                        <dd class="{{ $iniHari ? '' : 'text-[var(--text)]' }}">
                            @if ($j->tutup)
                                <span class="text-[var(--text-muted)]">Tutup</span>
                            @else
                                {{ jam_format($j->jam_buka) }}–{{ jam_format($j->jam_tutup) }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </x-card>

        <x-card title="Lokasi" class="mt-5">
            <p class="text-sm leading-relaxed text-[var(--text-muted)]">{{ $gerai->alamat }}</p>
            <p class="mt-2 font-mono text-xs text-[var(--text-muted)]">
                {{ number_format($gerai->lat, 6, '.', '') }}, {{ number_format($gerai->lng, 6, '.', '') }}
            </p>
            <x-button href="https://www.openstreetmap.org/?mlat={{ $gerai->lat }}&mlon={{ $gerai->lng }}#map=17/{{ $gerai->lat }}/{{ $gerai->lng }}"
                      variant="secondary" size="sm" class="mt-4 w-full"
                      target="_blank" rel="noopener noreferrer">
                Buka di peta
            </x-button>
        </x-card>
    </aside>
</div>
@endsection
