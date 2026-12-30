<?php

return [
    // Native storage needs only a local filesystem. Retain cPanel for legacy deployments.
    'driver' => env('USER_STORAGE_DRIVER',
        env('CPANEL_HOST') && env('CPANEL_USERNAME') && env('CPANEL_API_TOKEN') && env('CPANEL_WEBDISK_DOMAIN')
            ? 'cpanel' : 'native'),
    // Desktop provider is independent of the native filesystem and /dav endpoint.
    'webdisk_provider' => env('WEBDISK_PROVIDER', 'native'),
    'encoredisk' => [
        'host' => env('ENCOREDISK_HOST', 'https://server.encr.co'),
        'port' => (int) env('ENCOREDISK_PORT', 2006),
        'api_port' => (int) env('ENCOREDISK_API_PORT', 2003),
        'username' => env('ENCOREDISK_USERNAME', 'encrec'),
        'api_key' => env('ENCOREDISK_API_KEY'),
        'domain' => env('ENCOREDISK_DOMAIN', 'encr.co'),
        'timeout' => (int) env('ENCOREDISK_API_TIMEOUT', 30),
        'enabled' => env('ENCOREDISK_ENABLED', false),
        // Explicit, locally verified contract. Not inferred from cPanel.
        'operations' => json_decode((string) env('ENCOREDISK_OPERATIONS_JSON', '{}'), true) ?: [],
        'permissions' => json_decode((string) env('ENCOREDISK_PERMISSIONS_JSON', '{}'), true) ?: [],
        'account_fields' => json_decode((string) env('ENCOREDISK_ACCOUNT_FIELDS_JSON', '{}'), true) ?: [],
        'username_format' => env('ENCOREDISK_USERNAME_FORMAT'),
        'home_format' => env('ENCOREDISK_HOME_FORMAT'),
        'isolation_verified' => env('ENCOREDISK_ISOLATION_VERIFIED', false),
        'delete_preserves_files' => env('ENCOREDISK_DELETE_PRESERVES_FILES', false),
        'allow_write' => env('ENCOREDISK_ALLOW_WRITE', false),
        // External account names must be reserved by only one application database.
        'database_name' => env('ENCOREDISK_DATABASE_NAME'),
    ],
    // Empty uses the configured application URL (useful for local WAMP).
    'share_url' => env('USER_STORAGE_SHARE_URL', env('APP_URL', 'http://localhost')),
    'dav' => [
        'enabled' => env('USER_STORAGE_DAV_ENABLED', false),
        'allow_http' => env('USER_STORAGE_DAV_ALLOW_HTTP', false),
    ],
    'default_quota_bytes' => (int) env('USER_STORAGE_DEFAULT_QUOTA_BYTES', 15 * 1024 * 1024 * 1024),
    'max_upload_bytes' => (int) env('USER_STORAGE_MAX_UPLOAD_BYTES', 5 * 1024 * 1024 * 1024),
    // Keep requests below common hosting/proxy limits. PHP limits are also applied.
    'upload_chunk_bytes' => (int) env('USER_STORAGE_UPLOAD_CHUNK_BYTES', 512 * 1024),

    // Relative to the configured local storage root.
    'base_directory' => env('USER_STORAGE_BASE_DIRECTORY', 'enco-cloud'),

    // Optional native layout: <personal_directory>/<first_name>-<id>.
    'personal_directory' => env('USER_STORAGE_PERSONAL_DIRECTORY'),

    // Absolute, private filesystem root for personal files and usage scans.
    'local_root_path' => env('USER_STORAGE_LOCAL_ROOT_PATH', storage_path('app')),

    // Shared media library relative to local_root_path (or an absolute path).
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
