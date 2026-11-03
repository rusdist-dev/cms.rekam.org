<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Locales
    |--------------------------------------------------------------------------
    |
    | Content is bilingual and stored in translatable JSON columns. The CMS UI
    | itself is Indonesian only (context.md §6.5) — these locales describe the
    | *content*, not the interface. `fallback` is used by the public API when a
    | translation is empty.
    |
    */

    'locales' => ['id', 'en'],
    'default_locale' => 'id',
    'fallback_locale' => 'id',

    'locale_labels' => [
        'id' => 'Indonesia',
        'en' => 'Inggris',
    ],

    /*
    |--------------------------------------------------------------------------
    | Publishing Statuses
    |--------------------------------------------------------------------------
    |
    | Shared by news and events. Only `published` content is exposed through the
    | public API (context.md §4.10).
    |
    */

    'statuses' => [
        'draft' => 'Draf',
        'scheduled' => 'Terjadwal',
        'published' => 'Terbit',
    ],

    'public_status' => 'published',

    /*
    |--------------------------------------------------------------------------
    | Partner Categories
    |--------------------------------------------------------------------------
    |
    | A fixed set rather than a `TaxonomyService` group — unlike news/event/pub
    | categories, partners group by organisation type, which doesn't vary per
    | tenant. The public partners API groups by these keys.
    |
    */

    'partner_categories' => [
        'pemerintahan' => 'Pemerintahan',
        'universitas' => 'Universitas',
        'swasta' => 'Swasta',
        'ngo' => 'NGO',
        'donor' => 'Donor',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    |
    | The canonical list of modules a tenant may switch on or off. The per-tenant
    | value lives in `tenants.features` (JSON); this list defines which keys are
    | valid, how they are labelled in the tenant management screen, and what a
    | newly created tenant starts with.
    |
    | `core` features are always on and cannot be toggled off in the UI.
    |
    */

    'features' => [
        'news' => ['label' => 'Berita', 'default' => true, 'core' => true],
        'news_programs' => ['label' => 'Program Berita', 'default' => true, 'core' => false],
        'events' => ['label' => 'Events', 'default' => true, 'core' => false],
        'event_rundown' => ['label' => 'Rundown Event', 'default' => false, 'core' => false],
        'event_benefit' => ['label' => 'Benefit Event', 'default' => false, 'core' => false],
        'team' => ['label' => 'Tim', 'default' => true, 'core' => false],
        'publications' => ['label' => 'Publikasi', 'default' => false, 'core' => false],
        'partners' => ['label' => 'Partner', 'default' => true, 'core' => false],
        'contacts' => ['label' => 'Kontak', 'default' => true, 'core' => false],
        'milestones' => ['label' => 'Milestone', 'default' => false, 'core' => false],
        'units' => ['label' => 'Unit', 'default' => false, 'core' => false],
    ],

    /*
    |--------------------------------------------------------------------------
    | Media & Uploads
    |--------------------------------------------------------------------------
    |
    | Files are stored per tenant under `media/{tenant_slug}/...` on the public
    | disk (context.md §5.9). Sizes are in kilobytes to match Laravel's `max:`
    | validation rule.
    |
    */

    'media' => [
        'disk' => 'public',
        'path_prefix' => 'media',

        'image' => [
            'max_kb' => 4096,
            'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
            'thumbnail' => ['width' => 400, 'height' => 400],
            'max_width' => 1920,
        ],

        'document' => [
            'max_kb' => 20480,
            'mimes' => ['pdf'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    'per_page' => 15,
    'per_page_options' => [15, 25, 50, 100],
    'max_per_page' => 100,

    /*
    |--------------------------------------------------------------------------
    | Public API
    |--------------------------------------------------------------------------
    |
    | CORS is restricted to the compro domains — never `*` (plan.md §6, Fase 6).
    |
    */

    'public_api' => [
        'cache_ttl' => 300,
        'rate_limit' => 300,
        'contact_rate_limit' => 5,

        // POST contact is the only public write, so it is fenced from several
        // directions at once (see ContactController): per-minute and per-hour
        // per IP, per day per sender address, plus content rules in
        // StorePublicContactRequest.
        'contact' => [
            'hourly_limit' => 20,
            'daily_limit_per_email' => 5,
            // A resubmitted identical message (same sender + text) inside this
            // window is accepted-but-discarded, like the honeypot.
            'duplicate_window_minutes' => 1440,
            // More links than this in the message body is treated as spam.
            'max_links' => 2,
            // MX lookup on the sender domain. Off by default: it needs outbound
            // DNS, which test and some staging hosts do not have.
            'email_dns_check' => (bool) env('CONTACT_EMAIL_DNS_CHECK', false),

            // Notification email to the developers for every accepted message.
            // CONTACT_NOTIFY_EMAILS is comma-separated; invalid entries are
            // dropped and an empty list turns the notification off.
            'notify' => [
                'recipients' => array_values(array_filter(
                    array_map('trim', explode(',', (string) env('CONTACT_NOTIFY_EMAILS', ''))),
                    fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
                )),
                // Ceiling on notification emails per tenant per hour, so a
                // spam wave that slips past every other rule still cannot
                // flood the inbox. Messages over the cap are still saved.
                'max_per_hour' => (int) env('CONTACT_NOTIFY_MAX_PER_HOUR', 30),
            ],
        ],

        // POST publication download: a visitor leaves their details and the
        // publication's file link is emailed to them. The link always comes
        // from our own database, but the recipient is any address the caller
        // types — these limits bound how much mail one IP or one address can
        // trigger.
        'download' => [
            'rate_limit' => 5,
            'hourly_limit' => 20,
            'daily_limit_per_email' => 10,
        ],

        'allowed_origins' => [
            'https://rekam.org',
            'https://www.rekam.org',
            'https://perikanan.org',
            'https://www.perikanan.org',
        ],
    ],

];
