<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShopChannels\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineShop\Contracts\ChannelCatalog;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductAdminExtension;
use SchilinskiAlexander\MoonShineShop\Contracts\ProductPriceResolver;
use SchilinskiAlexander\MoonShineShop\Support\DefaultProductPriceResolver;
use SchilinskiAlexander\MoonShineShopChannels\Catalog\AssignedChannelCatalog;
use SchilinskiAlexander\MoonShineShopChannels\Catalog\ChannelAssignments;
use SchilinskiAlexander\MoonShineShopChannels\Catalog\ChannelPriceResolver;
use SchilinskiAlexander\MoonShineShopChannels\Console\SyncChannelsCommand;
use SchilinskiAlexander\MoonShineShopChannels\Http\Middleware\ChannelGate;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Extensions\ProductChannelsExtension;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelReleaser;
use SchilinskiAlexander\MoonShineShopChannels\Support\ChannelStatuses;

final class ChannelsServiceProvider extends ServiceProvider
{
    public const string GATE = 'shop-channels.gate';

    public const string BANNER = 'moonshine-shop-channels::preview-banner';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-shop-channels.php', 'moonshine-shop-channels');

        $this->app->singleton(ChannelStatuses::class);
        $this->app->singleton(ChannelReleaser::class);

        // Katalog je Kanal und Kanalpreis; der Preis-Resolver des Shops bleibt die Grundlage.
        $this->app->singleton(ChannelCatalog::class, AssignedChannelCatalog::class);
        $this->app->singleton(ProductPriceResolver::class, static fn (): ProductPriceResolver => new ChannelPriceResolver(new DefaultProductPriceResolver));
        $this->app->tag([ProductChannelsExtension::class], ProductAdminExtension::TAG);

        // Vor dem Booten des Shops (Routen): Freigabe-Gate und Vorschau-Balken an jeden Kanal
        // hängen. Erst beim Booten, damit auch spät gesetzte Konfiguration erfasst wird.
        $this->app->booting(static function (): void {
            config(['moonshine-shop.channels' => self::withGate(config('moonshine-shop.channels'))]);
        });
    }

    /**
     * Kanal-Konfiguration mit Gate (Middleware) und Vorschau-Balken je Kanal;
     * ohne Konfiguration der Standardkanal des Shops.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function withGate(mixed $channels): array
    {
        $channels = \is_array($channels) ? $channels : ['default' => []];

        foreach ($channels as $key => $settings) {
            $settings = \is_array($settings) ? $settings : [];
            $middleware = array_values((array) ($settings['middleware'] ?? []));
            $banners = array_values((array) ($settings['banner_partials'] ?? []));

            $settings['middleware'] = \in_array(self::GATE, $middleware, true) ? $middleware : [self::GATE, ...$middleware];
            $settings['banner_partials'] = \in_array(self::BANNER, $banners, true) ? $banners : [self::BANNER, ...$banners];
            $channels[$key] = $settings;
        }

        return $channels;
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-shop-channels');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-shop-channels');
        $this->loadRoutesFrom(__DIR__.'/../../routes/admin.php');

        $this->app->make(Router::class)->aliasMiddleware(self::GATE, ChannelGate::class);
        ChannelAssignments::register();

        $core->resources([ChannelResource::class]);

        if ($this->app->runningInConsole()) {
            $this->commands([SyncChannelsCommand::class]);

            $this->publishes([
                __DIR__.'/../../config/moonshine-shop-channels.php' => config_path('moonshine-shop-channels.php'),
            ], 'moonshine-shop-channels-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-shop-channels'),
            ], 'moonshine-shop-channels-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-shop-channels'),
            ], 'moonshine-shop-channels-views');
        }
    }
}
