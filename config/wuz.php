<?php

return [
    'enabled' => env('WUZ_ENABLED', false),
    'api_url' => env('WUZ_API_URL', 'http://localhost:8080'),
    'admin_token' => env('WUZ_ADMIN_TOKEN'),

    'webhook' => [
        'path' => 'api/wuz/webhook/{token}',
        'middleware' => [],

        // Events each device subscribes to in WuzAPI. null: only the ones the package handles,
        // logs or dispatches (WuzEventType::subscription()). Otherwise an exact list of WuzAPI
        // event names or WuzEventType cases; ['All'] for everything. An exact list must keep
        // Message, Connected, Disconnected and LoggedOut for the package to track devices.
        'events' => null,
    ],

    'logging' => [
        'event_types' => \JordanMiguel\Wuz\Enums\WuzEventType::defaultLoggingTypes(),
    ],

    'webhook_event' => [
        'event_types' => \JordanMiguel\Wuz\Enums\WuzEventType::defaultDispatchTypes(),
    ],

    'debug' => [
        'enabled' => env('WUZ_DEBUG', false),
        'to' => env('WUZ_DEBUG_TO'),
    ],

    'phone' => [
        'default_country_code' => env('WUZ_DEFAULT_COUNTRY_CODE', '55'),

        // How long a "not on WhatsApp" result stays cached before it is re-checked.
        // Prevents repeated /user/lid 404 lookups for the same unregistered number.
        'unregistered_ttl_days' => env('WUZ_UNREGISTERED_TTL_DAYS', 14),
    ],

    'table_names' => [
        'devices' => 'wuz_devices',
        'callback_logs' => 'wuz_callback_logs',
        'device_webhooks' => 'wuz_device_webhooks',
        'phone_jids' => 'wuz_phone_jids',
    ],

    'proxy' => [
        // When setting a per-device proxy fails during reconnect, connect directly
        // (no proxy) instead of staying disconnected. Off by default because a direct
        // connect exposes the server IP and can get the WhatsApp account banned.
        'connect_directly_on_failure' => env('WUZ_PROXY_CONNECT_DIRECTLY_ON_FAILURE', false),

        // The device proxy exists to give WhatsApp a residential IP. Webhooks travel from WuzAPI
        // to this app, so WhatsApp never sees them, and WuzAPI routes them through the proxy by
        // default, which a metered proxy bills. Turn on only when WuzAPI cannot reach the app directly.
        'webhooks_through_proxy' => env('WUZ_PROXY_WEBHOOKS_THROUGH_PROXY', false),
    ],
];
