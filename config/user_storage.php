<?php

// Keep installation-specific API mappings out of the tracked defaults so
// deploying a new release cannot reset a contract verified on the live server.
// This file contains mapping metadata only, never API keys or passwords.
$contractPath = storage_path('app/private/encoredisk-contract.json');
$contract = [];
$contractError = false;
if (is_file($contractPath)) {
    $contents = @file_get_contents($contractPath);
    $decoded = is_string($contents) ? json_decode($contents, true) : null;
    if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE || substr(ltrim((string) $contents), 0, 1) !== '{') {
        $contractError = true;
    } else {
        $contract = $decoded;
    }
}

// Only allow deployment-specific API schema to be
// overridden. The host, credentials, database, environment and ports are fixed.
$defaults = [
    'operations' => [
        'list' => [
            'act' => 'webdisk',
            'parameters' => [],
            'success_path' => 'title',
            'success_value' => 'Webuzo - Admin Panel',
            'data_path' => 'users',
        ],
        // Webuzo 4.9.7 end-user Web Disk creation form (webdisk_account).
        // Success is verified against the new remote account, not the page title.
        'create' => [
            'act' => 'webdisk_account',
            'parameters' => [
                'username' => '$username',
                'domain' => '$domain',
                'pass' => '$password',
                'conf' => '$password',
                'permissions' => '$permissions',
                'dir' => '$homedir',
                'add' => 1,
                'wd_create' => 'Save Account',
            ],
            'success_path' => 'done.msg',
            'success_value' => 'User saved successfully',
            'data_path' => null,
        ],
    ],
    'permissions' => ['read_only' => 'r', 'read_write' => ''],
    'account_fields' => [
        'account' => 'username',
        'homedir' => 'homedir',
        'permissions' => 'permissions',
    ],
    'username_format' => 'qualified',
    'home_format' => 'home_relative',
];
$builtInDefaults = $defaults;
foreach (['operations', 'permissions', 'account_fields'] as $key) {
    if (array_key_exists($key, $contract)) {
        if (!is_array($contract[$key])) {
            $contractError = true;
        } else {
            // Replace each operation as a whole: never combine POST parameters
            // from different server contracts.
            $defaults[$key] = array_replace($defaults[$key], $contract[$key]);
        }
    }
}
foreach (['username_format', 'home_format'] as $key) {
    // Older example contracts used null placeholders for these formats.
    if (array_key_exists($key, $contract) && $contract[$key] !== null) {
        $allowed = $key === 'username_format' ? ['local', 'qualified'] : ['absolute', 'home_relative'];
        if (!in_array($contract[$key], $allowed, true)) {
            $contractError = true;
        } else {
            $defaults[$key] = $contract[$key];
        }
    }
}
if ($contractError) {
    // A malformed local override never replaces the built-in read-only list.
    // In particular, discard all local write mappings.
    $defaults = $builtInDefaults;
}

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

        // Verified installed-server contract; never infer writes from cPanel.
        'contract_error' => $contractError,
    ] + $defaults,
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
