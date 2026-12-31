<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Enums;

/**
 * Aktionen im Admin. Erlaubt: Entwurf → Vorschau, Entwurf → live,
 * Vorschau → live, live → Vorschau.
 */
enum ChannelAction: string
{
    case ToPreview = 'to_preview';
    case Release = 'release';
    case Withdraw = 'withdraw';

    public function target(): ChannelStatus
    {
        return match ($this) {
            self::ToPreview, self::Withdraw => ChannelStatus::Preview,
            self::Release => ChannelStatus::Live,
        };
    }

    public function allowedFrom(ChannelStatus $status): bool
    {
        return match ($this) {
            self::ToPreview => $status === ChannelStatus::Draft,
            self::Release => $status !== ChannelStatus::Live,
            self::Withdraw => $status === ChannelStatus::Live,
        };
    }

    /**
     * Freigeben und Zurücknehmen fragen vorher nach.
     */
    public function needsConfirmation(): bool
    {
        return $this !== self::ToPreview;
    }

    public function label(): string
    {
        return (string) __('moonshine-shop-channels::admin.actions.'.$this->value);
    }
}
