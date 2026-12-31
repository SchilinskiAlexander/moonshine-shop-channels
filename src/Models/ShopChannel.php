<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use MoonShine\Laravel\Models\MoonshineUser;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;

/**
 * Freigabestatus eines Kanals aus `moonshine-shop.channels`.
 *
 * @property int $id
 * @property string $key
 * @property ChannelStatus $status
 * @property Carbon|null $released_at
 * @property int|null $released_by
 */
class ShopChannel extends Model
{
    protected $table = 'shop_channels';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ChannelStatus::class,
            'released_at' => 'datetime',
            'released_by' => 'integer',
        ];
    }

    /**
     * @return HasMany<ShopChannelEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ShopChannelEvent::class, 'channel_key', 'key')->latest('id');
    }

    /**
     * @return BelongsTo<MoonshineUser, $this>
     */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(MoonshineUser::class, 'released_by');
    }

    /**
     * Konfigurierter Kanal; null, wenn er aus der Konfiguration entfernt wurde.
     */
    public function channel(): ?Channel
    {
        return app(ChannelRegistry::class)->find($this->key);
    }
}
