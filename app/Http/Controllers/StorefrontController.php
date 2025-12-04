<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\View\View;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\Product;

class StorefrontController extends Controller
{
    public function index(CartService $cartService): View
    {
        $channel = Channel::getDefault();
        $currency = Currency::getDefault();

        $products = Product::with(['variants.prices', 'urls'])
            ->whereStatus('published')
            ->channel($channel)
            ->get();

        $cartCount = $cartService->summary()['count'];
        $currencySymbol = $currency->code === 'USD' ? '$' : $currency->code;

        return view('storefront.index', compact('products', 'currency', 'cartCount', 'currencySymbol'));
    }
}
