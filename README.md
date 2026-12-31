# moonshine-shop-channels

**English** | [Deutsch](README.de.md) | [Русский](README.ru.md)

Release and catalog per sales channel for [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) (MoonShine v5, Laravel 13).

The channels themselves (routes, cart, net/gross prices) are provided by moonshine-shop via `moonshine-shop.channels`; this package adds release, preview and product assignment.

![moonshine-shop-channels: Screenshot 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop-channels/main/docs/images/shop-channels.png)

## Features

- **Status per channel:** Draft → Preview → Live. Allowed are Draft → Preview, Draft or Preview → Live and Live → Preview (withdrawing the release). Every change is logged with admin and time.
- **Before the release:** visitors see “Coming soon” (HTTP 503, `Retry-After`, `X-Robots-Tag: noindex, nofollow`), also on cart, checkout and account pages. No shop data is loaded.
- **Preview:** logged-in MoonShine admins see the shop with a “Preview: …, not visible to visitors” bar and `noindex`. Parameters or cookies do not unlock the preview.
- **“Shops” admin** (Shop settings menu): all configured channels with status and address, “Open preview”, “Set to preview”, “Release” and “Withdraw release” (the last two with confirmation), log in the detail view. Channels are created in the configuration, not in the admin.
- **Products per channel:** “Shops” tab in the product form with “In shop …” and an optional “Price …” (net or gross depending on the channel). A custom price is fixed, without sale price and promotion. The product list shows the assigned shops.

## Installation

```bash
composer require schilinskialexander/moonshine-shop-channels
php artisan migrate
php artisan shop-channels:sync
```

The migration assigns all existing products to the default channel (first entry in `moonshine-shop.channels`), so the existing shop stays unchanged. All channels start as **Draft**: after deployment, release the existing shop in the admin under “Shops”.

`shop-channels:sync` creates missing channels as Draft and never changes existing ones. Opening “Shops” in the admin does the same.

## Configuration

`php artisan vendor:publish --tag=moonshine-shop-channels-config`

| Key | Default | Meaning |
|---|---|---|
| `release_roles` | `null` | MoonShine role IDs allowed to change the status; `null` = all admins |
| `retry_after` | `3600` | Seconds for `Retry-After` on “Coming soon” |
| `new_product_channels` | `[]` | Channels new products are added to automatically; empty = none |

The package attaches itself to every channel in `moonshine-shop.channels` (middleware `shop-channels.gate`, banner partial `moonshine-shop-channels::preview-banner`). The “Coming soon” page can be customised via `--tag=moonshine-shop-channels-views`.

## Extension

- Binds `ChannelCatalog` (assigned products only) and `ProductPriceResolver` (channel price before the shop's price) from moonshine-shop.
- To adjust the price further (e.g. tier prices), wrap `ProductPriceResolver` again.
- The form fields come via `ProductAdminExtension` from moonshine-shop.

## Development

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Related packages

| Package | Purpose | Relation |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) | Shop for MoonShine: catalogue, cart, checkout, orders, promotions and customer accounts | required |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable) | Translatable fields, slugs and locale prefixes for MoonShine | required |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b) | Business customers with manual approval for the B2B channel of moonshine-shop | builds on this package |

All packages target MoonShine 5: [overview on Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Support

If this package saves you time, you can say thank you via [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). I am saving up for a sailing catamaran. ⛵

## License

MIT, see [LICENSE](LICENSE).
