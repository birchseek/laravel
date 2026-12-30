# BirchSeek for Laravel

Receives articles from [BirchSeek](https://birchseek.com) and gives them to your own model. BirchSeek writes SEO
articles and checks each claim against its source. Article delivery needs a paid BirchSeek plan.

Laravel 12 and 13, PHP 8.2 or later. Your site must use https.

## Install

```sh
composer require birchseek/laravel
php artisan vendor:publish --tag=birchseek-config
```

1. Write a [handler](#write-a-handler), or take the [starter](#start-with-a-blog). Set it in `config/birchseek.php`.
2. Run `php artisan birchseek:check` and copy the endpoint URL.
3. In BirchSeek, add a **Webhook** connector with that URL. BirchSeek shows a signing secret.
4. Save the secret in `.env` as `BIRCHSEEK_SECRET`. Run `php artisan birchseek:check` again.
5. In BirchSeek, click **Send a test**.

## Write a handler

```php
namespace App\BirchSeek;

use App\Models\Post;
use BirchSeek\Laravel\Article;
use BirchSeek\Laravel\ArticleHandler;
use BirchSeek\Laravel\Stored;

class SavePost implements ArticleHandler
{
    public function handle(Article $article): Stored
    {
        $post = Post::firstOrNew(['birchseek_id' => $article->id]);
        $post->fill(['title' => $article->title, 'body' => $article->html]);

        if (! $post->exists) {
            $post->fill(['slug' => $article->slug, 'status' => 'draft']);
        }

        $post->save();

        return Stored::draft($post->id);
    }
}
```

```php
// config/birchseek.php
'handler' => App\BirchSeek\SavePost::class,
```

BirchSeek sends an article again after a refresh, with the same `$article->id`. Replace the content then, and keep
what a person set on the site, such as the status and the slug.

Return `Stored::published($id, $url)` when the article is live. BirchSeek then starts its index checks for that
address. The container makes the handler, so its constructor can ask for services.

## The article

| Property | Type |
| --- | --- |
| `id`, `title`, `slug` | `string`. The ID is a UUID |
| `html`, `markdown` | `string`. The same text in two formats, with its sources and its video |
| `excerpt`, `seoTitle`, `seoDescription`, `keyword`, `locale`, `author` | `string` |
| `tags` | `string[]` |
| `publishedAt`, `refreshedOn` | `CarbonImmutable`, in the time zone of the app. `refreshedOn` is null before the first refresh |
| `featuredImage`, `images` | `Image` with `url`, `alt`, `width`, `height`, `sha256` and `path`. The featured image can be null. It is not in the text |
| `video` | `Video` with `id`, `title`, `url` and `embedUrl`, or null |
| `faq` | Rows with `question` and `answer` |
| `citations` | `Citation` with `claim`, `sourceUrl`, `sourceTitle`, `quote` and `status`. A `quote` is word for word on the source page |
| `schema` | The JSON-LD graph as an array, or null |
| `data` | The article as BirchSeek sent it |

The text from BirchSeek starts with the title as an h1. The package takes this heading out, because your page
prints the title. It keeps a different h1.

## Images

The package copies the images to the `public` disk, in the folder `birchseek`, and puts the new addresses in the
article. `path` is the file on the disk. When a copy fails, the image keeps its BirchSeek address and `path` is null.
Change `disk` and `folder` in the config, or set `disk` to `null` for no copies.

## The page head

```blade
<x-birchseek::head
    :title="$post->seo_title"
    :description="$post->seo_description"
    :url="route('posts.show', $post)"
    :image="$post->image_url"
    :image-alt="$post->image_alt"
    :schema="$post->schema"
/>
```

It prints the meta description, the canonical link, the Open Graph tags and the structured data. A tag prints only
when you give its value.

## Start with a blog

For an app with no blog, the starter has a `BlogPost` model with its migration, a handler and a page:

```sh
php artisan vendor:publish --tag=birchseek-starter
php artisan migrate
```

```php
// config/birchseek.php
'handler' => App\BirchSeek\SaveBlogPost::class,

// routes/web.php
Route::get('/blog/{slug}', fn (string $slug) => view('blog.show', [
    'post' => App\Models\BlogPost::published()->where('slug', $slug)->firstOrFail(),
]));
```

A new article is a draft: `published_at` is null. Set `publish` to `true` in the config to put it live at once.
The files are yours to change.

With Filament 4 or 5, this adds a resource to edit the posts:

```sh
php artisan vendor:publish --tag=birchseek-filament
```

## Settings

| Key in `config/birchseek.php` | Default | |
| --- | --- | --- |
| `secret` | `BIRCHSEEK_SECRET` | The signing secret of the connector |
| `path` | `birchseek/deliver` | The address of the endpoint |
| `handler` | `null` | Your class |
| `publish` | `false` | Read by the handler of the starter |
| `disk`, `folder` | `public`, `birchseek` | Where the image copies go |
| `cache` | `null` | The cache store for the last 100 deliveries. `null` is the default store |

BirchSeek sends a delivery again when it gets no answer. The package answers a delivery that it already handled with
the same result, and does not call your handler again.

## Security

- A request needs a valid HMAC-SHA256 signature that is not older than 5 minutes.
- The package downloads images from `api.birchseek.com` only: https, no redirects, 10 MB at most, and only WebP, PNG,
  JPEG, GIF or AVIF. It makes no other external request.
- `html` is HTML that BirchSeek signed. The package does not filter it.

Mail security reports to contact@birchseek.com. Do not open a public issue.

## Problems

`php artisan birchseek:check` names what is wrong and shows the last delivery. Laravel writes the details of an error
to its log.

- `401`: the secret is not the one of this connector, or the clock of the server is wrong. After a change in `.env`,
  run `php artisan config:clear`.
- `404`: run `php artisan route:clear`.
- An image still has an `api.birchseek.com` address: the copy failed. The next delivery tries again.
- BirchSeek waits 30 seconds for the answer. Put slow work of your handler in a queued job.

## Star History

<a href="https://gitdebt.com/birchseek/laravel?ref=readme">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://api.gitdebt.com/api/repos/birchseek/laravel/chart.svg?theme=dark&animate=1" />
    <img alt="Cumulative GitHub stars for birchseek/laravel over time" src="https://api.gitdebt.com/api/repos/birchseek/laravel/chart.svg?theme=light&animate=1" />
  </picture>
</a>

## Contributors

<a href="https://gitdebt.com/birchseek/laravel?ref=readme">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://api.gitdebt.com/api/repos/birchseek/laravel/stats/contributors.svg?theme=dark&animate=1" />
    <img alt="Everyone who has landed commits in birchseek/laravel, ranked by commit count" src="https://api.gitdebt.com/api/repos/birchseek/laravel/stats/contributors.svg?theme=light&animate=1" />
  </picture>
</a>

Read [CONTRIBUTING.md](CONTRIBUTING.md) before you open a pull request.

## License

[MIT](LICENSE)
