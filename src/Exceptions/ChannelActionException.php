<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Exceptions;

use RuntimeException;

/**
 * Abgelehnte Aktion im Admin; `status` ist der HTTP-Status der Antwort.
 */
final class ChannelActionException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason, public readonly int $status)
    {
        parent::__construct($message);
    }

    public static function unknownChannel(string $key): self
    {
        return new self((string) __('moonshine-shop-channels::admin.errors.unknown_channel', ['channel' => $key]), 'UNKNOWN_CHANNEL', 404);
    }

    public static function forbidden(): self
    {
        return new self((string) __('moonshine-shop-channels::admin.errors.forbidden'), 'RELEASE_FORBIDDEN', 403);
    }

    public static function invalidTransition(string $label, string $status): self
    {
        return new self((string) __('moonshine-shop-channels::admin.errors.invalid_transition', ['channel' => $label, 'status' => $status]), 'INVALID_STATUS_TRANSITION', 422);
    }
}
