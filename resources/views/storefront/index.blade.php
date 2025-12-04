@extends('layouts.app')

@section('title', 'Storefront')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <p class="eyebrow">Lunar Core Demo</p>
            <h1>Slide-in cart built with plain Blade, CSS, and JS.</h1>
            <p class="lede">
                Add a product, pop open the drawer, and see Lunar handle totals and cart lines without any frontend
                frameworks.
            </p>
            <a class="hero-cta" href="#products">Shop the drop</a>
        </div>
        <div class="hero-card">
            <div class="hero-badge">Session cart</div>
            <p class="hero-card-title">Live cart summary</p>
            <ul class="hero-stats">
                <li><span>Guest cart</span><strong>Session based</strong></li>
                <li><span>API</span><strong>/api/cart/*</strong></li>
                <li><span>CSRF</span><strong>Protected</strong></li>
            </ul>
        </div>
    </section>

    <section id="products" class="product-section">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Catalog</p>
                <h2>Pick a product</h2>
                <p class="lede">Three simple SKUs seeded from the demo seeder.</p>
            </div>
        </div>

        <div class="product-grid">
            @forelse ($products as $product)
                @php
                    $variant = $product->variants->first();
                    $priceModel = $variant?->prices->firstWhere('currency_id', $currency->id) ?? $variant?->prices->first();
                    $priceValue = $priceModel?->price?->formatted() ?? ($currencySymbol ?? '$') . number_format($priceModel?->price?->decimal() ?? 0, 2);
                    $description = $product->translateAttribute('description') ?? 'Simple product built for this demo.';
                @endphp
                <article class="product-card">
                    <div class="product-visual">
                        <span class="pill">New</span>
                        <div class="placeholder-art">{{ strtoupper(substr($product->translateAttribute('name'), 0, 1)) }}</div>
                    </div>
                    <div class="product-info">
                        <h3>{{ $product->translateAttribute('name') }}</h3>
                        <p class="product-description">{{ $description }}</p>
                        <div class="product-meta">
                            <span class="product-price">{{ $priceValue }}</span>
                            @if ($variant)
                                <span class="product-stock">{{ $variant->stock }} in stock</span>
                            @endif
                        </div>
                        @if ($variant)
                            <form class="add-to-cart-form" method="POST" action="{{ route('cart.lines.store') }}">
                                @csrf
                                <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                <label class="sr-only" for="quantity-{{ $variant->id }}">Quantity</label>
                                <input id="quantity-{{ $variant->id }}" type="number" name="quantity" value="1" min="1">
                                <button type="submit">Add to cart</button>
                            </form>
                        @else
                            <p class="product-unavailable">Unavailable</p>
                        @endif
                    </div>
                </article>
            @empty
                <p class="empty-state">No products found. Run the demo seeder to load catalog items.</p>
            @endforelse
        </div>
    </section>
@endsection
