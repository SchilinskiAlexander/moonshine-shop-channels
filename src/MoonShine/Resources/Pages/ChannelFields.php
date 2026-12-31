<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelAction;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;

/**
 * Gemeinsame Felder und Knöpfe von Liste und Detailansicht.
 */
final class ChannelFields
{
    /**
     * @return list<FieldContract>
     */
    public static function fields(): array
    {
        $t = static fn (string $key): string => (string) __('moonshine-shop-channels::admin.fields.'.$key);

        return [
            Text::make($t('label'), 'key', static fn (ShopChannel $channel): string => ChannelResource::label($channel)),
            Text::make($t('url'), 'key', static fn (ShopChannel $channel): string => ChannelResource::storefrontUrl($channel) ?? '—'),
            Text::make($t('status'), 'status', static fn (ShopChannel $channel): string => $channel->status->label())
                ->badge(static fn (mixed $value, Text $field): string => $field->getData()?->getOriginal() instanceof ShopChannel
                    ? $field->getData()->getOriginal()->status->color()
                    : 'gray'),
            Date::make($t('released_at'), 'released_at')->format('d.m.Y H:i'),
            Text::make($t('released_by'), 'released_by', static fn (ShopChannel $channel): string => (string) ($channel->releasedBy->name ?? '—')),
        ];
    }

    /**
     * „Vorschau öffnen“ und die erlaubten Statuswechsel.
     *
     * @return list<ActionButtonContract>
     */
    public static function buttons(): array
    {
        $t = static fn (string $key, array $replace = []): string => (string) __('moonshine-shop-channels::admin.'.$key, $replace);
        $buttons = [
            ActionButton::make($t('actions.open_preview'), static fn (mixed $channel): string => $channel instanceof ShopChannel ? (string) ChannelResource::storefrontUrl($channel) : '#')
                ->icon('eye')
                ->blank()
                ->canSee(static fn (mixed $channel): bool => $channel instanceof ShopChannel && ChannelResource::storefrontUrl($channel) !== null),
        ];

        foreach (ChannelAction::cases() as $action) {
            $button = ActionButton::make($action->label(), static fn (mixed $channel): string => $channel instanceof ShopChannel
                ? route('shop-channels.action', ['channel' => $channel->key, 'action' => $action->value])
                : '#')
                ->canSee(static fn (mixed $channel): bool => $channel instanceof ShopChannel
                    && \in_array($action, app(ChannelResource::class)->availableActions($channel, auth('moonshine')->user()), true));

            $button = match ($action) {
                ChannelAction::Release => $button->success()->icon('rocket-launch'),
                ChannelAction::Withdraw => $button->error()->icon('arrow-uturn-left'),
                ChannelAction::ToPreview => $button->warning()->icon('eye'),
            };

            $buttons[] = $action->needsConfirmation()
                ? $button->async(HttpMethod::POST)->withConfirm(
                    title: static fn (mixed $channel): string => $t('confirm.'.$action->value.'_title', [
                        'channel' => $channel instanceof ShopChannel ? ChannelResource::label($channel) : '',
                    ]),
                    content: $t('confirm.'.$action->value.'_text'),
                    button: $action->label(),
                    method: HttpMethod::POST,
                )
                : $button->async(HttpMethod::POST);
        }

        return $buttons;
    }
}
