<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Ein Kanal bietet nur zugeordnete Produkte an. Lädt die Zuordnungen vorab,
 * damit Verfügbarkeit und Kanalpreis keine Abfrage je Produkt kosten.
 */
final class AssignedChannelCatalog implements ChannelCatalog
{
    public function scope(Builder $query, Channel $channel): void
    {
        $products = $query->getModel()->getTable();

        $query
            ->whereExists(static function (QueryBuilder $exists) use ($products, $channel): void {
                $exists->selectRaw('1')
                    ->from('shop_channel_product')
                    ->whereColumn('shop_channel_product.product_id', $products.'.id')
                    ->where('shop_channel_product.channel_key', $channel->key);
            })
            ->afterQuery(static function (mixed $products): mixed {
                ChannelAssignments::prime(is_iterable($products) ? $products : []);

                return $products;
            });
    }

    public function isAvailable(Product $product, Channel $channel): bool
    {
        return $product->isPublished() && ChannelAssignments::find($product, $channel->key) !== null;
    }
}
