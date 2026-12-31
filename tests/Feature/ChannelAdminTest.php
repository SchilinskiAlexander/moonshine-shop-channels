<?php

declare(strict_types=1);

use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelAction;
use SchilinskiAlexander\MoonShineShopChannels\Enums\ChannelStatus;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannel;
use SchilinskiAlexander\MoonShineShopChannels\Models\ShopChannelEvent;
use SchilinskiAlexander\MoonShineShopChannels\MoonShine\Resources\ChannelResource;

function channelAction(string $channel, string $action): string
{
    return route('shop-channels.action', ['channel' => $channel, 'action' => $action]);
}

// @hlv gate_transition_audit
it('protokolliert jede Aktion und setzt bei der Freigabe Zeitpunkt und Admin', function (): void {
    $admin = admin();

    foreach (['to_preview', 'release', 'withdraw'] as $action) {
        $this->actingAs($admin, 'moonshine')->postJson(channelAction('b2b', $action))->assertOk();
    }

    $channel = ShopChannel::query()->where('key', 'b2b')->sole();
    $events = ShopChannelEvent::query()->orderBy('id')->get();

    expect($channel->status)->toBe(ChannelStatus::Preview)
        ->and($channel->released_at)->not->toBeNull()
        ->and($channel->released_by)->toBe($admin->id)
        ->and($events->map(static fn (ShopChannelEvent $e): string => $e->from_status->value.'>'.$e->to_status->value)->all())
        ->toBe(['draft>preview', 'preview>live', 'live>preview'])
        ->and($events->pluck('moonshine_user_id')->unique()->all())->toBe([$admin->id])
        ->and($events->pluck('channel_key')->unique()->all())->toBe(['b2b']);
});

// @hlv INVALID_STATUS_TRANSITION
it('erlaubt genau die Übergänge des Statusmodells', function (ChannelStatus $from, ChannelAction $action, ?ChannelStatus $to): void {
    setChannelStatus('b2b', $from);

    $response = $this->actingAs(admin(), 'moonshine')->postJson(channelAction('b2b', $action->value));

    if ($to === null) {
        $response->assertStatus(422);
        expect(ShopChannel::query()->where('key', 'b2b')->value('status'))->toBe($from)
            ->and(ShopChannelEvent::query()->count())->toBe(0);

        return;
    }

    $response->assertOk();
    expect(ShopChannel::query()->where('key', 'b2b')->value('status'))->toBe($to)
        ->and(ShopChannelEvent::query()->count())->toBe(1);
})->with([
    'draft → Vorschau' => [ChannelStatus::Draft, ChannelAction::ToPreview, ChannelStatus::Preview],
    'draft → freigeben' => [ChannelStatus::Draft, ChannelAction::Release, ChannelStatus::Live],
    'draft → zurücknehmen' => [ChannelStatus::Draft, ChannelAction::Withdraw, null],
    'Vorschau → Vorschau' => [ChannelStatus::Preview, ChannelAction::ToPreview, null],
    'Vorschau → freigeben' => [ChannelStatus::Preview, ChannelAction::Release, ChannelStatus::Live],
    'Vorschau → zurücknehmen' => [ChannelStatus::Preview, ChannelAction::Withdraw, null],
    'live → Vorschau' => [ChannelStatus::Live, ChannelAction::ToPreview, null],
    'live → freigeben' => [ChannelStatus::Live, ChannelAction::Release, null],
    'live → zurücknehmen' => [ChannelStatus::Live, ChannelAction::Withdraw, ChannelStatus::Preview],
]);

// @hlv RELEASE_FORBIDDEN
it('lässt bei gesetzten Rollen nur diese freigeben, ohne Einschränkung alle Admins', function (): void {
    config(['moonshine-shop-channels.release_roles' => [1]]);
    $other = admin(2);

    $this->actingAs($other, 'moonshine')->postJson(channelAction('b2b', 'release'))->assertForbidden();
    expect(ShopChannel::query()->where('key', 'b2b')->value('status'))->not->toBe(ChannelStatus::Live)
        ->and(ShopChannelEvent::query()->count())->toBe(0);

    config(['moonshine-shop-channels.release_roles' => null]);

    $this->actingAs($other, 'moonshine')->postJson(channelAction('b2b', 'release'))->assertOk();
    expect(ShopChannel::query()->where('key', 'b2b')->value('status'))->toBe(ChannelStatus::Live);
});

// @hlv RELEASE_FORBIDDEN
it('verlangt eine Admin-Sitzung für Aktionen', function (): void {
    $this->postJson(channelAction('b2b', 'release'))->assertUnauthorized();

    expect(ShopChannelEvent::query()->count())->toBe(0);
});

// @hlv UNKNOWN_CHANNEL
it('lehnt Aktionen für nicht konfigurierte Kanäle ab', function (): void {
    setChannelStatus('alt', ChannelStatus::Preview);

    $this->actingAs(admin(), 'moonshine')->postJson(channelAction('alt', 'release'))->assertNotFound();
    $this->actingAs(admin(), 'moonshine')->postJson(channelAction('b2b', 'loeschen'))->assertNotFound();

    expect(ShopChannel::query()->where('key', 'alt')->value('status'))->toBe(ChannelStatus::Preview);
});

// @hlv gate_admin_resource
it('listet alle Kanäle mit Status und zeigt nur erlaubte Aktionen', function (): void {
    setChannelStatus('b2c', ChannelStatus::Live);
    $admin = admin();

    $html = (string) $this->actingAs($admin, 'moonshine')
        ->get(app(ChannelResource::class)->getIndexPageUrl())
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Onlineshop')
        ->toContain('Händlershop')
        ->toContain('http://localhost/b2b/shop/alle-produkte')
        ->toContain('Live')
        ->toContain('Entwurf')
        // Sync beim Öffnen: b2b als Entwurf angelegt.
        ->and(ShopChannel::query()->where('key', 'b2b')->value('status'))->toBe(ChannelStatus::Draft);

    $resource = app(ChannelResource::class);
    $b2c = ShopChannel::query()->where('key', 'b2c')->sole();
    $b2b = ShopChannel::query()->where('key', 'b2b')->sole();

    expect($resource->availableActions($b2c, $admin))->toBe([ChannelAction::Withdraw])
        ->and($resource->availableActions($b2b, $admin))->toBe([ChannelAction::ToPreview, ChannelAction::Release])
        ->and(ChannelAction::Release->needsConfirmation())->toBeTrue()
        ->and(ChannelAction::Withdraw->needsConfirmation())->toBeTrue()
        ->and(ChannelAction::ToPreview->needsConfirmation())->toBeFalse();

    config(['moonshine-shop-channels.release_roles' => [1]]);

    expect($resource->availableActions($b2b, admin(2)))->toBe([])
        ->and($resource->availableActions($b2b, $admin))->toBe([ChannelAction::ToPreview, ChannelAction::Release]);
});

/**
 * Formulare mit dieser Aktion als Ziel: asynchron (true) oder normal abgeschickt (false).
 *
 * @return list<bool>
 */
function actionFormsAsync(string $html, string $url): array
{
    preg_match_all('/<form\b[^>]*>/', $html, $forms);

    return array_values(array_map(
        static fn (string $form): bool => str_contains($form, 'x-on:submit.prevent="async('),
        array_filter($forms[0], static fn (string $form): bool => str_contains(html_entity_decode($form), $url)),
    ));
}

// @hlv gate_admin_resource
it('schickt bestätigte Aktionen asynchron ab statt JSON im Browser anzuzeigen', function (): void {
    setChannelStatus('b2b', ChannelStatus::Live);
    setChannelStatus('b2c', ChannelStatus::Preview);

    $html = (string) $this->actingAs(admin(), 'moonshine')
        ->get(app(ChannelResource::class)->getIndexPageUrl())->assertOk()->getContent();

    expect(actionFormsAsync($html, channelAction('b2c', 'release')))->toBe([true])
        ->and(actionFormsAsync($html, channelAction('b2b', 'withdraw')))->toBe([true]);
});
