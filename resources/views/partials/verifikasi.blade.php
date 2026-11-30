@use('App\Support\Integrasi')
{{-- Kode verifikasi kepemilikan situs (diisi di Admin → Integrasi & SEO) --}}
@if ($kode = Integrasi::get('google_verifikasi'))
    <meta name="google-site-verification" content="{{ $kode }}">
@endif
@if ($kode = Integrasi::get('bing_verifikasi'))
    <meta name="msvalidate.01" content="{{ $kode }}">
@endif
@if ($kode = Integrasi::get('meta_verifikasi'))
    <meta name="facebook-domain-verification" content="{{ $kode }}">
@endif
