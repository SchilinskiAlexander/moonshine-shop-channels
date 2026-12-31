<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\Pages;

use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;

/**
 * @extends IndexPage<ChannelResource>
 */
class ChannelIndexPage extends IndexPage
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
        return new ListOf(ActionButtonContract::class, [
            $this->getResourceOrFail()->getDetailButton(),
            ...ChannelFields::buttons(),
        ]);
    }
}
