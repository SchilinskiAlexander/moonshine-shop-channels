<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Catalog;

use Carbon\CarbonInterface;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Fester Kanalpreis aus der Zuordnung (ohne Angebot und Aktion); ohne
 * Kanalpreis entscheidet der umschlossene Resolver des Shops.
 */
final readonly class ChannelPriceResolver implements ProductPriceResolver
{
    public function __construct(private ProductPriceResolver $inner) {}

    public function price(Product $product, Channel $channel, ?CarbonInterface $at = null): int
    {
        return $this->fixed($product, $channel) ?? $this->inner->price($product, $channel, $at);
    }

    public function listPrice(Product $product, Channel $channel): int
    {
        return $this->fixed($product, $channel) ?? $this->inner->listPrice($product, $channel);
    }

    private function fixed(Product $product, Channel $channel): ?int
    {
        return ChannelAssignments::find($product, $channel->key)?->price;
    }
}
