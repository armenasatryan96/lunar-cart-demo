<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;
use Lunar\Facades\CartSession;
use Lunar\Models\Cart;
use Lunar\Models\CartLine;
use Lunar\Models\ProductVariant;

class CartService
{
    public function addLine(int $variantId, int $quantity = 1): array
    {
        $variant = ProductVariant::findOrFail($variantId);

        $cart = CartSession::addLines([
            [
                'purchasable' => $variant,
                'quantity' => $quantity,
            ],
        ]);

        return $this->formatSummary($cart);
    }

    public function updateLine(int $lineId, int $quantity): array
    {
        $cart = $this->getCart();
        $line = $this->findLineOrFail($cart, $lineId);

        $updatedCart = $quantity === 0
            ? $cart->remove($line->id)
            : $cart->updateLine($line->id, $quantity);

        return $this->formatSummary($updatedCart);
    }

    public function removeLine(int $lineId): array
    {
        $cart = $this->getCart();
        $line = $this->findLineOrFail($cart, $lineId);

        $updatedCart = $cart->remove($line->id);

        return $this->formatSummary($updatedCart);
    }

    public function clear(): array
    {
        $cart = CartSession::manager();
        $cart->clear();

        CartSession::forget(delete: true);

        return $this->formatSummary(null);
    }

    public function summary(): array
    {
        $cart = CartSession::current();

        return $this->formatSummary($cart);
    }

    protected function getCart(): Cart
    {
        return CartSession::manager();
    }

    protected function findLineOrFail(Cart $cart, int $lineId): CartLine
    {
        $line = $cart->lines()->whereKey($lineId)->first();

        abort_unless($line, 404, 'Cart line not found.');

        return $line;
    }

    protected function formatSummary(?Cart $cart): array
    {
        if (! $cart?->exists) {
            return [
                'items' => [],
                'totals' => [
                    'subtotal' => '0.00',
                    'tax' => '0.00',
                    'total' => '0.00',
                ],
                'count' => 0,
            ];
        }

        $cart->loadMissing([
            'lines.purchasable.product',
            'lines.purchasable.prices',
        ]);
        $cart->calculate();

        $lines = $cart->lines instanceof Collection ? $cart->lines : collect($cart->lines);

        $items = $lines->map(function (CartLine $line) {
            $variant = $line->purchasable;
            $product = $variant?->product;

            return [
                'id' => $line->id,
                'product_title' => $product?->translateAttribute('name') ?? 'Item',
                'variant_sku' => $variant?->sku,
                'quantity' => $line->quantity,
                'unit_price' => $this->decimalString($line->unitPrice?->decimal()),
                'line_total' => $this->decimalString($line->total?->decimal()),
            ];
        })->values();

        $count = $lines->sum('quantity');

        return [
            'items' => $items,
            'totals' => [
                'subtotal' => $this->decimalString($cart->subTotal?->decimal()),
                'tax' => $this->decimalString($cart->taxTotal?->decimal()),
                'total' => $this->decimalString($cart->total?->decimal()),
            ],
            'count' => $count,
        ];
    }

    protected function decimalString(?float $value): string
    {
        return number_format($value ?? 0, 2, '.', '');
    }
}
