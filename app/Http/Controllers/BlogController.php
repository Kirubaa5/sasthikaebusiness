<?php

namespace App\Http\Controllers;

use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

class BlogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(): View
    {
        return view('blogs.index', ['posts' => $this->catalog->posts()]);
    }

    public function show(string $slug): View
    {
        $post = $this->catalog->post($slug);
        abort_if($post === null, 404);

        return view('blogs.show', ['post' => $post]);
    }
}
