<?php

return [

    // The signing secret of the Webhook connector in BirchSeek. It starts with whsec_.
    'secret' => env('BIRCHSEEK_SECRET'),

    // The address that BirchSeek posts to, without a leading slash.
    'path' => 'birchseek/deliver',

    // Your class that saves an article. It implements BirchSeek\Laravel\ArticleHandler.
    'handler' => null,

    // The handler of the starter reads this: true puts a new article live at once.
    'publish' => false,

    // The filesystem disk and folder for copies of the images. Its files must be public.
    // Set the disk to null to keep the addresses of BirchSeek.
    'disk' => 'public',
    'folder' => 'birchseek',

    // The cache store that remembers the last deliveries. Null is the default store.
    'cache' => null,

];
