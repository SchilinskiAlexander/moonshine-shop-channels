<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Support;

use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use WeakMap;

/**
 * Status aller Kanäle, je Request mit einer Abfrage geladen. Eine Freigabe
 * wirkt damit ab dem nächsten Request. Kanäle ohne Zeile gelten als Entwurf.
 */
final class ChannelStatuses
{
    /** @var WeakMap<Request, array<string, ChannelStatus>> */
    private WeakMap $loaded;

    public function __construct()
    {
        $this->loaded = new WeakMap;
    }

    public function status(string $key): ChannelStatus
    {
        $request = app('request');

        if (! isset($this->loaded[$request])) {
            $statuses = [];

            foreach (ShopChannel::query()->get(['key', 'status']) as $row) {
                $statuses[$row->key] = $row->status;
            }

            $this->loaded[$request] = $statuses;
        }

        return $this->loaded[$request][$key] ?? ChannelStatus::Draft;
    }

    public function isLive(string $key): bool
    {
        return $this->status($key) === ChannelStatus::Live;
    }

    /**
     * Legt für alle konfigurierten Kanäle fehlende Zeilen als Entwurf an; ändert nie bestehende.
     *
     * @return int Anzahl neu angelegter Kanäle
     */
    public function sync(): int
    {
        $existing = ShopChannel::query()->pluck('key')->all();
        $created = 0;

        foreach (array_keys(app(ChannelRegistry::class)->all()) as $key) {
            if (! \in_array($key, $existing, true)) {
                ShopChannel::query()->create(['key' => $key, 'status' => ChannelStatus::Draft]);
                $created++;
            }
        }

        $this->loaded = new WeakMap;

        return $created;
    }
}
