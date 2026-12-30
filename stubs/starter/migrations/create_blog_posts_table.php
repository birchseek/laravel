<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('birchseek_id')->nullable()->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('markdown');
            $table->text('excerpt')->nullable();
            $table->string('author')->nullable();
            $table->json('tags')->nullable();
            $table->text('image_url')->nullable();
            $table->text('image_alt')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->json('schema')->nullable();
            // Null is a draft.
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
