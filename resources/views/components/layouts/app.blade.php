@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'keywords' => null,
    'jsonLd' => [],
])

@php
    $seo = \App\Models\Pengaturan::ambil('seo', []);
    $description = $description ?: ($seo['deskripsi'] ?? 'Bimbel gambar persiapan masuk PTN jurusan Seni Rupa, Desain (FSRD, DKV, Interior, Produk, Kriya) dan Arsitektur.');
    $keywords = $keywords ?: ($seo['kata_kunci'] ?? null);
    $gambarOg = $image ?: (filled($seo['gambar_og'] ?? null) ? asset($seo['gambar_og']) : asset('images/og-image.jpg'));
    $judulHalaman = $title ? $title.' | Bimbel Gambar Villa Merah' : ($seo['judul'] ?? 'Bimbel Gambar Villa Merah | Persiapan Masuk Seni Rupa, Desain & Arsitektur');

    $menu = [
        'beranda' => 'Beranda',
        'program' => 'Program',
        'galeri' => 'Galeri',
        'testimoni' => 'Testimoni',
        'artikel.index' => 'Artikel',
        'faq' => 'FAQ',
        'kontak' => 'Kontak',
    ];
    $urlLms = config('services.lms.url');
    $ikonLuar = '<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';

    $cabang = $cabangSitus;

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'EducationalOrganization',
        'name' => 'Bimbel Gambar Villa Merah',
        'url' => url('/'),
        'logo' => asset('images/logo-villa-merah-512.png'),
        'description' => $description,
        'sameAs' => $sosialSitus->pluck('url')->all(),
        'location' => collect($cabang)->map(fn ($item) => [
            '@type' => 'Place',
            'name' => 'Villa Merah '.$item['nama'],
            'telephone' => $item['telepon'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $item['alamat'], 'addressCountry' => 'ID'],
        ])->values()->all(),
    ];
@endphp

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0A1A4B">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="url-klik-wa" content="{{ route('whatsapp.klik') }}">

        <title>{{ $judulHalaman }}</title>
        <meta name="description" content="{{ $description }}">
        @if ($keywords)
            <meta name="keywords" content="{{ $keywords }}">
        @endif
        <meta name="robots" content="{{ $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large' }}">
        <link rel="canonical" href="{{ url()->current() }}">
        <link rel="alternate" type="text/plain" title="Ringkasan untuk AI" href="{{ route('llms') }}">

        <meta property="og:type" content="{{ $type }}">
        <meta property="og:locale" content="id_ID">
        <meta property="og:site_name" content="Bimbel Gambar Villa Merah">
        <meta property="og:title" content="{{ $judulHalaman }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ $gambarOg }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $judulHalaman }}">
        <meta name="twitter:description" content="{{ $description }}">
        <meta name="twitter:image" content="{{ $gambarOg }}">
        {{ $meta ?? '' }}

        @include('partials.verifikasi')

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
        <link rel="icon" type="image/png" href="{{ asset('icon-192.png') }}" sizes="192x192">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @foreach ($jsonLd as $data)
            <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach

        @include('partials.tracking-head')
    </head>
    <body class="min-h-screen">
        @include('partials.tracking-body')
        <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-kuning focus:px-4 focus:py-2 focus:font-bold focus:text-navy-gelap">Lewati ke konten</a>

        <header @class(["sticky top-0 z-40 border-b border-garis/70 bg-navy-gelap/85 backdrop-blur transition-colors duration-300", "header-transparan" => request()->routeIs("beranda")]) data-header>
            <nav class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3" aria-label="Navigasi utama">
                <a href="{{ route('beranda') }}" class="flex items-center gap-3" aria-label="Bimbel Gambar Villa Merah, ke beranda">
                    <img src="{{ asset('images/logo-villa-merah-96.webp') }}" srcset="{{ asset('images/logo-villa-merah-96.webp') }} 1x, {{ asset('images/logo-villa-merah-192.webp') }} 2x" alt="" width="44" height="44" class="size-11 shrink-0">
                    <span class="leading-tight">
                        <span class="block text-[0.7rem] font-semibold tracking-[0.2em] text-abu">BIMBEL GAMBAR</span>
                        <span class="block text-lg font-extrabold tracking-wide text-putih">VILLA <span class="text-kuning">MERAH</span></span>
                    </span>
                </a>

                <ul class="hidden items-center gap-1 lg:flex">
                    @foreach ($menu as $routeName => $label)
                        <li>
                            <a href="{{ route($routeName) }}"
                               @class([
                                   'rounded-lg px-3 py-2 text-sm font-semibold transition hover:text-kuning',
                                   'text-kuning' => request()->routeIs($routeName, str($routeName)->before('.index').'.*'),
                                   'text-putih' => ! request()->routeIs($routeName, str($routeName)->before('.index').'.*'),
                               ])
                               @if (request()->routeIs($routeName, str($routeName)->before('.index').'.*')) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                    @foreach ($halamanSitus->where('tampil_menu', true) as $item)
                        <li>
                            <a href="{{ route('halaman.show', $item) }}"
                               @class(['rounded-lg px-3 py-2 text-sm font-semibold transition hover:text-kuning', 'text-kuning' => request()->is($item->slug), 'text-putih' => ! request()->is($item->slug)])
                               @if (request()->is($item->slug)) aria-current="page" @endif>{{ $item->judul }}</a>
                        </li>
                    @endforeach
                    @if ($urlLms)
                        <li>
                            <a href="{{ $urlLms }}" class="inline-flex items-center gap-1.5 rounded-lg border border-garis px-3 py-2 text-sm font-semibold text-putih transition hover:border-kuning hover:text-kuning" target="_blank" rel="noopener" title="Khusus siswa terdaftar">Akses LMS {!! $ikonLuar !!}</a>
                        </li>
                    @endif
                </ul>

                <div class="flex items-center gap-2">
                    <a href="{{ route('kontak') }}#daftar" class="btn-cta hidden min-h-11 px-4 py-2 text-sm sm:inline-flex">Daftar Trial Class</a>
                    {{-- Tombol menu berkedip sampai pengunjung pernah membukanya (diingat di browser). --}}
                    <button type="button" class="menu-kedip relative grid size-11 place-items-center rounded-xl border border-garis text-putih lg:hidden" data-menu-button aria-expanded="false" aria-controls="menu-mobile">
                        <span class="sr-only">Buka menu</span>
                        <span class="absolute -top-1 -right-1 flex size-3" aria-hidden="true" data-menu-penanda>
                            <span class="absolute inline-flex size-full rounded-full bg-kuning opacity-75 motion-safe:animate-ping"></span>
                            <span class="relative inline-flex size-3 rounded-full bg-kuning"></span>
                        </span>
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    </button>
                </div>
            </nav>

            <div id="menu-mobile" class="hidden border-t border-garis lg:hidden" data-menu>
                <ul class="mx-auto flex max-w-6xl flex-col px-4 py-3">
                    @foreach ($menu as $routeName => $label)
                        <li>
                            <a href="{{ route($routeName) }}"
                               @class(['block rounded-lg px-3 py-3 font-semibold', 'text-kuning' => request()->routeIs($routeName, str($routeName)->before('.index').'.*'), 'text-putih' => ! request()->routeIs($routeName, str($routeName)->before('.index').'.*')])>{{ $label }}</a>
                        </li>
                    @endforeach
                    @foreach ($halamanSitus->where('tampil_menu', true) as $item)
                        <li>
                            <a href="{{ route('halaman.show', $item) }}" @class(['block rounded-lg px-3 py-3 font-semibold', 'text-kuning' => request()->is($item->slug), 'text-putih' => ! request()->is($item->slug)])>{{ $item->judul }}</a>
                        </li>
                    @endforeach
                    @if ($urlLms)
                        <li><a href="{{ $urlLms }}" class="flex items-center gap-2 rounded-lg px-3 py-3 font-semibold text-putih" target="_blank" rel="noopener">Akses LMS {!! $ikonLuar !!} <span class="text-xs font-normal text-abu">khusus siswa terdaftar</span></a></li>
                    @endif
                    <li class="pt-2"><a href="{{ route('kontak') }}#daftar" class="btn-cta w-full">Daftar Trial Class</a></li>
                </ul>
            </div>
        </header>

        <main id="konten">
            {{ $slot }}
        </main>

        <footer class="mt-24 border-t border-garis bg-navy-gelap [main:has(>.cta-penutup:last-child)+&]:mt-0 [main:has(>.cta-penutup:last-child)+&]:border-t-0">
            <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 md:grid-cols-4">
                <div>
                    <p class="flex items-center gap-3 text-lg font-extrabold text-putih">
                        <img src="{{ asset('images/logo-villa-merah-96.webp') }}" alt="" width="40" height="40" loading="lazy" class="size-10 shrink-0">
                        <span>Bimbel Gambar <span class="sorot">Villa Merah</span></span>
                    </p>
                    <p class="mt-3 text-sm">Persiapan masuk PTN jurusan Seni Rupa, Desain, dan Arsitektur.</p>
                    <p class="mt-3 text-sm">Layanan: {{ $jamLayanan }}</p>
                    <ul class="mt-4 flex flex-wrap gap-3 text-sm">
                        @foreach ($sosialSitus as $sosial)
                            <li><a href="{{ $sosial['url'] }}" class="font-semibold text-putih underline decoration-garis underline-offset-4 hover:text-kuning" target="_blank" rel="noopener">{{ $sosial['nama'] }}</a></li>
                        @endforeach
                    </ul>
                </div>

                @foreach ($cabang as $item)
                    <div class="text-sm">
                        <p class="font-bold text-putih">{{ $item['nama'] }}</p>
                        <p class="mt-2">{{ $item['alamat'] }}</p>
                        <p class="mt-2">Telp. {{ $item['telepon'] }}</p>
                        <a href="https://wa.me/{{ $item['wa'] }}" class="mt-1 inline-block font-semibold text-kuning hover:underline" target="_blank" rel="noopener">WA {{ $item['wa_label'] }}</a>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-garis">
                <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs">
                    <p>&copy; {{ now()->year }} Bimbel Gambar Villa Merah</p>
                    <nav class="flex flex-wrap gap-4" aria-label="Tautan footer">
                        @foreach ($halamanSitus->where('tampil_footer', true) as $item)
                            <a href="{{ route('halaman.show', $item) }}" class="hover:text-kuning">{{ $item->judul }}</a>
                        @endforeach
                        <a href="{{ route('privasi') }}" class="hover:text-kuning">Kebijakan Privasi</a>
                        @if (\App\Support\Persetujuan::bannerAktif())
                            <a href="#" class="hover:text-kuning" data-buka-cookie>Pengaturan cookie</a>
                        @endif
                    </nav>
                </div>
            </div>
        </footer>

        @include('partials.popup-promo')
        @include('partials.banner-cookie')
    </body>
</html>
