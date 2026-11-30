<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlogRequest;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Post;
use App\Services\CatalogService;
use App\Services\RichTextSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class BlogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(BlogRequest $request): View
    {
        $filters = $request->filters();
        $preview = $this->catalog->isPreview();

        if ($preview) {
            return view('blogs.index', [
                'posts' => collect(),
                'categories' => collect(),
                'tags' => collect(),
                'filters' => $filters,
                'preview' => true,
            ]);
        }

        $posts = Post::query()->published()->with(['author', 'category', 'tags'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                // Treat SQL wildcard characters as literal search text.
                $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$search])
                        ->orWhereRaw("LOWER(excerpt) LIKE ? ESCAPE '!'", [$search])
                        ->orWhereRaw("LOWER(body) LIKE ? ESCAPE '!'", [$search]);
                });
            })
            ->when($filters['category'] !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filters['category'])))
            ->when($filters['tag'] !== '', fn (Builder $query) => $query->whereHas('tags', fn (Builder $tag) => $tag->where('slug', $filters['tag'])))
            ->latest('published_at')->orderByDesc('id')
            ->paginate(9)->appends(array_filter($filters, fn (string $value): bool => $value !== ''));

        return view('blogs.index', [
            'posts' => $posts,
            'categories' => BlogCategory::query()->whereHas('posts', fn (Builder $query) => $query->published())->orderBy('name')->get(),
            'tags' => BlogTag::query()->whereHas('posts', fn (Builder $query) => $query->published())->orderBy('name')->get(),
            'filters' => $filters,
            'preview' => false,
        ]);
    }

    public function show(string $slug): View
    {
        abort_if($this->catalog->isPreview(), 404);
        abort_unless(strlen($slug) <= 255 && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug), 404);

        $post = Post::query()->published()->with(['author', 'category', 'tags'])->where('slug', $slug)->firstOrFail();
        $relatedPosts = Post::query()->published()->with(['author', 'category', 'tags'])
            ->whereKeyNot($post->getKey())
            ->where(function (Builder $query) use ($post): void {
                // No taxonomy means there are no genuinely related articles yet.
                $query->whereRaw('1 = 0');
                if ($post->blog_category_id !== null) {
                    $query->orWhere('blog_category_id', $post->blog_category_id);
                }
                if ($post->tags->isNotEmpty()) {
                    $query->orWhereHas('tags', fn (Builder $tags) => $tags->whereKey($post->tags->modelKeys()));
                }
            })
            ->latest('published_at')->orderByDesc('id')->limit(3)->get();

        return view('blogs.show', [
            'post' => $post,
            'bodyHtml' => app(RichTextSanitizer::class)->sanitize($post->body),
            'relatedPosts' => $relatedPosts,
        ]);
    }
}
