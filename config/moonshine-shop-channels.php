<?php

declare(strict_types=1);

return [
    /*
    | Wer Shops freigeben darf: Liste von MoonShine-Rollen-IDs oder null (Standard)
    | für jeden angemeldeten Admin.
    */
    'release_roles' => null,

    /*
    | Retry-After der Seite „Bald verfügbar“ in Sekunden.
    */
    'retry_after' => 3600,

    /*
    | Kanäle, in die neu angelegte Produkte automatisch kommen. Standard: keine,
    | neue Produkte erscheinen erst nach der Zuordnung im Produktformular.
    */
    'new_product_channels' => [],
];
