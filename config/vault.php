<?php

return [
    // Private disk that holds every uploaded file. It has no URL and is never linked into public/.
    'disk' => env('VAULT_DISK', 'vault'),

    // Maximum upload size in kilobytes.
    'max_upload_kb' => (int) env('VAULT_MAX_UPLOAD_KB', 20480),

    // Extensions that are never accepted, whatever the declared mime type says.
    'blocked_extensions' => ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'msi', 'com', 'scr', 'vbs'],

    'links' => [
        'default_ttl_hours' => 24,
        'max_ttl_hours' => 24 * 30,
        'max_download_limit' => 1000,
        'passphrase_attempts' => 5,
        'passphrase_decay_seconds' => 300,
    ],

    'roles' => ['admin', 'editor', 'viewer'],
];
