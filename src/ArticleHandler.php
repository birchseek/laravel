<?php

namespace BirchSeek\Laravel;

/**
 * Saves an article in your own model. Set the class in config/birchseek.php.
 */
interface ArticleHandler
{
    /**
     * Creates or updates the entry with the key `$article->id`. BirchSeek sends an article again after a refresh.
     *
     * An exception answers 500, and BirchSeek sends the article again later.
     */
    public function handle(Article $article): Stored;
}
