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
            'products' => $this->catalog->products(),
            'categories' => $this->catalog->categories(),
        ]);
    }

    public function shop(ShopRequest $request): View
    {
        $filters = $request->filters();

        return view('shop', [
            'products' => $this->catalog->products($filters),
            'categories' => $this->catalog->categories(),
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        $product = $this->catalog->product($slug);
        abort_if($product === null, 404);

        return view('products.show', ['product' => $product]);
    }
}
