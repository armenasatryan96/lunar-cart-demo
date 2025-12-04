<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Lunar\DataTypes\Price as PriceData;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductType;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxRate;
use Lunar\Models\TaxRateAmount;
use Lunar\Models\TaxZone;

class DemoStoreSeeder extends Seeder
{
    /**
     * Seed a minimal demo store.
     */
    public function run(): void
    {
        $language = Language::firstOrCreate(
            ['code' => 'en'],
            [
                'name' => 'English',
                'default' => true,
            ]
        );
        if (! $language->default) {
            $language->update(['default' => true]);
        }

        $channel = Channel::firstOrCreate(
            ['handle' => 'web'],
            [
                'name' => 'Web Store',
                'default' => true,
                'url' => 'http://localhost',
            ]
        );
        if (! $channel->default) {
            $channel->update(['default' => true]);
        }

        $currency = Currency::firstOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'US Dollar',
                'exchange_rate' => 1,
                'decimal_places' => 2,
                'enabled' => true,
                'default' => true,
            ]
        );
        $currency->update([
            'enabled' => true,
            'default' => true,
        ]);

        $customerGroup = CustomerGroup::firstOrCreate(
            ['handle' => 'retail'],
            [
                'name' => 'Retail',
                'default' => true,
            ]
        );
        if (! $customerGroup->default) {
            $customerGroup->update(['default' => true]);
        }

        $taxClass = TaxClass::firstOrCreate(['name' => 'Default']);

        $taxZone = TaxZone::firstOrCreate(
            ['name' => 'Default'],
            [
                'zone_type' => 'country',
                'price_display' => 'exclusive',
                'active' => true,
                'default' => true,
            ]
        );
        if (! $taxZone->default) {
            $taxZone->update(['default' => true]);
        }

        $taxRate = TaxRate::firstOrCreate(
            [
                'tax_zone_id' => $taxZone->id,
                'name' => 'Standard',
                'priority' => 1,
            ]
        );

        TaxRateAmount::firstOrCreate(
            [
                'tax_class_id' => $taxClass->id,
                'tax_rate_id' => $taxRate->id,
            ],
            ['percentage' => 0]
        );

        $productType = ProductType::firstOrCreate(['name' => 'Default']);

        $products = [
            [
                'name' => 'Lunar Tee',
                'sku' => 'TEE-001',
                'price' => 3200,
                'stock' => 25,
                'description' => 'Soft cotton tee with a minimal lunar graphic.',
            ],
            [
                'name' => 'Orbit Hoodie',
                'sku' => 'HD-002',
                'price' => 5200,
                'stock' => 15,
                'description' => 'Cozy fleece hoodie built for cool nights.',
            ],
            [
                'name' => 'Rocket Cap',
                'sku' => 'CAP-003',
                'price' => 2400,
                'stock' => 40,
                'description' => 'Adjustable cap with embroidered rocket patch.',
            ],
        ];

        foreach ($products as $data) {
            $product = Product::create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'attribute_data' => collect([
                    'name' => new TranslatedText(['en' => $data['name']]),
                    'description' => new TranslatedText(['en' => $data['description']]),
                ]),
            ]);

            $product->channels()->sync([
                $channel->id => [
                    'enabled' => true,
                    'starts_at' => now(),
                    'ends_at' => null,
                ],
            ]);

            $variant = $product->variants()->create([
                'tax_class_id' => $taxClass->id,
                'sku' => $data['sku'],
                'stock' => $data['stock'],
                'purchasable' => 'always',
                'unit_quantity' => 1,
                'attribute_data' => collect([
                    'name' => new TranslatedText(['en' => $data['name']]),
                ]),
            ]);

            $variant->prices()->create([
                'price' => new PriceData($data['price'], $currency),
                'currency_id' => $currency->id,
                'min_quantity' => 1,
            ]);
        }
    }
}
