<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShopRequest;
use App\Services\CatalogService;
use Illuminate\Contracts\View\View;

class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function home(): View
    {
        return view('home', [
            'products' => $this->catalog->selection('featured'),
            'seasonal' => $this->catalog->selection('seasonal'),
            'categories' => $this->catalog->categories(),
            'banners' => $this->catalog->banners(),
            'posts' => $this->catalog->posts(),
        ]);
    }

    public function shop(ShopRequest $request): View
    {
        $filters = $request->filters();
        return view($request->header('X-Catalog-Partial') === '1' ? 'partials.catalog-results' : 'shop', [
            'products' => $this->catalog->products($filters),
            'categories' => $this->catalog->categories(),
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->catalog->product($slug);
        abort_if($product === null, 404);
        return view('products.show', ['product' => $product, 'related' => $this->catalog->related($product)]);
    }
}
