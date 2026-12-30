{{-- The head of an article page. A tag prints only when its value is given. --}}
@props(['title' => null, 'description' => null, 'url' => null, 'image' => null, 'imageAlt' => null, 'schema' => null])
@if ($description)
<meta name="description" content="{{ $description }}">
<meta property="og:description" content="{{ $description }}">
@endif
@if ($url)
<link rel="canonical" href="{{ $url }}">
<meta property="og:url" content="{{ $url }}">
@endif
@if ($title)
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $title }}">
@endif
@if ($image)
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $imageAlt }}">
<meta name="twitter:card" content="summary_large_image">
@endif
@if ($schema)
<script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
@endif
