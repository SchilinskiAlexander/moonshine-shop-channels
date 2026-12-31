{{-- Balken oben im Shop-Layout, solange der Kanal nicht live ist (nur Admins sehen die Seite dann). --}}
@php($previewStatus = app(\SchilinskiAlexander\MoonShineShopChannels\Support\ChannelStatuses::class)->status($channel->key))
@if ($previewStatus !== \SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus::Live)
    <style nonce="{{ shop_csp_nonce() }}">.shop-channels-preview { background: #fef3c7; color: #78350f; padding: .5rem 1rem; text-align: center; font-size: .875rem; font-weight: 600; }</style>
    <div data-shop-channels-preview role="status" class="shop-channels-preview">
        {{ __('moonshine-shop-channels::shop.preview_banner', ['shop' => $channel->label, 'status' => $previewStatus->label()]) }}
    </div>
@endif
