<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Product\ProductResource;
use SchilinskiAlexander\MoonShineShopChannels\Models\ChannelProduct;

beforeEach(function (): void {
    $this->product = Product::factory()->create(['name' => ['de' => 'Tasse Anker'], 'slug' => ['de' => 'tasse-anker'], 'price' => 1490]);
    assignChannel($this->product, 'b2c');
    // Ein Admin je Test: ein Wechsel in derselben Sitzung meldet ab.
    $this->admin = admin();
});

/**
 * Formulardaten des Produkts mit Shop-Zuordnung.
 *
 * @param  array<string, array{assigned: int|string, price?: string}>  $channels
 * @return array<string, mixed>
 */
function productForm(Product $product, array $channels, string $name = 'Tasse Anker'): array
{
    return [
        'name' => ['de' => $name],
        'slug' => ['de' => 'tasse-anker'],
        'type' => $product->type->value,
        'status' => $product->status->value,
        'price' => '14.90',
        'shop_channels' => array_map(static fn (array $row): array => ['assigned' => $row['assigned'], 'price' => $row['price'] ?? ''], $channels),
    ];
}

function updateProduct(Product $product, array $data): TestResponse
{
    return test()->actingAs(test()->admin, 'moonshine')
        ->putJson(app(ProductResource::class)->getRoute('crud.update', $product->id), $data);
}

/**
 * @return array<string, int|null>
 */
function assignments(Product $product): array
{
    return ChannelProduct::query()->where('product_id', $product->id)->orderBy('channel_key')->pluck('price', 'channel_key')->all();
}

// @hlv assign_admin_fields
it('speichert die Zuordnung je Shop mit Preis und löscht abgewählte', function (): void {
    updateProduct($this->product, productForm($this->product, [
        'b2c' => ['assigned' => 1],
        'b2b' => ['assigned' => 1, 'price' => '9.90'],
    ]))->assertOk();

    expect(assignments($this->product))->toBe(['b2b' => 990, 'b2c' => null]);

    $form = (string) $this->actingAs($this->admin, 'moonshine')
        ->get(app(ProductResource::class)->getFormPageUrl($this->product->id))
        ->assertOk()
        ->getContent();

    expect($form)->toContain('Im Shop Händlershop')
        ->toContain('Preis Händlershop')
        ->toContain('name="shop_channels[b2b][price]"')
        ->toContain('Netto')
        ->toContain('Brutto');

    $index = (string) $this->actingAs($this->admin, 'moonshine')
        ->get(app(ProductResource::class)->getIndexPageUrl())
        ->assertOk()
        ->getContent();

    expect($index)->toContain('Onlineshop, Händlershop');

    updateProduct($this->product, productForm($this->product, [
        'b2c' => ['assigned' => 1],
        'b2b' => ['assigned' => 0],
    ]))->assertOk();

    expect(assignments($this->product))->toBe(['b2c' => null]);
});

// @hlv CHANNEL_PRICE_INVALID
it('lehnt negative Preise und Preise ohne Zuordnung ab', function (array $channels): void {
    updateProduct($this->product, productForm($this->product, $channels, 'Neuer Name'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['shop_channels.b2b.price']);

    expect(assignments($this->product))->toBe(['b2c' => null])
        ->and($this->product->fresh()->name)->toBe('Tasse Anker');
})->with([
    'negativ' => [['b2c' => ['assigned' => 1], 'b2b' => ['assigned' => 1, 'price' => '-0.01']]],
    'nicht zugeordnet' => [['b2c' => ['assigned' => 1], 'b2b' => ['assigned' => 0, 'price' => '5']]],
]);

// @hlv UNKNOWN_CHANNEL
it('lehnt unbekannte Shops im Formular ab', function (): void {
    updateProduct($this->product, productForm($this->product, [
        'b2c' => ['assigned' => 1],
        'alt' => ['assigned' => 1],
    ], 'Neuer Name'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['shop_channels']);

    expect(assignments($this->product))->toBe(['b2c' => null])
        ->and($this->product->fresh()->name)->toBe('Tasse Anker');
});
