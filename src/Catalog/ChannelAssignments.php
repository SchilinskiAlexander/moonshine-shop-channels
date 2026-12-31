<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Catalog;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShopChannels\Models\ChannelProduct;

/**
 * Zuordnungen eines Produkts, gehalten in der Beziehung `channelAssignments`,
 * die das Paket am Produkt registriert (für das Vorabladen im Admin). Einmal
 * geladen, kostet jede weitere Abfrage nichts; Kataloge laden sie für die ganze
 * Ergebnisliste mit einer Abfrage (prime).
 */
final class ChannelAssignments
{
    public const string RELATION = 'channelAssignments';

    public static function register(): void
    {
        Product::resolveRelationUsing(
            self::RELATION,
            static fn (Product $product): HasMany => $product->hasMany(ChannelProduct::class, 'product_id'),
        );

        // Neue Produkte in die konfigurierten Kanäle (Standard: keine).
        Product::created(static function (Product $product): void {
            $registry = app(ChannelRegistry::class);

            foreach ((array) config('moonshine-shop-channels.new_product_channels', []) as $key) {
                if (\is_string($key) && $registry->find($key) !== null) {
                    ChannelProduct::query()->firstOrCreate(['product_id' => $product->id, 'channel_key' => $key]);
                }
            }
        });
    }

    /**
     * Lädt die Zuordnungen aller Produkte ohne geladene Zuordnung mit einer Abfrage.
     *
     * @param  iterable<mixed>  $products
     */
    public static function prime(iterable $products): void
    {
        $missing = [];

        foreach ($products as $product) {
            if ($product instanceof Product && $product->exists && ! $product->relationLoaded(self::RELATION)) {
                $missing[$product->id][] = $product;
            }
        }

        if ($missing === []) {
            return;
        }

        $rows = ChannelProduct::query()->whereIn('product_id', array_keys($missing))->get()->groupBy('product_id');

        foreach ($missing as $id => $instances) {
            foreach ($instances as $product) {
                $product->setRelation(self::RELATION, $rows->get($id) ?? new Collection);
            }
        }
    }

    /**
     * @return Collection<int, ChannelProduct>
     */
    public static function of(Product $product): Collection
    {
        if (! $product->exists) {
            return new Collection;
        }

        self::prime([$product]);
        $assignments = $product->getRelation(self::RELATION);

        return $assignments instanceof Collection ? $assignments : new Collection;
    }

    public static function find(Product $product, string $channel): ?ChannelProduct
    {
        $row = self::of($product)->firstWhere('channel_key', $channel);

        return $row instanceof ChannelProduct ? $row : null;
    }
}
