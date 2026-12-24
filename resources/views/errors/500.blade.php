{{--
    Halaman 500 sengaja berdiri sendiri: tanpa layout, tanpa Vite, tanpa satu pun
    query. SESSION_DRIVER dan CACHE_STORE keduanya `database`, jadi kalau penyebab
    galatnya memang database, layout biasa (yang memanggil auth()->check()) akan
    ikut gagal dan pengguna cuma melihat halaman putih. Warnanya disalin dari
    tokens.css — kalau palet berubah, perbarui juga di sini dan di 503.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ada yang bermasalah di sisi kami — {{ config('app.name') }}</title>
    <style>
        :root {
            --cream: #F6F1E8; --paper: #FFFFFF; --border: #E4DDD0;
            --strong: #0F1419; --text: #2E3B4A; --muted: #6B7A8B;
            --gold: #A87A14; --ink: #0B0F14;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --cream: #1B232E; --paper: #151C25; --border: #27323F;
                --strong: #F6F1E8; --text: #D5DCE4; --muted: #94A3B4;
                --gold: #DCBC78; --ink: #F6F1E8;
            }
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100dvh; display: grid; place-items: center;
            padding: 2rem 1.25rem; background: var(--cream); color: var(--text);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.6; -webkit-font-smoothing: antialiased;
        }
        .kotak {
            width: 100%; max-width: 32rem; text-align: center;
            background: var(--paper); border: 1px solid var(--border);
            border-radius: 1rem; padding: 2.5rem 1.75rem;
        }
        .kode { margin: 0; font-size: 3.5rem; font-weight: 700; letter-spacing: -.02em; color: var(--gold); }
        h1 { margin: .5rem 0 0; font-size: 1.5rem; font-weight: 600; color: var(--strong); text-wrap: balance; }
        p { margin: .75rem 0 0; color: var(--muted); text-wrap: pretty; }
        .tombol {
            display: inline-block; margin-top: 1.75rem; padding: .7rem 1.5rem;
            border-radius: .75rem; background: var(--gold); color: var(--paper);
            font-weight: 600; text-decoration: none;
        }
        .tombol:focus-visible { outline: 2px solid var(--strong); outline-offset: 3px; }
        .kode-galat { margin-top: 1.5rem; font-size: .8rem; color: var(--muted); }
        code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    </style>
</head>
<body>
    <main class="kotak">
        <p class="kode">500</p>
        <h1>Ada yang bermasalah di sisi kami</h1>
        <p>
            Ini bukan karena yang kamu lakukan. Sistemnya gagal memproses permintaan
            tadi. Coba muat ulang sebentar lagi — kalau masih sama, hubungi pengelola.
        </p>

        <a class="tombol" href="{{ url('/') }}">Kembali ke beranda</a>

        @if (! empty($exception) && method_exists($exception, 'getMessage') && app()->hasDebugModeEnabled())
            <p class="kode-galat"><code>{{ $exception->getMessage() }}</code></p>
        @endif
    </main>
</body>
</html>
