<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="@yield('deskripsi', 'Cari barbershop terdekat di Bengkalis, lihat tarifnya, dan booking jadwal tanpa antre.')">

<title>@yield('judul', config('app.name'))</title>

<link rel="icon" href="{{ asset('assets/logo/favicon.svg') }}" type="image/svg+xml">

{{-- tema dipasang sebelum render supaya tidak ada kedip putih saat mode gelap --}}
<script>
    (function () {
        var t = localStorage.getItem('theme');
        document.documentElement.dataset.theme =
            t || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
