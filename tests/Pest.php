<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Models\ChannelProduct;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use SchilinskiAlexander\MoonShineShopChannels\Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Unit');

/**
 * MoonShine-Admin; Rolle 1 ist die Standardrolle aus den MoonShine-Migrationen.
 */
function admin(int $role = 1): MoonshineUser
{
    if (! MoonshineUserRole::query()->whereKey($role)->exists()) {
        MoonshineUserRole::query()->forceCreate(['id' => $role, 'name' => 'Rolle '.$role]);
    }

    return MoonshineUser::query()->forceCreate([
        'moonshine_user_role_id' => $role,
        'email' => 'admin'.$role.'-'.uniqid().'@example.test',
        'password' => bcrypt('geheim'),
        'name' => 'Admin '.$role,
    ]);
}

function setChannelStatus(string $key, ChannelStatus $status): void
{
    ShopChannel::query()->updateOrCreate(['key' => $key], ['status' => $status]);
}

function assignChannel(Product $product, string $key, ?int $price = null): void
{
    ChannelProduct::query()->updateOrCreate(['product_id' => $product->id, 'channel_key' => $key], ['price' => $price]);
}
