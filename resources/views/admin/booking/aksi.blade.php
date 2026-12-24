{{-- Pilihan yang muncul mengikuti jadwalnya: "Selesai" baru ada di hari-H,
     dan setelah jamnya lewat "Batalkan" berganti "Tidak datang". --}}
@if ($b->status === 'menunggu')
    @php
        $pilihan = array_filter([
            $b->tanggal->isAfter(today()) ? null
                : ['selesai', 'Selesai', 'primary', "Tandai {$b->kode_tiket} selesai dan catat ".rupiah($b->harga).' sebagai pemasukan?'],
            $b->jadwalLewat()
                ? ['hangus', 'Tidak datang', 'secondary', "Tandai pelanggan {$b->kode_tiket} tidak datang?"]
                : ['batal', 'Batalkan', 'secondary', "Batalkan pesanan {$b->kode_tiket}? Slotnya akan dibuka lagi."],
        ]);
    @endphp
    @foreach ($pilihan as [$status, $teks, $varian, $tanya])
        <form method="POST" action="{{ route('admin.booking.status', $b) }}"
              x-data x-on:submit="if (! confirm(@js($tanya))) $event.preventDefault()">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="{{ $status }}">
            <x-button type="submit" size="sm" :variant="$varian" aria-label="{{ $teks }}: {{ $b->kode_tiket }}">{{ $teks }}</x-button>
        </form>
    @endforeach
@endif
<x-button href="{{ route('tiket', $b->kode_tiket) }}" size="sm" variant="secondary"
          aria-label="Lihat tiket {{ $b->kode_tiket }}">Tiket</x-button>
