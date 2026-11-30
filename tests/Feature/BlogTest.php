<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        // Set this before RefreshDatabase migrates: never use the configured business DB.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::purge('sqlite');
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['storefront.catalog_source' => 'database']);
        $this->travelTo(now()->startOfSecond());
    }

    private function createPost(array $attributes = []): Post
    {
        static $sequence = 0;
        $sequence++;

        return Post::query()->create(array_replace([
            'slug' => 'test-story-'.$sequence,
            'title' => 'Test story '.$sequence,
            'excerpt' => 'An editorial test excerpt.',
            'body' => '<p>Editorial test content.</p>',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ], $attributes));
    }

    public function test_listing_is_database_paginated_and_excludes_unpublished_articles(): void
    {
        for ($index = 0; $index < 11; $index++) {
            $this->createPost(['published_at' => now()->subMinutes($index)]);
        }
        $this->createPost(['title' => 'Hidden draft', 'is_published' => false]);
        $this->createPost(['title' => 'Scheduled story', 'published_at' => now()->addMinute()]);
        $this->createPost(['title' => 'Undated story', 'published_at' => null]);

        $this->get('/blogs')->assertOk()->assertViewHas('posts', function ($posts): bool {
            $this->assertInstanceOf(LengthAwarePaginator::class, $posts);
            $this->assertSame(11, $posts->total());
            $this->assertCount(9, $posts);
            $this->assertTrue($posts->first()->published_at->equalTo(now()));

            return true;
        })->assertDontSee('Hidden draft')->assertDontSee('Scheduled story')->assertDontSee('Undated story');
        $this->get('/blogs?page=2')->assertOk()->assertViewHas('posts', fn ($posts): bool => $posts->count() === 2);
    }

    public function test_search_category_and_tag_combine_and_pagination_preserves_only_valid_filters(): void
    {
        $category = BlogCategory::query()->create(['name' => 'Seed stories', 'slug' => 'seed-stories']);
        $tag = BlogTag::query()->create(['name' => 'Millet', 'slug' => 'millet']);
        for ($index = 0; $index < 10; $index++) {
            $this->createPost(['title' => 'Red millet '.$index, 'blog_category_id' => $category->id])->tags()->attach($tag);
        }
        $this->createPost(['title' => 'Red millet without a category'])->tags()->attach($tag);
        $this->createPost(['title' => 'Red millet without a tag', 'blog_category_id' => $category->id]);
        $this->createPost(['title' => 'Unrelated title', 'blog_category_id' => $category->id])->tags()->attach($tag);

        $this->get('/blogs?q=RED&category=seed-stories&tag=millet&ignored=value')->assertOk()
            ->assertViewHas('filters', ['q' => 'RED', 'category' => 'seed-stories', 'tag' => 'millet'])
            ->assertViewHas('posts', function ($posts): bool {
                $this->assertSame(10, $posts->total());
                parse_str(parse_url($posts->nextPageUrl(), PHP_URL_QUERY), $query);
                $this->assertSame(['q' => 'RED', 'category' => 'seed-stories', 'tag' => 'millet', 'page' => '2'], $query);

                return true;
            });
    }

    public function test_search_treats_sql_wildcards_as_literal_text(): void
    {
        $match = $this->createPost(['title' => 'A 100% test_story!']);
        $this->createPost(['title' => 'A 100 percent test story']);

        $this->get('/blogs?'.http_build_query(['q' => '100% test_story!']))->assertOk()
            ->assertViewHas('posts', fn ($posts): bool => $posts->pluck('id')->all() === [$match->id]);
    }

    public static function invalidFilters(): array
    {
        return [
            ['q[]=story', 'q'],
            ['q='.str_repeat('x', 101), 'q'],
            ['category[]=stories', 'category'],
            ['category=missing', 'category'],
            ['category=../stories', 'category'],
            ['tag[]=millet', 'tag'],
            ['tag=missing', 'tag'],
            ['page[]=2', 'page'],
            ['page=0', 'page'],
            ['page=two', 'page'],
            ['page=1000001', 'page'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_return_validation_errors(string $query, string $field): void
    {
        $this->getJson('/blogs?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_invalid_html_filters_redirect_to_the_clean_journal_url(): void
    {
        $this->get('/blogs?tag=missing')->assertRedirect(route('blogs.index'))->assertSessionHasErrors('tag');
    }

    public function test_detail_renders_metadata_taxonomy_image_and_sanitized_rich_text(): void
    {
        $author = User::query()->create(['name' => 'Test Editor', 'email' => 'editor@example.test', 'password' => 'test-password']);
        $category = BlogCategory::query()->create(['name' => 'Seed stories', 'slug' => 'seed-stories']);
        $tag = BlogTag::query()->create(['name' => 'Millet', 'slug' => 'millet']);
        $post = $this->createPost([
            'title' => 'Published test story',
            'author_id' => $author->id,
            'blog_category_id' => $category->id,
            'featured_image' => 'storage/uploads/test-image.webp',
            'seo_title' => 'Custom SEO title',
            'seo_description' => 'Custom SEO description',
            'body' => '<h2>Reviewed heading</h2><p>A <strong>formatted</strong> paragraph.</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Unsafe link</a>',
        ]);
        $post->tags()->attach($tag);
        // Bypass model write sanitization to exercise the public render boundary for legacy/imported HTML.
        DB::table('posts')->where('id', $post->id)->update([
            'body' => '<h2>Reviewed heading</h2><p>A <strong>formatted</strong> paragraph.</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Unsafe link</a>',
        ]);

        $this->get(route('blogs.show', $post->slug))->assertOk()
            ->assertSee('Published test story')->assertSee('Test Editor')
            ->assertSee($post->published_at->format('j F Y'))
            ->assertSee('Custom SEO title')->assertSee('content="Custom SEO description"', false)
            ->assertSee(asset('storage/uploads/test-image.webp'), false)
            ->assertSee(route('blogs.index', ['category' => 'seed-stories']), false)
            ->assertSee(route('blogs.index', ['tag' => 'millet']), false)
            ->assertSee('<h2>Reviewed heading</h2>', false)->assertSee('<strong>formatted</strong>', false)
            ->assertDontSee('<script>', false)->assertDontSee('onerror=', false)->assertDontSee('javascript:', false);
    }

    public function test_detail_handles_nullable_metadata_without_invented_author_or_image(): void
    {
        $post = $this->createPost(['title' => 'Plain test story', 'excerpt' => null]);

        $this->get(route('blogs.show', $post->slug))->assertOk()
            ->assertSee('Plain test story')->assertDontSee('By Sasthika')
            ->assertViewHas('relatedPosts', fn ($related): bool => $related->isEmpty());
    }

    public function test_drafts_scheduled_undated_missing_and_unsafe_slugs_are_not_public(): void
    {
        foreach ([['is_published' => false], ['published_at' => now()->addDay()], ['published_at' => null]] as $attributes) {
            $post = $this->createPost($attributes);
            $this->get(route('blogs.show', $post->slug))->assertNotFound();
        }
        $this->get('/blogs/missing')->assertNotFound();
        $this->get('/blogs/invalid_slug')->assertNotFound();
        $this->get('/blogs/'.str_repeat('a', 256))->assertNotFound();
    }

    public function test_related_articles_share_taxonomy_and_remain_published_and_bounded(): void
    {
        $category = BlogCategory::query()->create(['name' => 'Stories', 'slug' => 'stories']);
        $tag = BlogTag::query()->create(['name' => 'Seeds', 'slug' => 'seeds']);
        $post = $this->createPost(['blog_category_id' => $category->id]);
        $post->tags()->attach($tag);
        $tagMatch = $this->createPost(['published_at' => now()]);
        $tagMatch->tags()->attach($tag);
        $categoryMatches = collect();
        for ($index = 0; $index < 4; $index++) {
            $categoryMatches->push($this->createPost(['blog_category_id' => $category->id]));
        }
        $this->createPost(['blog_category_id' => $category->id, 'is_published' => false]);
        $this->createPost(['blog_category_id' => $category->id, 'published_at' => now()->addDay()]);
        $this->createPost(['published_at' => now()]);

        $this->get(route('blogs.show', $post->slug))->assertOk()->assertViewHas('relatedPosts', function ($related) use ($post, $tagMatch, $categoryMatches): bool {
            $this->assertCount(3, $related);
            $this->assertSame($tagMatch->id, $related->first()->id);
            $this->assertFalse($related->contains('id', $post->id));
            $this->assertTrue($related->every(fn ($article): bool => $article->is_published && $article->published_at <= now()));
            $this->assertTrue($related->every(fn ($article): bool => $article->id === $tagMatch->id || $categoryMatches->contains('id', $article->id)));

            return true;
        });
    }

    public function test_taxonomy_choices_do_not_expose_draft_only_categories_or_tags(): void
    {
        $category = BlogCategory::query()->create(['name' => 'Draft category', 'slug' => 'draft-category']);
        $tag = BlogTag::query()->create(['name' => 'Draft tag', 'slug' => 'draft-tag']);
        $this->createPost(['is_published' => false, 'blog_category_id' => $category->id])->tags()->attach($tag);

        $this->get('/blogs')->assertOk()->assertViewHas('categories', fn ($categories): bool => $categories->isEmpty())
            ->assertViewHas('tags', fn ($tags): bool => $tags->isEmpty());
    }

    public function test_empty_and_filtered_empty_states_do_not_fabricate_articles(): void
    {
        $this->get('/blogs')->assertOk()->assertSee('The first chapter is still growing.');
        $this->get('/blogs?q=missing')->assertOk()->assertSee('No stories found');
    }

    public function test_preview_listing_and_details_never_query_the_database(): void
    {
        config(['storefront.catalog_source' => 'preview']);
        DB::connection()->beforeExecuting(function (): never {
            throw new RuntimeException('Preview attempted a database query.');
        });

        $this->get('/blogs')->assertOk()->assertViewHas('posts', fn (Collection $posts): bool => $posts->isEmpty());
        $this->get('/blogs?q=story')->assertOk();
        $this->get('/blogs/preview')->assertNotFound();
        $this->getJson('/blogs?category=stories')->assertUnprocessable();
        $this->getJson('/blogs?tag=seeds')->assertUnprocessable();
    }
}
