<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $post->seo_title ?: $post->title }}</title>
    <x-birchseek::head
        :title="$post->seo_title ?: $post->title"
        :description="$post->seo_description"
        :url="$post->url()"
        :image="$post->image_url"
        :image-alt="$post->image_alt"
        :schema="$post->schema"
    />
    <style>
        body { max-width: 70ch; margin: 2rem auto; padding: 0 1rem; font: 1rem/1.6 system-ui; }
        img, iframe { max-width: 100%; height: auto; }
    </style>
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
