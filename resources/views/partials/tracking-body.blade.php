@use('App\Support\Integrasi')
@if ($gtm = Integrasi::get('gtm_id'))
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ urlencode($gtm) }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
@endif
@if ($metaPixel = Integrasi::get('meta_pixel_id'))
    <noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ urlencode($metaPixel) }}&ev=PageView&noscript=1"></noscript>
@endif
