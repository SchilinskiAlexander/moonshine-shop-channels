# moonshine-shop-channels

[English](README.md) | **Deutsch** | [Русский](README.ru.md)

Freigabe und Katalog je Verkaufskanal für [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) (MoonShine v5, Laravel 13).

Die Kanäle selbst (Routen, Warenkorb, Preise netto/brutto) stellt moonshine-shop über `moonshine-shop.channels` bereit; dieses Paket ergänzt Freigabe, Vorschau und Produktzuordnung.

![moonshine-shop-channels: Bildschirmfoto 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop-channels/main/docs/images/shop-channels.png)

## Funktionen

- **Status je Kanal:** Entwurf → Vorschau → Live. Erlaubt sind Entwurf → Vorschau, Entwurf oder Vorschau → Live und Live → Vorschau (Freigabe zurücknehmen). Jeder Wechsel wird mit Admin und Zeitpunkt protokolliert.
- **Vor der Freigabe:** Besucher sehen „Bald verfügbar“ (HTTP 503, `Retry-After`, `X-Robots-Tag: noindex, nofollow`), auch auf Warenkorb-, Kassen- und Kontoseiten. Es werden keine Shopdaten geladen.
- **Vorschau:** Angemeldete MoonShine-Admins sehen den Shop mit Balken „Vorschau: … für Besucher nicht sichtbar“ und `noindex`. Parameter oder Cookies schalten die Vorschau nicht frei.
- **Admin „Shops“** (Menü Einstellungen): alle konfigurierten Kanäle mit Status und Adresse, „Vorschau öffnen“, „Auf Vorschau setzen“, „Freigeben“ und „Freigabe zurücknehmen“ (die letzten beiden mit Bestätigung), Protokoll in der Detailansicht. Kanäle werden in der Konfiguration angelegt, nicht im Admin.
- **Produkte je Kanal:** Tab „Shops“ im Produktformular mit „Im Shop …“ und optionalem „Preis …“ (netto oder brutto je nach Kanal). Ein eigener Preis gilt fest, ohne Angebot und Aktion. Die Produktliste zeigt die zugeordneten Shops.

## Installation

```bash
composer require schilinskialexander/moonshine-shop-channels
php artisan migrate
php artisan shop-channels:sync
```

Die Migration ordnet alle vorhandenen Produkte dem Standardkanal (erster Eintrag in `moonshine-shop.channels`) zu, damit der bisherige Shop unverändert bleibt. Alle Kanäle starten als **Entwurf**: Den bestehenden Shop nach dem Deployment im Admin unter „Shops“ freigeben.

`shop-channels:sync` legt fehlende Kanäle als Entwurf an und ändert bestehende nie. Das Öffnen von „Shops“ im Admin macht dasselbe.

## Konfiguration

`php artisan vendor:publish --tag=moonshine-shop-channels-config`

| Schlüssel | Standard | Bedeutung |
|---|---|---|
| `release_roles` | `null` | MoonShine-Rollen-IDs, die Status ändern dürfen; `null` = alle Admins |
| `retry_after` | `3600` | Sekunden für `Retry-After` auf „Bald verfügbar“ |
| `new_product_channels` | `[]` | Kanäle, in die neue Produkte automatisch kommen; leer = in keinen |

Das Paket hängt sich an jeden Kanal aus `moonshine-shop.channels` (Middleware `shop-channels.gate`, Banner-Partial `moonshine-shop-channels::preview-banner`). Die Seite „Bald verfügbar“ lässt sich über `--tag=moonshine-shop-channels-views` anpassen.

## Erweiterung

- Bindet `ChannelCatalog` (nur zugeordnete Produkte) und `ProductPriceResolver` (Kanalpreis vor dem Preis des Shops) aus moonshine-shop.
- Wer den Preis weiter anpassen will (z. B. Staffelpreise), umschließt `ProductPriceResolver` erneut.
- Die Formularfelder kommen über `ProductAdminExtension` aus moonshine-shop.

## Entwicklung

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Verwandte Pakete

| Paket | Zweck | Beziehung |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.de.md) | Shop: Katalog, Warenkorb, Kasse, Bestellungen, Kundenkonto | erforderlich |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.de.md) | Übersetzbare Felder, Slugs und Sprachpräfixe | erforderlich |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.de.md) | Geschäftskunden mit manueller Freigabe für den B2B-Kanal | baut auf diesem Paket auf |

Alle Pakete sind für MoonShine 5: [Übersicht auf Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Unterstützen

Wenn dir dieses Paket Zeit spart, kannst du dich über [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander) bedanken. Ich spare auf einen Segelkatamaran. ⛵

## Lizenz

MIT, siehe [LICENSE](LICENSE).
