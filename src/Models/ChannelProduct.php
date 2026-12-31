<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SchilinskiAlexander\MoonShineShop\Models\Product;

/**
 * Produkt in einem Kanal; `price` null = Preis des Produkts.
 *
 * @property int $id
 * @property string $channel_key
 * @property int $product_id
 * @property int|null $price
 */
class ChannelProduct extends Model
{
    protected $table = 'shop_channel_product';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'price' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
