<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"{!! $isMultisite ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '' !!}>
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
        <lastmod>{{ $url['lastmod'] }}</lastmod>
        <changefreq>{{ $url['changefreq'] }}</changefreq>
        <priority>{{ $url['priority'] }}</priority>
@foreach ($url['alternates'] as $alternate)
        <xhtml:link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}"/>
@endforeach
    </url>
@endforeach
</urlset>
