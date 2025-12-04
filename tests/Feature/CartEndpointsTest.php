<?php

namespace Tests\Feature;

use Database\Seeders\DemoStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\ProductVariant;
use Tests\TestCase;

class CartEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DemoStoreSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        session()->start();
    }

    public function test_it_adds_a_line_via_api(): void
    {
        $variant = ProductVariant::firstOrFail();

        $response = $this->withSession($this->csrfSession())->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ], $this->csrfHeaders());

        $response->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonStructure([
                'items' => [
                    [
                        'id',
                        'product_title',
                        'variant_sku',
                        'quantity',
                        'unit_price',
                        'line_total',
                    ],
                ],
                'totals' => ['subtotal', 'tax', 'total'],
                'count',
            ]);

        $this->assertDatabaseHas('lunar_cart_lines', [
            'purchasable_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_it_updates_quantity(): void
    {
        $variant = ProductVariant::firstOrFail();

        $create = $this->withSession($this->csrfSession())->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ], $this->csrfHeaders());

        $lineId = $create->json('items.0.id');

        $update = $this->withSession($this->csrfSession())->patchJson("/api/cart/lines/{$lineId}", [
            'quantity' => 3,
        ], $this->csrfHeaders());

        $update->assertOk()->assertJsonPath('items.0.quantity', 3);
        $this->assertDatabaseHas('lunar_cart_lines', [
            'id' => $lineId,
            'quantity' => 3,
        ]);
    }

    public function test_it_deletes_a_line(): void
    {
        $variant = ProductVariant::firstOrFail();

        $create = $this->withSession($this->csrfSession())->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ], $this->csrfHeaders());

        $lineId = $create->json('items.0.id');

        $delete = $this->withSession($this->csrfSession())
            ->deleteJson("/api/cart/lines/{$lineId}", [], $this->csrfHeaders());

        $delete->assertOk()->assertJsonCount(0, 'items');
        $this->assertDatabaseMissing('lunar_cart_lines', ['id' => $lineId]);
    }

    public function test_it_clears_the_cart(): void
    {
        $variants = ProductVariant::take(2)->get();

        foreach ($variants as $variant) {
            $this->withSession($this->csrfSession())->postJson('/api/cart/lines', [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ], $this->csrfHeaders());
        }

        $clear = $this->withSession($this->csrfSession())
            ->deleteJson('/api/cart', [], $this->csrfHeaders());

        $clear->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('totals.total', '0.00');

        $this->assertDatabaseCount('lunar_cart_lines', 0);
    }

    public function test_summary_returns_expected_shape(): void
    {
        $variant = ProductVariant::firstOrFail();
        $this->withSession($this->csrfSession())->postJson('/api/cart/lines', [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ], $this->csrfHeaders());

        $summary = $this->withSession($this->csrfSession())->getJson('/api/cart/summary');

        $summary->assertOk()
            ->assertJsonStructure([
                'items' => [
                    [
                        'id',
                        'product_title',
                        'variant_sku',
                        'quantity',
                        'unit_price',
                        'line_total',
                    ],
                ],
                'totals' => ['subtotal', 'tax', 'total'],
                'count',
            ]);
    }

    protected function csrfSession(): array
    {
        return ['_token' => 'test-token'];
    }

    protected function csrfHeaders(): array
    {
        return ['X-CSRF-TOKEN' => 'test-token'];
    }
}
