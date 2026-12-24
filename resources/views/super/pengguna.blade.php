@extends('layouts.super')

@section('judul', 'Pengguna — '.config('app.name'))
@section('judul-halaman', 'Pengguna')
@section('subjudul', number_format($semua, 0, ',', '.').' akun terdaftar')

@section('konten')

<form method="GET" class="flex flex-wrap items-end gap-3 rounded-2xl border border-[var(--border)]
                          bg-[var(--paper)] p-4">
    <div class="min-w-50 flex-1">
        <label for="cari" class="mb-1.5 block text-sm font-medium text-[var(--text-strong)]">Cari pengguna</label>
        <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="Nama atau email"
               class="h-11 w-full rounded-xl border border-[var(--border)] bg-[var(--paper)] px-4
                      text-[var(--text-strong)] transition-colors duration-200 hover:border-gold-400">
    </div>

    <fieldset class="flex flex-wrap items-center gap-1 rounded-xl border border-[var(--border)] p-1">
        <legend class="sr-only">Peran pengguna</legend>
        @foreach ([
            null         => 'Semua ('.number_format($semua, 0, ',', '.').')',
            'customer'   => 'Pelanggan ('.number_format($jumlah['customer'] ?? 0, 0, ',', '.').')',
            'owner'      => 'Pemilik ('.($jumlah['owner'] ?? 0).')',
            'superadmin' => 'Super admin ('.($jumlah['superadmin'] ?? 0).')',
            'developer'  => 'Developer ('.($jumlah['developer'] ?? 0).')',
        ] as $nilai => $teks)
            <label class="cursor-pointer">
                <input type="radio" name="peran" value="{{ $nilai }}" class="peer sr-only"
                       @checked($peran === $nilai) x-on:change="$el.form.requestSubmit()">
                <span class="block rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors duration-200
                             peer-focus-visible:ring-2 peer-focus-visible:ring-gold-500
                             {{ $peran === $nilai ? 'bg-gold-500 text-ink-900' : 'text-[var(--text-muted)] hover:text-[var(--text-strong)]' }}">
                    {{ $teks }}
                </span>
            </label>
        @endforeach
    </fieldset>

    <x-button type="submit" variant="secondary" class="h-11">Terapkan</x-button>
</form>

<section class="mt-4 min-w-0 rounded-2xl border border-[var(--border)] bg-[var(--paper)]">
    @if ($pengguna->isEmpty())
        <div class="px-6 py-16 text-center">
            <p class="text-[var(--text-strong)]">Tidak ada pengguna yang cocok.</p>
            <p class="mt-1 text-sm text-[var(--text-muted)]">Coba ubah kata kunci atau pilih "Semua".</p>
        </div>
    @else
        {{-- di layar ponsel tabel lima kolom ini memaksa nama dan email patah
             tiga baris; daftar kartu membacanya jauh lebih enak --}}
        <ul class="divide-y divide-[var(--border)] sm:hidden">
            @foreach ($pengguna as $u)
                <li class="flex items-start gap-3 px-4 py-3">
                    <x-avatar :foto="$u->avatar" :nama="$u->name" class="size-9 rounded-lg" />

                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-balance text-[var(--text-strong)]">{{ $u->name }}</p>
                        <p class="text-xs break-all text-[var(--text-muted)]">{{ $u->email }}</p>

                        <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[var(--text-muted)]">
                            <x-badge :variant="\App\Models\User::ROLE_META[$u->role]['variant']">
                                {{ \App\Models\User::ROLE_META[$u->role]['label'] }}
                            </x-badge>

                            @if ($u->barbershop)
                                <a href="{{ route('super.mitra.show', $u->barbershop) }}"
                                   class="-my-1 inline-block py-1 text-[var(--text-strong)] underline-offset-4 hover:underline">
                                    {{ $u->barbershop->nama }}
                                </a>
                            @elseif ($u->role === 'customer')
                                {{-- hanya pelanggan yang memesan, jadi "0 booking"
                                     di baris super admin cuma jadi angka kosong --}}
                                <span>{{ number_format($u->bookings_count, 0, ',', '.') }} booking</span>
                            @endif

                            <span>{{ tanggal_id($u->created_at, 'j M Y') }}</span>
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="relative hidden overflow-x-auto sm:block">
            <table class="w-full min-w-[40rem] text-sm">
                <caption class="sr-only">Daftar pengguna platform</caption>
                <thead class="border-b border-[var(--border)] text-left text-xs tracking-wide text-[var(--text-muted)] uppercase">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Nama</th>
                        <th scope="col" class="px-5 py-3 font-medium">Peran</th>
                        <th scope="col" class="px-5 py-3 font-medium">Gerai</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Booking</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Bergabung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border)]">
                    @foreach ($pengguna as $u)
                        <tr class="transition-colors duration-200 hover:bg-[var(--cream-50)]">
                            <th scope="row" class="px-5 py-3 text-left font-normal">
                                <span class="flex items-center gap-3">
                                    <x-avatar :foto="$u->avatar" :nama="$u->name" class="size-9 rounded-lg" />
                                    <span class="min-w-0">
                                        <span class="block font-medium text-[var(--text-strong)]">{{ $u->name }}</span>
                                        <span class="block text-xs break-all text-[var(--text-muted)]">{{ $u->email }}</span>
                                    </span>
                                </span>
                            </th>

                            <td class="px-5 py-3 whitespace-nowrap">
                                <x-badge :variant="\App\Models\User::ROLE_META[$u->role]['variant']">
                                    {{ \App\Models\User::ROLE_META[$u->role]['label'] }}
                                </x-badge>
                            </td>

                            <td class="px-5 py-3">
                                @if ($u->barbershop)
                                    <a href="{{ route('super.mitra.show', $u->barbershop) }}"
                                       class="-my-1 inline-block py-1 text-[var(--text-strong)] underline-offset-4 hover:underline">
                                        {{ $u->barbershop->nama }}
                                    </a>
                                    <span class="block text-xs text-[var(--text-muted)]">
                                        {{ \App\Models\Barbershop::STATUS_META[$u->barbershop->status]['label'] }}
                                    </span>
                                @else
                                    <span class="text-[var(--text-muted)]">—</span>
                                @endif
                            </td>

                            <td class="px-5 py-3 text-right tabular-nums text-[var(--text-strong)]">
                                {{ number_format($u->bookings_count, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-3 text-right whitespace-nowrap text-[var(--text-muted)]">
                                {{ tanggal_id($u->created_at, 'j M Y') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($pengguna->hasPages())
            <div class="border-t border-[var(--border)] px-5 py-4">{{ $pengguna->links() }}</div>
        @endif
    @endif
</section>

@endsection
