<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;
use SchilinskiAlexander\MoonShineShop\Models\Product;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;

beforeEach(function (): void {
    $this->product = Product::factory()->create(['name' => ['de' => 'Tasse Anker'], 'slug' => ['de' => 'tasse-anker'], 'price' => 1000]);
    assignChannel($this->product, 'b2c');
    assignChannel($this->product, 'b2b');
});

/**
 * Abfragen während eines Requests (SQL-Texte).
 *
 * @return list<string>
 */
function queriesDuring(Closure $request): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();
    $queries = array_map(static fn (array $query): string => (string) $query['query'], DB::getQueryLog());
    DB::disableQueryLog();

    return $queries;
}

// @hlv gate_live_public
it('zeigt einen freigegebenen Shop allen ohne Vorschau-Balken', function (): void {
    setChannelStatus('b2c', ChannelStatus::Live);

    $this->get('/alle-produkte')
        ->assertOk()
        ->assertSee('Tasse Anker')
        ->assertDontSee('data-shop-channels-preview', false)
        ->assertHeaderMissing('X-Robots-Tag');
});

// @hlv gate_coming_soon
it('zeigt Besuchern vor der Freigabe „Bald verfügbar“ ohne Shopdaten zu laden', function (ChannelStatus $status): void {
    setChannelStatus('b2b', $status);

    $queries = queriesDuring(function (): void {
        $this->get('/b2b/shop/alle-produkte')
            ->assertStatus(503)
            ->assertViewIs('moonshine-shop-channels::coming-soon')
            ->assertSee('Händlershop')
            ->assertHeader('Retry-After', '3600')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    });

    expect(implode("\n", $queries))->not->toContain('shop_products');

    $this->post('/b2b/shop/warenkorb', ['product_id' => $this->product->id])->assertStatus(503);
    expect(DB::table('shop_carts')->count())->toBe(0);
})->with([ChannelStatus::Draft, ChannelStatus::Preview]);

// @hlv CHANNEL_NOT_RELEASED
it('sperrt vor der Freigabe auch die Kontoseiten', function (): void {
    setChannelStatus('b2b', ChannelStatus::Preview);

    $this->get('/b2b/shop/mein-konto/anmelden')->assertStatus(503);
    $this->get('/b2b/shop/mein-konto/registrieren')->assertStatus(503);
    $this->post('/b2b/shop/mein-konto/anmelden', ['email' => 'x@example.test', 'password' => 'x'])->assertStatus(503);
});

// @hlv gate_admin_preview
it('zeigt angemeldeten Admins die Vorschau mit Balken und noindex', function (): void {
    setChannelStatus('b2b', ChannelStatus::Preview);

    $this->actingAs(admin(), 'moonshine')
        ->get('/b2b/shop/alle-produkte')
        ->assertOk()
        ->assertSee('Tasse Anker')
        ->assertSee('data-shop-channels-preview', false)
        ->assertSee('Vorschau: Händlershop (Vorschau)')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

// @hlv gate_admin_preview
it('schaltet die Vorschau nicht über Parameter oder Kundenkonto frei', function (): void {
    setChannelStatus('b2b', ChannelStatus::Preview);

    $this->get('/b2b/shop/alle-produkte?preview=1')->assertStatus(503);
    $this->withCookie('preview', '1')->get('/b2b/shop/alle-produkte')->assertStatus(503);
});

// @hlv gate_status_default
it('behandelt Kanäle ohne Zeile als Entwurf und legt beim Sync nur fehlende an', function (): void {
    expect(ShopChannel::query()->count())->toBe(0);
    $this->get('/alle-produkte')->assertStatus(503);

    setChannelStatus('b2c', ChannelStatus::Live);

    $this->artisan('shop-channels:sync')->assertSuccessful();
    $this->artisan('shop-channels:sync')->assertSuccessful();

    expect(ShopChannel::query()->orderBy('key')->pluck('status', 'key')->map(static fn (ChannelStatus $s): string => $s->value)->all())
        ->toBe(['b2b' => 'draft', 'b2c' => 'live']);
});

// @hlv gate_status_cached_per_request
it('liest den Status einmal je Request und sieht Änderungen im nächsten', function (): void {
    setChannelStatus('b2b', ChannelStatus::Live);

    $queries = queriesDuring(fn () => $this->get('/b2b/shop/alle-produkte')->assertOk());
    $statusQueries = array_filter($queries, static fn (string $sql): bool => str_contains($sql, 'shop_channels'));

    expect($statusQueries)->toHaveCount(1);

    setChannelStatus('b2b', ChannelStatus::Preview);

    $this->get('/b2b/shop/alle-produkte')->assertStatus(503);
});

it('lässt Admin-Bereich und Kasse ohne Kanal unberührt', function (): void {
    $this->get('/admin/login')->assertOk();
});

// @hlv gate_coming_soon
it('gibt „Bald verfügbar“ und den Vorschau-Balken mit der CSP-Nonce der App aus', function (): void {
    Vite::useCspNonce('test-nonce');
    setChannelStatus('b2b', ChannelStatus::Preview);

    $comingSoon = (string) $this->get('/b2b/shop/alle-produkte')->assertStatus(503)->getContent();
    $preview = (string) $this->actingAs(admin(), 'moonshine')->get('/b2b/shop/alle-produkte')->assertOk()->getContent();

    foreach ([$comingSoon, $preview] as $html) {
        preg_match_all('/<(style|script)\b[^>]*>/', $html, $tags);

        expect($tags[0])->not->toBeEmpty()
            ->each->toContain('nonce="test-nonce"')
            ->and($html)->not->toMatch('/<[a-z]+[^>]*\sstyle="/');
    }
});
