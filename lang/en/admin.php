<?php

declare(strict_types=1);

return [
    'resource' => 'Shops',
    'fields' => [
        'label' => 'Shop',
        'key' => 'Key',
        'url' => 'Address',
        'status' => 'Status',
        'released_at' => 'Released at',
        'released_by' => 'Released by',
        'events' => 'Log',
        'from_status' => 'From',
        'to_status' => 'To',
        'admin' => 'Admin',
        'created_at' => 'Time',
        'not_configured' => 'no longer configured',
    ],
    'status' => [
        'draft' => 'Draft',
        'preview' => 'Preview',
        'live' => 'Live',
    ],
    'actions' => [
        'to_preview' => 'Set to preview',
        'release' => 'Release',
        'withdraw' => 'Withdraw release',
        'open_preview' => 'Open preview',
    ],
    'confirm' => [
        'release_title' => 'Release :channel?',
        'release_text' => 'The shop will be reachable for all visitors and indexed by search engines.',
        'withdraw_title' => 'Withdraw the release of :channel?',
        'withdraw_text' => 'Visitors will see “Coming soon” again. Admins keep the preview.',
    ],
    'done' => [
        'to_preview' => ':channel is set to preview.',
        'release' => ':channel is released.',
        'withdraw' => 'Release of :channel withdrawn.',
    ],
    'errors' => [
        'unknown_channel' => 'The shop “:channel” is not configured.',
        'forbidden' => 'You are not allowed to release shops.',
        'invalid_transition' => 'This action is not possible for :channel in status “:status”.',
    ],
    'synced' => ':count shop(s) created as draft.',
    'product' => [
        'shops' => 'Shops',
        'in_shop' => 'In shop :shop',
        'price' => 'Price :shop',
        'price_hint_gross' => 'Gross. Empty = product price; a custom price ignores sales and promotions.',
        'price_hint_net' => 'Net. Empty = product price; a custom price ignores sales and promotions.',
        'unknown_channel' => 'Unknown shop.',
        'price_negative' => 'The price must not be negative.',
        'price_invalid' => 'Please enter an amount.',
        'price_unassigned' => 'A custom price requires the product to be assigned to the shop.',
    ],
];
