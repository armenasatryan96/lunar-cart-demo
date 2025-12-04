<?php

namespace Tests\Unit\Cart;

use App\Services\CartService;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Models\ProductVariant;
use Tests\TestCase;

class CartCalculationsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = DemoStoreSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        session()->start();
    }

    public function test_it_adds_a_single_line_and_calculates_totals(): void
    {
        $variant = ProductVariant::firstOrFail();
        $service = app(CartService::class);

        $summary = $service->addLine($variant->id, 1);

        $this->assertSame(1, $summary['count']);
        $this->assertSame('0.00', $summary['totals']['tax']);
        $this->assertSame('32.00', $summary['totals']['total']);
    }

    public function test_it_updates_quantities(): void
    {
        $variant = ProductVariant::firstOrFail();
        $service = app(CartService::class);

        $service->addLine($variant->id, 1);
        $summary = $service->updateLine($service->summary()['items'][0]['id'], 3);

        $this->assertSame(3, $summary['items'][0]['quantity']);
        $this->assertSame('96.00', $summary['items'][0]['line_total']);
    }

    public function test_it_calculates_multiple_lines(): void
    {
        $variants = ProductVariant::take(2)->get();
        $service = app(CartService::class);

        $service->addLine($variants[0]->id, 1);
        $summary = $service->addLine($variants[1]->id, 2);

        $this->assertSame(3, $summary['count']);
        $this->assertSame('136.00', $summary['totals']['total']);
    }

    public function test_it_removes_lines_and_clears(): void
    {
        $variants = ProductVariant::take(2)->get();
        $service = app(CartService::class);

        $service->addLine($variants[0]->id, 1);
        $service->addLine($variants[1]->id, 1);
        $lineId = $service->summary()['items'][0]['id'];

        $afterRemoval = $service->removeLine($lineId);
        $this->assertSame(1, $afterRemoval['count']);

        $cleared = $service->clear();
        $this->assertSame(0, $cleared['count']);
        $this->assertSame('0.00', $cleared['totals']['total']);
    }
}
