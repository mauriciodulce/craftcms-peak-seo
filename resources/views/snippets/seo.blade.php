{{--
    @name SEO
    @desc The SEO partial rendered in the <head> of your page.
    @param entry The current entry, if there is one.
    @param title The title of a page without an entry.
--}}
@use('MauricioDulce\PeakSeo\Support\Environment')
@use('MauricioDulce\PeakSeo\Support\Seo')
@use('MauricioDulce\PeakSeo\Support\Trackers')
@php
    $seo = new Seo($entry ?? null, $title ?? null);
    $globals = $seo->globals;
    $description = $seo->description();
    $canonical = $seo->canonical();
    $knowledgeGraph = $seo->knowledgeGraph($configuration ?? null, $socialMedia ?? []);
    $schema = $seo->schema();
    $breadcrumbs = $seo->breadcrumbs();
    $trackerType = $globals->string('trackerType');
@endphp

<!-- craftcms-peak-seo::snippets/seo.blade.php -->
{{-- Page title --}}
<title>{{ $seo->title() }}</title>

{{-- Page description --}}
@if ($description)
    <meta name="description" content="{{ $description }}">
@endif

{{-- No index, no follow and hreflang tags. --}}
<meta name="robots" content="{{ $seo->robots() }}">
@foreach ($seo->hreflang() as $alternate)
    <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}">
@endforeach

{{-- Canonical URL --}}
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
@endif

{{-- Push the pagination links (rel prev and next) of a listing to this stack. --}}
@stack('pagination')

{{-- Knowledge graph JSON-ld --}}
@if ($knowledgeGraph)
    <script type="application/ld+json" id="schema">{!! $knowledgeGraph !!}</script>
@endif

@if ($schema)
    <script type="application/ld+json">{!! $schema !!}</script>
@endif

{{-- Breadcrumbs JSON-ld --}}
@if ($breadcrumbs)
    <script type="application/ld+json">{!! $breadcrumbs !!}</script>
@endif

{{-- Open Graph --}}
@foreach ($seo->openGraph() as $property => $content)
    <meta property="{{ $property }}" content="{{ $content }}">
@endforeach

{{-- Trackers --}}
@if (Environment::hasTrackers())
    @if (Trackers::usesGoogle())
        <script>
            window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);}
        </script>
        @if ($globals->bool('useConsentBanner'))
            <script>
                gtag('consent', 'default', {
                    'analytics_storage': 'denied',
                    'ad_storage': 'denied',
                    'ad_user_data': 'denied',
                    'ad_personalization': 'denied',
                    'wait_for_update': 1500
                });
            </script>
        @endif
    @endif

    @if ($trackerType === 'gtm')
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start': new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@js($globals->string('googleTagManager')))</script>
    @elseif ($trackerType === 'gtag')
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $globals->string('googleAnalytics') }}"></script>
        <script>gtag('js', new Date());gtag('set', new Date());gtag('config', @js($globals->string('googleAnalytics')){!! $globals->bool('anonymizeIp') ? ", {'anonymize_ip': true}" : '' !!});</script>
    @elseif ($trackerType === 'sgtm')
        <script>{!! $globals->string('sgtmScript') !!}</script>
    @elseif ($trackerType === 'scripts' && ! $globals->bool('useConsentBanner'))
        {!! Trackers::scriptTags($seo->entry) !!}
    @endif

    {{-- Render this stack in all your layouts after opening the <body>. --}}
    @if ($globals->bool('useConsentBanner'))
        @push('seo_body')
            @include('craftcms-peak-seo::components.consent-banner', ['entry' => $seo->entry])
        @endpush
    @endif

    @if ($globals->bool('useGoogleSiteVerification'))
        <meta name="google-site-verification" content="{{ $globals->string('googleSiteVerification') }}">
    @endif

    @if ($globals->bool('useFathom'))
        <script src="https://cdn.usefathom.com/script.js" site="{{ $globals->string('fathom') }}" defer></script>
    @endif

    @if ($globals->bool('useMatomo'))
        <script type="text/javascript">var _mtm = _mtm || []; _mtm.push({'mtm.startTime': (new Date().getTime()), 'event': 'mtm.Start'}); var d=document, g=d.createElement('script'), s=d.getElementsByTagName('script')[0]; g.type='text/javascript'; g.async=true; g.defer=true; g.src=@js($globals->string('matomoScriptUrl')); s.parentNode.insertBefore(g,s);</script>
    @endif

    @if ($globals->bool('usePlausible') && $globals->string('plausible'))
        <script async src="https://plausible.io/js/{{ $globals->string('plausible') }}.js"></script>
        <script>
        window.plausible=window.plausible||function(){(plausible.q=plausible.q||[]).push(arguments)},plausible.init=plausible.init||function(i){plausible.o=i||{}};
        plausible.init()
        </script>
    @endif

    @if ($globals->bool('useUmami') && $globals->string('umamiWebsiteId') && $globals->string('umamiScriptUrl'))
        <script defer src="{{ $globals->string('umamiScriptUrl') }}" data-website-id="{{ $globals->string('umamiWebsiteId') }}"></script>
    @endif

    @if ($globals->bool('useCloudflareWebAnalytics'))
        <script defer src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon="{{ json_encode(['token' => $globals->string('cloudflareWebAnalytics')]) }}"></script>
    @endif
@endif
<!-- End: craftcms-peak-seo::snippets/seo.blade.php -->
