<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Enums;

/**
 * Freigabestatus eines Kanals. Nur „live“ ist für Besucher erreichbar.
 */
enum ChannelStatus: string
{
    case Draft = 'draft';
    case Preview = 'preview';
    case Live = 'live';

    public function label(): string
    {
        return (string) __('moonshine-shop-channels::admin.status.'.$this->value);
    }

    /**
     * Farbe des Status-Badges im Admin.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Preview => 'warning',
            self::Live => 'success',
        };
    }
}
