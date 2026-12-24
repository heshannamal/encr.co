<?php

return [
    'dav' => [
        'enabled' => env('USER_STORAGE_DAV_ENABLED', false),
        'allow_http' => env('USER_STORAGE_DAV_ALLOW_HTTP', false),
    ],
    'default_quota_bytes' => (int) env('USER_STORAGE_DEFAULT_QUOTA_BYTES', 15 * 1024 * 1024 * 1024),
    'max_upload_bytes' => (int) env('USER_STORAGE_MAX_UPLOAD_BYTES', 5 * 1024 * 1024 * 1024),
    // Keep requests below common hosting/proxy limits. PHP limits are also applied.
    'upload_chunk_bytes' => (int) env('USER_STORAGE_UPLOAD_CHUNK_BYTES', 512 * 1024),

    // Relative to the cPanel account home directory.
    'base_directory' => env('USER_STORAGE_BASE_DIRECTORY', 'enco-cloud'),

    // Absolute server path used only to calculate actual disk usage.
    'local_root_path' => env('USER_STORAGE_LOCAL_ROOT_PATH', storage_path('app')),

    // Shared media library relative to the cPanel account home directory.
    'encore_media_directory' => env('USER_STORAGE_ENCORE_MEDIA_DIRECTORY', 'EncoreStorage/Encore Media'),
    'encore_media_admin_user_id' => (int) env('USER_STORAGE_ENCORE_MEDIA_ADMIN_ID', 1),

    'cpanel' => [
        'host' => env('CPANEL_HOST'),
        'port' => (int) env('CPANEL_PORT', 2083),
        'username' => env('CPANEL_USERNAME'),
        'api_token' => env('CPANEL_API_TOKEN'),
        'domain' => env('CPANEL_WEBDISK_DOMAIN'),
        'verify_ssl' => env('CPANEL_VERIFY_SSL', true),
        'timeout' => (int) env('CPANEL_API_TIMEOUT', 30),
    ],
];
