<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $post->seo_title ?: $post->title }}</title>
    <x-birchseek::head
        :title="$post->seo_title ?: $post->title"
        :description="$post->seo_description"
        :url="$post->url()"
        :image="$post->image_url"
        :image-alt="$post->image_alt"
        :schema="$post->schema"
    />
</head>
<body>
    <article>
        <h1>{{ $post->title }}</h1>
        @if ($post->image_url)
            <img src="{{ $post->image_url }}" alt="{{ $post->image_alt }}">
        @endif
        {!! $post->html() !!}
    </article>
</body>
</html>
