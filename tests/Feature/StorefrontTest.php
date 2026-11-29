<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CatalogService;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    public static function pages(): array
    {
        return [
            ['/', 'home'],
            ['/shop', 'shop'],
            ['/products/bird-mixed-seeds', 'products.show'],
            ['/products/red-millet', 'products.show'],
            ['/products/canary-seed', 'products.show'],
            ['/products/niger-seed', 'products.show'],
            ['/blogs', 'blogs.index'],
            ['/about', 'pages.about'],
            ['/contact', 'pages.contact'],
            ['/cart', 'pages.cart'],
            ['/login', 'pages.login'],
            ['/checkout', 'pages.checkout'],
            ['/account', 'pages.account'],
            ['/policies/privacy', 'pages.policy'],
            ['/policies/terms', 'pages.policy'],
            ['/policies/shipping-returns', 'pages.policy'],
        ];
    }

    #[DataProvider('pages')]
    public function test_public_pages_render(string $url, string $view): void
    {
        $this->get($url)->assertOk()->assertViewIs($view)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_preview_catalog_is_explicit_asset_data_without_fabricated_commerce_fields(): void
    {
        $this->get('/shop')->assertOk()->assertViewHas('products', function ($products): bool {
            $this->assertInstanceOf(Collection::class, $products);
            $this->assertCount(4, $products);
            foreach ($products as $product) {
                $this->assertSame(['slug', 'name', 'category', 'image', 'weight', 'description', 'price_minor'], array_keys($product));
                $this->assertNull($product['price_minor']);
                $this->assertStringStartsWith('media/', $product['image']);
                $this->assertArrayNotHasKey('stock', $product);
                $this->assertArrayNotHasKey('rating', $product);
            }

            return true;
        })->assertViewHas('categories', [
            'mixed-seeds' => 'Mixed seeds',
            'millets' => 'Millets',
            'single-seeds' => 'Single seeds',
        ]);
    }

    public function test_search_is_case_insensitive_and_preserves_filters(): void
    {
        $this->get('/shop?q=RED')->assertOk()
            ->assertViewHas('products', fn (Collection $products): bool => $products->pluck('slug')->all() === ['red-millet'])
            ->assertViewHas('filters', ['q' => 'RED', 'category' => '', 'sort' => 'name-asc']);
    }

    public function test_category_and_sort_filters_work_together(): void
    {
        $this->get('/shop?category=single-seeds&sort=name-desc')->assertOk()
            ->assertViewHas('products', fn (Collection $products): bool => $products->pluck('slug')->all() === ['niger-seed', 'canary-seed']);
    }

    public function test_default_sort_is_name_ascending_not_popularity(): void
    {
        $this->get('/shop')->assertOk()->assertViewHas('products', fn (Collection $products): bool => $products->pluck('slug')->all() === [
            'bird-mixed-seeds', 'canary-seed', 'niger-seed', 'red-millet',
        ]);
    }

    public function test_search_with_no_matches_returns_an_empty_collection(): void
    {
        $this->get('/shop?q=not-a-product')->assertOk()
            ->assertViewHas('products', fn (Collection $products): bool => $products->isEmpty());
    }

    public static function invalidFilters(): array
    {
        return [
            ['category=unknown', 'category'],
            ['sort=popular', 'sort'],
            ['q='.str_repeat('x', 101), 'q'],
            ['q[]=seeds', 'q'],
            ['category[]=millets', 'category'],
            ['sort[]=name-asc', 'sort'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_return_json_validation_errors(string $query, string $field): void
    {
        $this->getJson('/shop?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_invalid_html_filters_redirect_to_clean_shop_url(): void
    {
        $this->get('/shop?sort=popular')->assertRedirect(route('shop'))->assertSessionHasErrors('sort');
    }

    public function test_blog_list_is_empty_and_no_preview_article_is_fabricated(): void
    {
        $this->get('/blogs')->assertOk()->assertViewHas('posts', fn (Collection $posts): bool => $posts->isEmpty());
        $this->get('/blogs/preview')->assertNotFound();
    }

    public static function missingPages(): array
    {
        return [['/products/missing'], ['/blogs/missing'], ['/policies/missing'], ['/not-a-page']];
    }

    #[DataProvider('missingPages')]
    public function test_missing_resources_are_404(string $url): void
    {
        $this->get($url)->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_server_errors_render_without_exception_details(): void
    {
        Route::get('/_test/server-error', function (): never {
            throw new RuntimeException('Sensitive internal failure detail');
        });
        $this->get('/_test/server-error')->assertStatus(500)
            ->assertDontSee('Sensitive internal failure detail')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_unavailable_features_do_not_accept_submissions(): void
    {
        foreach (['/contact', '/cart', '/login', '/checkout', '/account'] as $url) {
            $this->post($url)->assertStatus(405);
        }
        $this->post('/newsletter')->assertNotFound();
    }

    public function test_policy_title_and_slug_are_provided(): void
    {
        $this->get('/policies/privacy')->assertOk()->assertViewHas('title', 'Privacy Policy')->assertViewHas('slug', 'privacy');
    }

    public function test_unknown_catalog_source_is_not_a_preview_fallback(): void
    {
        config(['storefront.catalog_source' => 'typo']);
        $this->expectException(\InvalidArgumentException::class);
        app(CatalogService::class)->products();
    }

    public function test_database_failure_does_not_fall_back_to_preview_products(): void
    {
        config(['storefront.catalog_source' => 'database']);
        $originalResolver = Product::getConnectionResolver();
        $resolver = Mockery::mock(ConnectionResolverInterface::class);
        $resolver->shouldReceive('connection')->andThrow(new RuntimeException('Database unavailable'));
        Product::setConnectionResolver($resolver);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Database unavailable');
            app(CatalogService::class)->products();
        } finally {
            Product::setConnectionResolver($originalResolver);
        }
    }

    public function test_preview_requests_do_not_connect_to_mysql(): void
    {
        $this->app['db']->connection()->beforeExecuting(function (): void {
            throw new RuntimeException('Preview attempted a database query.');
        });
        $this->get('/')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/blogs')->assertOk();
    }

    public function test_database_mode_does_not_get_preview_indexing_header_on_static_pages(): void
    {
        config(['storefront.catalog_source' => 'database']);
        $this->get('/about')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }
}
