<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use MoonShine\Laravel\Http\Middleware\Authenticate;
use SchilinskiAlexander\MoonShineShopChannels\Http\Controllers\ChannelActionController;

// Statuswechsel aus der Admin-Ressource „Shops“, nur mit MoonShine-Sitzung.
Route::middleware(['web', Authenticate::class])
    ->post(trim((string) config('moonshine.prefix', 'admin'), '/').'/shop-kanaele/{channel}/{action}', ChannelActionController::class)
    ->where(['channel' => '[a-z][a-z0-9_]{0,31}', 'action' => '[a-z_]+'])
    ->name('shop-channels.action');
