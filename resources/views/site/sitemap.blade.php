{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as [$path, $updated])
    <url><loc>{{ url($path) }}</loc>@if ($updated)<lastmod>{{ $updated->toAtomString() }}</lastmod>@endif</url>
@endforeach
</urlset>
