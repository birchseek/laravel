<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Filament\Resources\BlogPosts\Pages\ListBlogPosts;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FilamentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Filament lets a user without the FilamentUser contract in only here.
        config(['app.env' => 'local']);
        $this->actingAs(User::factory()->create());
    }

    public function test_a_person_lists_and_publishes_an_article(): void
    {
        $markdown = "Text\n\n<iframe src=\"https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ\"></iframe>";
        $post = BlogPost::create(['title' => 'Draft', 'slug' => 'draft', 'markdown' => $markdown, 'schema' => ['a' => 1]]);

        $this->get('/admin/blog-posts')->assertOk();
        Livewire::test(ListBlogPosts::class)->assertCanSeeTableRecords([$post]);
        Livewire::test(EditBlogPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['published_at' => now()->subMinute()])
            ->call('save')
            ->assertHasNoFormErrors();

        $post->refresh();
        $this->assertTrue($post->isPublished());
        $this->assertSame([$markdown, ['a' => 1]], [$post->markdown, $post->schema]);
    }

    public function test_a_person_writes_a_post(): void
    {
        Livewire::test(CreateBlogPost::class)
            ->fillForm(['title' => 'Mine', 'slug' => 'mine', 'markdown' => 'Text'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('blog_posts', ['slug' => 'mine', 'birchseek_id' => null]);
    }
}
