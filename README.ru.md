# moonshine-shop-channels

[English](README.md) | [Deutsch](README.de.md) | **Русский**

Публикация и каталог для каждого канала продаж в [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop) (MoonShine v5, Laravel 13).

Сами каналы (маршруты, корзина, цены без НДС/с НДС) предоставляет moonshine-shop через `moonshine-shop.channels`; этот пакет добавляет публикацию, предпросмотр и распределение товаров.

![moonshine-shop-channels: Снимок экрана 1](https://raw.githubusercontent.com/SchilinskiAlexander/moonshine-shop-channels/main/docs/images/shop-channels.png)

## Возможности

- **Статус каждого канала:** Черновик → Предпросмотр → Опубликован. Разрешены переходы Черновик → Предпросмотр, Черновик или Предпросмотр → Опубликован и Опубликован → Предпросмотр (снятие с публикации). Каждое изменение записывается в журнал с администратором и временем.
- **До публикации:** посетители видят «Скоро открытие» (HTTP 503, `Retry-After`, `X-Robots-Tag: noindex, nofollow`), в том числе на страницах корзины, оформления заказа и личного кабинета. Данные магазина не загружаются.
- **Предпросмотр:** вошедшие администраторы MoonShine видят магазин с панелью «Предпросмотр: …, посетителям не виден» и `noindex`. Параметры или cookie не открывают предпросмотр.
- **Раздел «Магазины» в админ-панели** (меню «Настройки магазина»): все настроенные каналы со статусом и адресом, «Открыть предпросмотр», «Перевести в предпросмотр», «Опубликовать» и «Снять с публикации» (последние два с подтверждением), журнал в подробном просмотре. Каналы создаются в конфигурации, а не в админ-панели.
- **Товары по каналам:** вкладка «Магазины» в форме товара с переключателем «В магазине …» и необязательным полем «Цена …» (без НДС или с НДС в зависимости от канала). Собственная цена фиксирована, без учета цены со скидкой и акций. В списке товаров видно, в какие магазины они добавлены.

## Установка

```bash
composer require schilinskialexander/moonshine-shop-channels
php artisan migrate
php artisan shop-channels:sync
```

Миграция добавляет все существующие товары в канал по умолчанию (первая запись в `moonshine-shop.channels`), поэтому существующий магазин не меняется. Все каналы начинают со статуса **Черновик**: после развертывания опубликуйте существующий магазин в админ-панели в разделе «Магазины».

`shop-channels:sync` создает недостающие каналы как черновики и никогда не меняет существующие. Открытие раздела «Магазины» в админ-панели делает то же самое.

## Настройка

`php artisan vendor:publish --tag=moonshine-shop-channels-config`

| Ключ | По умолчанию | Значение |
|---|---|---|
| `release_roles` | `null` | ID ролей MoonShine, которым разрешено менять статус; `null` = все администраторы |
| `retry_after` | `3600` | Секунды для `Retry-After` на странице «Скоро открытие» |
| `new_product_channels` | `[]` | Каналы, в которые новые товары добавляются автоматически; пусто = ни в один |

Пакет сам подключается к каждому каналу в `moonshine-shop.channels` (middleware `shop-channels.gate`, partial панели `moonshine-shop-channels::preview-banner`). Страницу «Скоро открытие» можно изменить через `--tag=moonshine-shop-channels-views`.

## Расширение

- Связывает `ChannelCatalog` (только добавленные товары) и `ProductPriceResolver` (цена канала раньше цены магазина) из moonshine-shop.
- Чтобы дополнительно изменять цену (например, для оптовых цен), оберните `ProductPriceResolver` еще раз.
- Поля формы подключаются через `ProductAdminExtension` из moonshine-shop.

## Разработка

```bash
composer install
composer test      # Pest
composer lint      # Pint
composer analyse   # Larastan
```

## Связанные пакеты

| Пакет | Назначение | Связь |
|---|---|---|
| [moonshine-shop](https://github.com/SchilinskiAlexander/moonshine-shop/blob/main/README.ru.md) | Магазин: каталог, корзина, оформление, заказы, личный кабинет | обязателен |
| [moonshine-translatable](https://github.com/SchilinskiAlexander/moonshine-translatable/blob/main/README.ru.md) | Переводимые поля, slug и языковые префиксы | обязателен |
| [moonshine-b2b](https://github.com/SchilinskiAlexander/moonshine-b2b/blob/main/README.ru.md) | Бизнес-клиенты с ручным утверждением для канала B2B | использует этот пакет |

Все пакеты предназначены для MoonShine 5: [обзор на Packagist](https://packagist.org/users/SchilinskiAlexander/packages/).

## Поддержать проект

Если этот пакет экономит вам время, вы можете сказать спасибо через [GitHub Sponsors](https://github.com/sponsors/SchilinskiAlexander). Я коплю на парусный катамаран. ⛵

## Лицензия

MIT, см. [LICENSE](LICENSE).
