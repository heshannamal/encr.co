<?php

return [
    // Website file operations use the mounted filesystem; Webuzo owns desktop accounts.
    'driver' => 'native',
    'encoredisk' => [
        'host' => env('ENCOREDISK_HOST', 'https://server.encr.co'),
        'username' => env('ENCOREDISK_USERNAME', 'encrec'),
        'api_key' => env('ENCOREDISK_API_KEY'),
        'enabled' => env('ENCOREDISK_ENABLED', false),

        // Fixed Encore deployment settings, not additional environment variables.
        'port' => 2006,
        'api_port' => 2003,
        'domain' => 'encr.co',
        'timeout' => 30,
        'production_url' => 'https://encr.co',
        // Reuse the existing Laravel database setting, not a second env variable.
        'application_database' => env('DB_DATABASE'),

        // Installed-server API contract. Populate these PHP arrays with verified
        // action names, parameters and response fields; see EncorediskService
        // for the mapping schema. Never infer Webuzo operations from cPanel.
        'operations' => [
            'list' => [
                'act' => 'webdisk',
                'parameters' => [],
                'success_path' => 'title',
                'success_value' => 'Webuzo - Admin Panel',
                'data_path' => 'users',
            ],
        ],

        'permissions' => [],

        'account_fields' => [
            'account' => 'username',
            'homedir' => 'homedir',
            'permissions' => 'permissions',
        ],
        'username_format' => null, // local or qualified, as verified
        'home_format' => null, // absolute or home_relative, as verified

        // Enable each protection only after independent tests against the
        // installed Webuzo version. The API login test alone is not sufficient.
        'isolation_verified' => false,
        'delete_preserves_files' => false,
        'allow_write' => false,
    ],
    // Empty uses the configured application URL (useful for local WAMP).
    'share_url' => env('USER_STORAGE_SHARE_URL', env('APP_URL', 'http://localhost')),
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
];
