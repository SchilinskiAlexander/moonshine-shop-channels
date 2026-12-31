<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Http\Controllers;

use Illuminate\Http\Request;
use MoonShine\Crud\JsonResponse;
use MoonShine\Support\Enums\ToastType;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelAction;
use SchilinskiAlexander\MoonShineShopChannels\Exceptions\ChannelActionException;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelReleaser;

/**
 * Knöpfe der Admin-Ressource „Shops“: Vorschau, Freigeben, Zurücknehmen.
 */
final class ChannelActionController
{
    public function __invoke(Request $request, ChannelReleaser $releaser, string $channel, string $action): JsonResponse
    {
        $action = ChannelAction::tryFrom($action);

        try {
            if ($action === null) {
                throw ChannelActionException::unknownChannel($channel);
            }

            $row = $releaser->apply($channel, $action, $request->user('moonshine'));
        } catch (ChannelActionException $e) {
            return (new JsonResponse)
                ->toast($e->getMessage(), ToastType::ERROR)
                ->setStatusCode($e->status);
        }

        return (new JsonResponse)
            ->toast((string) __('moonshine-shop-channels::admin.done.'.$action->value, [
                'channel' => $row->channel()->label ?? $channel,
            ]), ToastType::SUCCESS)
            ->redirect(app(ChannelResource::class)->getIndexPageUrl());
    }
}
