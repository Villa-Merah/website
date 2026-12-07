{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($halaman as $routeName)
    <url>
        <loc>{{ route($routeName) }}</loc>
    </url>
@endforeach
@foreach ($halamanBebas as $item)
    <url>
        <loc>{{ route('halaman.show', $item) }}</loc>
        <lastmod>{{ $item->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
@foreach ($program as $item)
    <url>
        <loc>{{ route('program.detail', $item) }}</loc>
        <lastmod>{{ $item->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
@foreach ($artikel as $item)
    <url>
        <loc>{{ route('artikel.show', $item) }}</loc>
        <lastmod>{{ $item->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
