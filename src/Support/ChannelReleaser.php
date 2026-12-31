<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelAction;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Exceptions\ChannelActionException;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;

/**
 * Statuswechsel eines Kanals: Berechtigung, erlaubter Übergang, Protokoll und
 * bei Freigabe Zeitpunkt und Admin, alles in einer Transaktion.
 */
final class ChannelReleaser
{
    /**
     * Darf der Admin Statuswechsel auslösen? `release_roles` null = jeder angemeldete Admin.
     */
    public static function mayAct(?Authenticatable $admin): bool
    {
        if ($admin === null) {
            return false;
        }

        $roles = config('moonshine-shop-channels.release_roles');

        if ($roles === null) {
            return true;
        }

        $role = $admin instanceof Model ? $admin->getAttribute('moonshine_user_role_id') : null;

        return \in_array((int) $role, array_map('intval', (array) $roles), true);
    }

    /**
     * @throws ChannelActionException
     */
    public function apply(string $key, ChannelAction $action, ?Authenticatable $admin): ShopChannel
    {
        $channel = app(ChannelRegistry::class)->find($key) ?? throw ChannelActionException::unknownChannel($key);

        if (! self::mayAct($admin)) {
            throw ChannelActionException::forbidden();
        }

        $adminId = is_numeric($admin?->getAuthIdentifier()) ? (int) $admin->getAuthIdentifier() : null;

        return DB::transaction(static function () use ($key, $action, $adminId, $channel): ShopChannel {
            ShopChannel::query()->firstOrCreate(['key' => $key], ['status' => ChannelStatus::Draft]);

            /** @var ShopChannel $row */
            $row = ShopChannel::query()->where('key', $key)->lockForUpdate()->sole();
            $from = $row->status;

            if (! $action->allowedFrom($from)) {
                throw ChannelActionException::invalidTransition($channel->label, $from->label());
            }

            $to = $action->target();
            $row->status = $to;

            if ($to === ChannelStatus::Live) {
                $row->released_at = now();
                $row->released_by = $adminId;
            }

            $row->save();
            $row->events()->create(['from_status' => $from, 'to_status' => $to, 'moonshine_user_id' => $adminId]);

            return $row;
        });
    }
}
