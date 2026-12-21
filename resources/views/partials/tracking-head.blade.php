@use('App\Support\Integrasi')
@use('App\Support\Persetujuan')
@use('Illuminate\Support\Facades\Vite')
@php
    $izin = Persetujuan::dari();
    $gtm = Integrasi::get('gtm_id');
    $ga4 = Integrasi::get('ga4_id');
    $metaPixel = Integrasi::get('meta_pixel_id');
    $tiktok = Integrasi::get('tiktok_pixel_id');
    $lead = session('pendaftaran_event_id') ? ['id' => session('pendaftaran_event_id'), 'minat' => session('pendaftaran_minat')] : null;
    // Data pendaftar sendiri, hanya di halaman setelah form terkirim: Pixel meng-hash lalu melampirkannya ke Lead.
    $pencocokan = $izin['pemasaran'] ? session('pendaftaran_pencocokan', []) : [];
@endphp
{{-- ID tracking divalidasi formatnya di admin (Integrasi & SEO) dan dicetak via @js, jadi aman disisipkan. --}}

{{-- Google Consent Mode v2: semua "denied" sampai pengunjung memilih di banner cookie. --}}
<script nonce="{{ Vite::cspNonce() }}">
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { dataLayer.push(arguments); };
    gtag('consent', 'default', {
        analytics_storage: @js($izin['analitik'] ? 'granted' : 'denied'),
        ad_storage: @js($izin['pemasaran'] ? 'granted' : 'denied'),
        ad_user_data: @js($izin['pemasaran'] ? 'granted' : 'denied'),
        ad_personalization: @js($izin['pemasaran'] ? 'granted' : 'denied'),
        functionality_storage: 'granted',
        security_storage: 'granted',
        wait_for_update: 500,
    });
    gtag('set', 'ads_data_redaction', @js(! $izin['pemasaran']));
</script>

@if ($gtm)
    <!-- Google Tag Manager -->
    <script nonce="{{ Vite::cspNonce() }}">(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($gtm));</script>
@endif

@if ($ga4)
    <!-- Google Analytics 4 -->
    <script nonce="{{ Vite::cspNonce() }}" async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($ga4) }}"></script>
    <script nonce="{{ Vite::cspNonce() }}">gtag('js', new Date());gtag('config', @js($ga4));</script>
@endif

@if ($metaPixel)
    <!-- Meta Pixel -->
    <script nonce="{{ Vite::cspNonce() }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('consent', @js($izin['pemasaran'] ? 'grant' : 'revoke'));fbq('init', @js($metaPixel)@if ($pencocokan), @js($pencocokan)@endif);fbq('track', 'PageView', {}, { eventID: @js(request()->attributes->get(\App\Http\Middleware\CatatKunjungan::ATRIBUT_EVENT_PAGEVIEW)) || 'pv-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10) });</script>
@endif

@if ($tiktok)
    <!-- TikTok Pixel -->
    <script nonce="{{ Vite::cspNonce() }}">!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie","holdConsent","revokeConsent","grantConsent"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var r="https://analytics.tiktok.com/i18n/pixel/events.js",o=n&&n.partner;ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=r,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};n=document.createElement("script");n.type="text/javascript",n.async=!0,n.src=r+"?sdkid="+e+"&lib="+t;e=document.getElementsByTagName("script")[0];e.parentNode.insertBefore(n,e)};ttq.holdConsent();ttq.load(@js($tiktok));@if ($izin['pemasaran']) ttq.grantConsent(); @endif ttq.page();}(window,document,'ttq');</script>
@endif

@if ($lead)
    {{-- Event konversi: form trial class terkirim. event_id sama dengan Meta CAPI (deduplikasi). --}}
    <script nonce="{{ Vite::cspNonce() }}">
        dataLayer.push({ event: 'generate_lead', event_id: @js($lead['id']), minat: @js($lead['minat']) });
        @if ($ga4) gtag('event', 'generate_lead', { minat: @js($lead['minat']) }); @endif
        @if ($metaPixel) fbq('track', 'Lead', { content_name: @js('Trial Class '.$lead['minat']) }, { eventID: @js($lead['id']) }); @endif
        @if ($tiktok) ttq.track('SubmitForm', { content_name: @js('Trial Class '.$lead['minat']) }, { event_id: @js($lead['id']) }); @endif
    </script>
@endif
