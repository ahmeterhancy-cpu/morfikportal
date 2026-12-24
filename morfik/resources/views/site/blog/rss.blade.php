{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>{{ setting('site.name', config('app.name')) }} · {{ __('Blog') }}</title>
    <link>{{ url('/blog') }}</link>
    <atom:link href="{{ url('/blog/rss.xml') }}" rel="self" type="application/rss+xml" />
    <description>{{ setting('site.tagline', '') }}</description>
    <language>tr</language>
@foreach ($posts as $post)
    <item>
        <title>{{ $post->title }}</title>
        <link>{{ $post->url() }}</link>
        <guid isPermaLink="true">{{ $post->url() }}</guid>
        <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
        @if ($post->category)<category>{{ $post->category->name }}</category>@endif
        <description>{{ $post->summary(300) }}</description>
    </item>
@endforeach
</channel>
</rss>
