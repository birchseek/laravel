<?php

use App\Models\BlogPost;
use Illuminate\Support\Facades\Route;

Route::get('/blog/{slug}', fn (string $slug) => view('blog.show', [
    'post' => BlogPost::published()->where('slug', $slug)->firstOrFail(),
]));
