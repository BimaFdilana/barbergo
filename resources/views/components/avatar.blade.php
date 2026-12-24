@props(['foto' => null, 'nama' => null])

{{-- Foto profil orang; tanpa foto, inisialnya digambar oleh UI Avatars.
     Kalau layanan itu tidak terjangkau (demo tanpa internet), gambarnya
     diganti siluet lokal supaya tidak muncul ikon gambar rusak. --}}
<img src="{{ avatar_url($foto, $nama) }}" alt="" loading="lazy" referrerpolicy="no-referrer"
     onerror="this.onerror=null;this.src='{{ asset('assets/brand/avatar-kosong.svg') }}'"
     {{ $attributes->merge(['class' => 'shrink-0 bg-gold-300 object-cover']) }}>
