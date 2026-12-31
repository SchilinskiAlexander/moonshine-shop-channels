<?php

declare(strict_types=1);

it('lädt die Konfiguration des Pakets', function (): void {
    expect(config('moonshine-shop-channels'))->toBeArray();
});
