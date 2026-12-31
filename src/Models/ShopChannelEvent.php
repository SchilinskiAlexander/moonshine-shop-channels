<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MoonShine\Laravel\Models\MoonshineUser;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;

/**
 * Protokoll: Statuswechsel eines Kanals mit Admin und Zeitpunkt.
 *
 * @property int $id
 * @property string $channel_key
 * @property ChannelStatus $from_status
 * @property ChannelStatus $to_status
 * @property int|null $moonshine_user_id
 * @property Carbon $created_at
 */
class ShopChannelEvent extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'shop_channel_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'from_status' => ChannelStatus::class,
            'to_status' => ChannelStatus::class,
            'moonshine_user_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<MoonshineUser, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(MoonshineUser::class, 'moonshine_user_id');
    }
}
