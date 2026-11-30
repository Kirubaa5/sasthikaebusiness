<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()->latest()->get(['slug', 'updated_at']);
        $posts = Post::query()->latest()->get(['slug', 'updated_at']);
        $categories = BlogCategory::query()->get(['slug', 'updated_at']);

        $content = view('sitemap', [
            'products' => $products,
            'posts' => $posts,
            'categories' => $categories,
        ])->render();

        return response($content, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
