<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\MenuManager\Attributes\Group;
use MoonShine\MenuManager\Attributes\Order;
use MoonShine\Support\Attributes\Icon;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelUrl;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelAction;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\Pages\ChannelDetailPage;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\Pages\ChannelIndexPage;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelReleaser;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelStatuses;

/**
 * „Shops“: Freigabestatus aller Kanäle, Vorschau, Freigeben und Zurücknehmen.
 * Kanäle kommen aus der Konfiguration; anlegen und löschen gibt es hier nicht.
 *
 * @extends ModelResource<ShopChannel, ChannelIndexPage, null, ChannelDetailPage>
 */
#[Icon('building-storefront')]
#[Group('moonshine-shop::admin.menu.settings', 'cog-6-tooth', translatable: true)]
#[Order(85)]
class ChannelResource extends ModelResource
{
    protected string $model = ShopChannel::class;

    protected string $column = 'key';

    public function getTitle(): string
    {
        return (string) __('moonshine-shop-channels::admin.resource');
    }

    /**
     * Neue Kanäle aus der Konfiguration erscheinen beim Öffnen als Entwurf.
     */
    protected function onLoad(): void
    {
        app(ChannelStatuses::class)->sync();
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::VIEW]);
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->whereIn('key', array_keys(app(ChannelRegistry::class)->all()));
    }

    protected function pages(): array
    {
        return [
            ChannelIndexPage::class,
            ChannelDetailPage::class,
        ];
    }

    /**
     * Aktionen, die der Admin für den Kanal jetzt auslösen darf.
     *
     * @return list<ChannelAction>
     */
    public function availableActions(ShopChannel $channel, ?Authenticatable $admin): array
    {
        if (! ChannelReleaser::mayAct($admin) || $channel->channel() === null) {
            return [];
        }

        return array_values(array_filter(
            ChannelAction::cases(),
            static fn (ChannelAction $action): bool => $action->allowedFrom($channel->status),
        ));
    }

    public static function label(ShopChannel $channel): string
    {
        return $channel->channel()->label ?? $channel->key.' ('.__('moonshine-shop-channels::admin.fields.not_configured').')';
    }

    /**
     * Startseite des Kanals (Katalog).
     */
    public static function storefrontUrl(ShopChannel $channel): ?string
    {
        $configured = $channel->channel();

        return $configured !== null && ChannelUrl::has('index', $configured) ? ChannelUrl::route('index', [], true, $configured) : null;
    }
}
