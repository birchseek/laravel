<?php

namespace App\BirchSeek;

use App\Models\BlogPost;
use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\ArticleHandler;
use BirchSeek\Laravel\Stored;

class SaveBlogPost implements ArticleHandler
{
    public function handle(Article $article): Stored
    {
        $post = BlogPost::firstOrNew(['birchseek_id' => $article->id]);

        // Each delivery replaces the content.
        $post->fill([
            'title' => $article->title,
            'markdown' => $article->markdown,
            'excerpt' => $article->excerpt,
            'image_url' => $article->featuredImage?->url,
            'image_alt' => $article->featuredImage?->alt,
            'seo_title' => $article->seoTitle,
            'seo_description' => $article->seoDescription,
            'schema' => $article->schema,
        ]);

        // An update keeps what a person set on the site.
        if (! $post->exists) {
            $post->fill([
                'slug' => $this->freeSlug($article->slug),
                'author' => $article->author,
                'tags' => $article->tags,
                'published_at' => config('birchseek.publish') ? $article->publishedAt : null,
            ]);
        }

        $post->save();

        return $post->isPublished()
            ? Stored::published($post->id, $post->url())
            : Stored::draft($post->id, $post->url());
    }

    private function freeSlug(string $slug): string
    {
        $free = $slug;

        for ($number = 2; BlogPost::where('slug', $free)->exists(); $number++) {
            $free = "$slug-$number";
        }

        return $free;
    }
}
