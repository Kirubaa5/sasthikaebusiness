<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function cart(): View
    {
        return view('pages.cart');
    }

    public function login(): View
    {
        return view('pages.login');
    }

    public function checkout(): View
    {
        return view('pages.checkout');
    }

    public function account(): View
    {
        return view('pages.account');
    }

    public function policy(string $slug): View
    {
        $title = match ($slug) {
            'privacy' => 'Privacy Policy',
            'terms' => 'Terms and Conditions',
            'shipping-returns' => 'Shipping and Returns',
            default => abort(404),
        };

        return view('pages.policy', compact('title', 'slug'));
    }
}
