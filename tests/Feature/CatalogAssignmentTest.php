<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\Support\DefaultProductPriceResolver;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Models\ChannelProduct;

beforeEach(function (): void {
    setChannelStatus('b2c', ChannelStatus::Live);
    setChannelStatus('b2b', ChannelStatus::Live);
});

function namedProduct(string $name, array $attributes = []): Product
{
    return Product::factory()->create([
        'name' => ['de' => $name],
        'slug' => ['de' => str($name)->slug()->value()],
        'sold_individually' => false,
        ...$attributes,
    ]);
}

// @hlv assign_visibility
it('zeigt je Shop nur zugeordnete, veröffentlichte Produkte', function (): void {
    $a = namedProduct('Produkt Alpha');
    $b = namedProduct('Produkt Beta');
    $c = namedProduct('Produkt Gamma');
    $d = namedProduct('Produkt Delta', ['status' => 'draft']);

    assignChannel($a, 'b2c');
    assignChannel($b, 'b2b');
    foreach ([$c, $d] as $product) {
        assignChannel($product, 'b2c');
        assignChannel($product, 'b2b');
    }

    $this->get('/alle-produkte')->assertOk()
        ->assertSee('Produkt Alpha')->assertSee('Produkt Gamma')
        ->assertDontSee('Produkt Beta')->assertDontSee('Produkt Delta');

    $this->get('/b2b/shop/alle-produkte')->assertOk()
        ->assertSee('Produkt Beta')->assertSee('Produkt Gamma')
        ->assertDontSee('Produkt Alpha')->assertDontSee('Produkt Delta');

    // isAvailable stimmt mit scope überein.
    $catalog = app(ChannelCatalog::class);

    foreach (app(ChannelRegistry::class)->all() as $channel) {
        foreach ([$a, $b, $c, $d] as $product) {
            $query = Product::query()->published()->whereKey($product->id);
            $catalog->scope($query, $channel);

            expect($catalog->isAvailable($product->fresh(), $channel))->toBe($query->exists(), $channel->key.'/'.$product->name);
        }
    }

    $this->post('/b2b/shop/warenkorb', ['product_id' => $a->id])->assertNotFound();
});

// @hlv assign_channel_price
it('nimmt den Kanalpreis ohne Angebot und sonst den Preis des Shops', function (): void {
    $c = namedProduct('Produkt Gamma', ['price' => 1490, 'sale_price' => 1290]);
    assignChannel($c, 'b2c');
    assignChannel($c, 'b2b', 990);

    $registry = app(ChannelRegistry::class);
    $resolver = app(ProductPriceResolver::class);
    $core = new DefaultProductPriceResolver;

    expect($resolver->price($c->fresh(), $registry->get('b2b')))->toBe(990)
        ->and($resolver->listPrice($c->fresh(), $registry->get('b2b')))->toBe(990)
        ->and($resolver->price($c->fresh(), $registry->get('b2c')))->toBe(1290)
        ->and($resolver->listPrice($c->fresh(), $registry->get('b2c')))->toBe(1490);

    $this->get('/b2b/shop/alle-produkte')->assertOk()->assertSee('9,90')->assertDontSee('14,90');

    assignChannel($c, 'b2b');

    expect($resolver->price($c->fresh(), $registry->get('b2b')))->toBe($core->price($c->fresh(), $registry->get('b2b')))
        ->and($resolver->listPrice($c->fresh(), $registry->get('b2b')))->toBe($core->listPrice($c->fresh(), $registry->get('b2b')));
});

// @hlv assign_channel_price
it('rechnet den Kanalpreis im Warenkorb ab', function (): void {
    $c = namedProduct('Produkt Gamma', ['price' => 1490]);
    assignChannel($c, 'b2b', 990);

    $this->post('/b2b/shop/warenkorb', ['product_id' => $c->id, 'quantity' => 2])->assertRedirect();

    expect(DB::table('shop_carts')->where('channel', 'b2b')->count())->toBe(1);

    $token = (string) DB::table('shop_carts')->where('channel', 'b2b')->value('token');

    $this->withCookie('shop_cart_b2b', $token)->get('/b2b/shop/warenkorb')->assertOk()->assertSee('19,80');
});

// @hlv assign_migration_default
it('ordnet bei der Migration alle vorhandenen Produkte dem Standardshop zu', function (): void {
    Schema::drop('shop_channel_product');

    namedProduct('Produkt Eins');
    namedProduct('Produkt Zwei');
    namedProduct('Produkt Drei');

    $migration = include __DIR__.'/../../database/migrations/2026_12_21_100200_create_shop_channel_product_table.php';
    $migration->up();

    expect(ChannelProduct::query()->where('channel_key', 'b2c')->whereNull('price')->count())->toBe(3)
        ->and(ChannelProduct::query()->where('channel_key', 'b2b')->count())->toBe(0);
});

// @hlv assign_new_product_default
it('ordnet neue Produkte nur den konfigurierten Shops zu', function (): void {
    $none = namedProduct('Produkt Ohne');

    expect(ChannelProduct::query()->where('product_id', $none->id)->count())->toBe(0);
    $this->get('/alle-produkte')->assertDontSee('Produkt Ohne');
    $this->get('/b2b/shop/alle-produkte')->assertDontSee('Produkt Ohne');

    config(['moonshine-shop-channels.new_product_channels' => ['b2c', 'b2b']]);
    $both = namedProduct('Produkt Beide');

    expect(ChannelProduct::query()->where('product_id', $both->id)->orderBy('channel_key')->pluck('channel_key')->all())
        ->toBe(['b2b', 'b2c']);
});

// @hlv assign_queries_bounded
it('lädt Zuordnung und Preise im Katalog ohne Abfrage je Produkt', function (): void {
    $count = function (int $products): int {
        Product::query()->forceDelete();

        foreach (range(1, $products) as $i) {
            $product = namedProduct('Produkt '.$i);
            assignChannel($product, 'b2c');
            assignChannel($product, 'b2b', 900 + $i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/b2b/shop/alle-produkte')->assertOk()->assertSee('Produkt '.$products);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    expect($count(24))->toBe($count(6));
});
