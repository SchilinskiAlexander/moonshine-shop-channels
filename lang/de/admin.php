<?php

declare(strict_types=1);

return [
    'resource' => 'Shops',
    'fields' => [
        'label' => 'Shop',
        'key' => 'Schlüssel',
        'url' => 'Adresse',
        'status' => 'Status',
        'released_at' => 'Freigegeben am',
        'released_by' => 'Freigegeben von',
        'events' => 'Protokoll',
        'from_status' => 'Von',
        'to_status' => 'Nach',
        'admin' => 'Admin',
        'created_at' => 'Zeitpunkt',
        'not_configured' => 'nicht mehr konfiguriert',
    ],
    'status' => [
        'draft' => 'Entwurf',
        'preview' => 'Vorschau',
        'live' => 'Live',
    ],
    'actions' => [
        'to_preview' => 'Auf Vorschau setzen',
        'release' => 'Freigeben',
        'withdraw' => 'Freigabe zurücknehmen',
        'open_preview' => 'Vorschau öffnen',
    ],
    'confirm' => [
        'release_title' => ':channel freigeben?',
        'release_text' => 'Der Shop ist danach für alle Besucher erreichbar und wird von Suchmaschinen gefunden.',
        'withdraw_title' => 'Freigabe von :channel zurücknehmen?',
        'withdraw_text' => 'Besucher sehen danach wieder „Bald verfügbar“. Admins behalten die Vorschau.',
    ],
    'done' => [
        'to_preview' => ':channel steht auf Vorschau.',
        'release' => ':channel ist freigegeben.',
        'withdraw' => 'Freigabe von :channel zurückgenommen.',
    ],
    'errors' => [
        'unknown_channel' => 'Der Shop „:channel“ ist nicht konfiguriert.',
        'forbidden' => 'Du darfst Shops nicht freigeben.',
        'invalid_transition' => 'Diese Aktion ist für :channel im Status „:status“ nicht möglich.',
    ],
    'synced' => ':count Shop(s) als Entwurf angelegt.',
    'product' => [
        'shops' => 'Shops',
        'in_shop' => 'Im Shop :shop',
        'price' => 'Preis :shop',
        'price_hint_gross' => 'Brutto. Leer = Preis des Produkts; ein eigener Preis gilt ohne Angebot und Aktion.',
        'price_hint_net' => 'Netto. Leer = Preis des Produkts; ein eigener Preis gilt ohne Angebot und Aktion.',
        'unknown_channel' => 'Unbekannter Shop.',
        'price_negative' => 'Der Preis darf nicht negativ sein.',
        'price_invalid' => 'Bitte einen Betrag eingeben.',
        'price_unassigned' => 'Ein eigener Preis ist nur möglich, wenn das Produkt dem Shop zugeordnet ist.',
    ],
];
