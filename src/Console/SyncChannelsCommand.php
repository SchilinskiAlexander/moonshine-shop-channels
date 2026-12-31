<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Console;

use Illuminate\Console\Command;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelStatuses;

/**
 * Legt für neu konfigurierte Kanäle einen Eintrag als Entwurf an.
 */
final class SyncChannelsCommand extends Command
{
    protected $signature = 'shop-channels:sync';

    protected $description = 'Legt fehlende Shop-Kanäle als Entwurf an (bestehende bleiben unverändert)';

    public function handle(ChannelStatuses $statuses): int
    {
        $created = $statuses->sync();

        $this->info((string) __('moonshine-shop-channels::admin.synced', ['count' => $created]));

        return self::SUCCESS;
    }
}
