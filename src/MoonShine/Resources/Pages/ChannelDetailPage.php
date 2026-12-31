<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Table\TableBuilder;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannelEvent;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;

/**
 * Detailansicht mit Protokoll aller Statuswechsel.
 *
 * @extends DetailPage<ChannelResource>
 */
class ChannelDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return ChannelFields::fields();
    }

    /**
     * @return ListOf<ActionButtonContract>
     */
    protected function buttons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, ChannelFields::buttons());
    }

    /**
     * @return list<ComponentContract>
     */
    protected function bottomLayer(): array
    {
        $channel = $this->getResourceOrFail()->getItem();
        $t = static fn (string $key): string => (string) __('moonshine-shop-channels::admin.fields.'.$key);

        if (! $channel instanceof ShopChannel) {
            return parent::bottomLayer();
        }

        return [
            ...parent::bottomLayer(),
            Box::make([
                Heading::make($t('events'), 3),
                TableBuilder::make()
                    ->fields([
                        Date::make($t('created_at'), 'created_at')->format('d.m.Y H:i'),
                        Text::make($t('from_status'), 'from_status', static fn (ShopChannelEvent $event): string => $event->from_status->label()),
                        Text::make($t('to_status'), 'to_status', static fn (ShopChannelEvent $event): string => $event->to_status->label()),
                        Text::make($t('admin'), 'moonshine_user_id', static fn (ShopChannelEvent $event): string => (string) ($event->admin->name ?? '—')),
                    ])
                    ->items($channel->events()->with('admin')->get())
                    ->simple(),
            ]),
        ];
    }
}
