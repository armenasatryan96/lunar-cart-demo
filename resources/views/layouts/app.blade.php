<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Lunar Cart Demo')</title>
    <link rel="stylesheet" href="/css/app.css">
</head>
<body data-currency-symbol="{{ $currencySymbol ?? '$' }}">
    <header class="site-header">
        <div class="brand">
            <div class="brand-mark">L</div>
            <div class="brand-text">
                <span class="brand-name">Lunar Cart</span>
                <span class="brand-subtitle">Demo storefront</span>
            </div>
        </div>
        <div class="header-actions">
            <button id="cart-toggle" class="cart-toggle" type="button">
                <span class="cart-icon" aria-hidden="true">🛒</span>
                Cart (<span id="cart-count">{{ $cartCount ?? 0 }}</span>)
            </button>
        </div>
    </header>

    <main class="site-main">
        @yield('content')
    </main>

    @include('partials.cart-drawer')

    <script src="/js/app.js"></script>
</body>
</html>
