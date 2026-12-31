<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelContext;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelStatuses;
use Symfony\Component\HttpFoundation\Response;

/**
 * Freigabe je Kanal (Alias `shop-channels.gate`): Besucher sehen vor der
 * Freigabe „Bald verfügbar“ (503), angemeldete Admins die Vorschau. Antwortet
 * vor dem Controller, es werden also keine Shopdaten geladen.
 */
final class ChannelGate
{
    private const string NOINDEX = 'noindex, nofollow';

    public function __construct(
        private readonly ChannelContext $context,
        private readonly ChannelStatuses $statuses,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $channel = $this->context->current();
        $status = $this->statuses->status($channel->key);

        if ($status->value === 'live') {
            return $next($request);
        }

        // Vorschau nur mit gültiger MoonShine-Sitzung, nie über Parameter oder Cookies.
        if (auth('moonshine')->check()) {
            $response = $next($request);
            $response->headers->set('X-Robots-Tag', self::NOINDEX);

            return $response;
        }

        return response()
            ->view('moonshine-shop-channels::coming-soon', ['channel' => $channel], 503)
            ->header('Retry-After', (string) (int) config('moonshine-shop-channels.retry_after', 3600))
            ->header('X-Robots-Tag', self::NOINDEX);
    }
}
