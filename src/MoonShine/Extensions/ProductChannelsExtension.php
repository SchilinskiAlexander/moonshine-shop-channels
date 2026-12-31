<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\MoonShine\Extensions;

use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Tabs\Tab;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use SchilinskiAlexander\MoonShineShop\Channels\Channel;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductAdminExtension;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShop\MoonShine\Fields\Money;
use SchilinskiAlexander\MoonShineShopChannels\Catalog\ChannelAssignments;
use SchilinskiAlexander\MoonShineShopChannels\Models\ChannelProduct;

/**
 * Tab „Shops“ im Produktformular: je Kanal „Im Shop …“ und „Preis …“; Spalte
 * „Shops“ in der Produktliste. Formularfelder: `shop_channels[{key}][assigned|price]`.
 */
final class ProductChannelsExtension implements ProductAdminExtension
{
    private const string INPUT = 'shop_channels';

    public function __construct(private readonly ChannelRegistry $channels) {}

    public function with(): array
    {
        return [ChannelAssignments::RELATION];
    }

    public function indexFields(): array
    {
        return [
            Text::make(self::t('shops'), ChannelAssignments::RELATION, fn (Product $product): string => $this->labels($product)),
        ];
    }

    public function formTabs(): array
    {
        $rows = [];

        foreach ($this->channels->all() as $channel) {
            $rows[] = Grid::make([
                Column::make([$this->assignedField($channel)])->columnSpan(6),
                Column::make([$this->priceField($channel)])->columnSpan(6),
            ]);
        }

        return [Tab::make(self::t('shops'), $rows)->icon('building-storefront')];
    }

    public function rules(DataWrapperContract $item): array
    {
        $keys = array_keys($this->channels->all());
        $rules = [self::INPUT => ['sometimes', 'array:'.implode(',', $keys)]];

        foreach ($keys as $key) {
            $rules[self::INPUT.'.'.$key] = ['array:assigned,price'];
            $rules[self::INPUT.'.'.$key.'.assigned'] = ['sometimes', 'boolean'];
            $rules[self::INPUT.'.'.$key.'.price'] = ['nullable', 'numeric', 'min:0', 'prohibited_unless:'.self::INPUT.'.'.$key.'.assigned,1,true'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            self::INPUT.'.array' => self::t('unknown_channel'),
            self::INPUT.'.*.price.min' => self::t('price_negative'),
            self::INPUT.'.*.price.numeric' => self::t('price_invalid'),
            self::INPUT.'.*.price.prohibited_unless' => self::t('price_unassigned'),
        ];
    }

    private function assignedField(Channel $channel): Switcher
    {
        return Switcher::make(self::t('in_shop', ['shop' => $channel->label]), self::INPUT.'.'.$channel->key.'.assigned')
            ->changeFill(static fn (mixed $product): bool => $product instanceof Product && $product->exists
                ? ChannelAssignments::find($product, $channel->key) !== null
                : \in_array($channel->key, (array) config('moonshine-shop-channels.new_product_channels', []), true))
            ->onApply(static fn (mixed $item): mixed => $item)
            // Erst nach dem Speichern des Produkts (neue Produkte haben vorher keine ID).
            ->onAfterApply(static function (mixed $product) use ($channel): mixed {
                if ($product instanceof Product) {
                    self::save($product, $channel);
                }

                return $product;
            });
    }

    private function priceField(Channel $channel): Money
    {
        return Money::make(self::t('price', ['shop' => $channel->label]), self::INPUT.'.'.$channel->key.'.price')
            ->nullable()
            ->hint(self::t($channel->pricesIncludeTax ? 'price_hint_gross' : 'price_hint_net'))
            ->changeFill(static fn (mixed $product): ?int => $product instanceof Product
                ? ChannelAssignments::find($product, $channel->key)?->price
                : null)
            ->onApply(static fn (mixed $item): mixed => $item);
    }

    /**
     * Schreibt genau eine Zeile, wenn zugeordnet, und löscht sie sonst.
     */
    private static function save(Product $product, Channel $channel): void
    {
        $input = request()->input(self::INPUT.'.'.$channel->key);

        if (! \is_array($input) || ! \array_key_exists('assigned', $input)) {
            return;
        }

        $match = ['product_id' => $product->id, 'channel_key' => $channel->key];

        if (! filter_var($input['assigned'], FILTER_VALIDATE_BOOLEAN)) {
            ChannelProduct::query()->where($match)->delete();
        } else {
            $price = $input['price'] ?? null;

            ChannelProduct::query()->updateOrCreate($match, [
                'price' => $price === null || $price === '' ? null : (int) round((float) str_replace(',', '.', (string) $price) * 100),
            ]);
        }

        $product->unsetRelation(ChannelAssignments::RELATION);
    }

    /**
     * Namen der zugeordneten Kanäle in der Reihenfolge der Konfiguration.
     */
    private function labels(Product $product): string
    {
        $assigned = ChannelAssignments::of($product)->pluck('channel_key')->all();

        return implode(', ', array_map(
            static fn (Channel $channel): string => $channel->label,
            array_filter($this->channels->all(), static fn (Channel $channel): bool => \in_array($channel->key, $assigned, true)),
        ));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function t(string $key, array $replace = []): string
    {
        return (string) __('moonshine-shop-channels::admin.product.'.$key, $replace);
    }
}
