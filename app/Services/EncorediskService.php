<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Encoredisk end-user API adapter preserving the existing storage service interface.
 *
 * Webuzo 4.9.7's Web Disk list and creation form are mapped in user_storage.php.
 * Creation is confirmed against the new remote account and its HTTPS login.
 * Additional mutations require the installed server's verified API mapping.
 * Each action checks only its own required fields.
 *
 * Webuzo is the sole desktop provider; Laravel continues to use the native filesystem.
 *
 * Operation schema (illustrative placeholders, NOT actual Encoredisk API fields):
 * [
 *     'act' => 'VERIFIED_ACTION',
 *     'parameters' => [
 *         'VERIFIED_ACCOUNT_FIELD' => '$account',
 *         'VERIFIED_SUBMIT_FIELD' => 1,
 *     ],
 *     'success_path' => 'VERIFIED_RESPONSE_KEY', // dot-delimited JSON path
 *     'success_value' => true, // exact verified value/type, e.g. true or 1
 *     'data_path' => null, // optional verified path to returned account data
 * ]
 *
 * Supported parameter placeholders: $username, $account, $domain, $password,
 * $homedir, $permissions, $real_name, $alternate_email (where applicable).
 * Literal scalar values are allowed for verified submit/action flags.
 */
class EncorediskService
{
    // Keep the known Webuzo form available even when an older Laravel config
    // cache or an empty legacy override omits the create operation.
    private const WEBUZO_CREATE = [
        'act' => 'webdisk_account',
        'parameters' => [
            'username' => '$username',
            'domain' => '$domain',
            'pass' => '$password',
            'conf' => '$password',
            'permissions' => '$permissions',
            'dir' => '$homedir',
            'wd_create' => 'Save Account',
            'add' => 1,
        ],
        'confirmation' => 'created_account',
    ];

    private function operationMapping(string $name)
    {
        $mapping = config('user_storage.encoredisk.operations.' . $name);
        if ($name === 'create' && ($mapping === null || $mapping === [])) {
            return self::WEBUZO_CREATE;
        }
        // Recognize the known form even if a legacy contract omitted the
        // confirmation rule. Do not merge or guess custom POST parameters.
        if ($name === 'create' && is_array($mapping)
            && ($mapping['act'] ?? null) === self::WEBUZO_CREATE['act']
            && isset($mapping['parameters']) && is_array($mapping['parameters'])
            && $mapping['parameters'] == self::WEBUZO_CREATE['parameters']
            && !isset($mapping['confirmation'])
            && !isset($mapping['success_path']) && !array_key_exists('success_value', $mapping)) {
            $mapping['confirmation'] = 'created_account';
        }
        return $mapping;
    }

    private function schemaSetting(string $key, $default)
    {
        return config('user_storage.encoredisk.' . $key) ?? $default;
    }

    private function usernameFormat()
    {
        return $this->schemaSetting('username_format', 'qualified');
    }

    private function homeFormat()
    {
        return $this->schemaSetting('home_format', 'home_relative');
    }

    private function configuredPermission(string $access)
    {
        return $this->schemaSetting('permissions.' . $access, $access === 'read_only' ? 'r' : '');
    }

    /** Safe deployment diagnostics; does not transmit any Webuzo request. */
    public function mappingDiagnostics(): array
    {
        $configured = config('user_storage.encoredisk.operations.create');
        $effective = $this->operationMapping('create');
        return [
            'service_revision' => 'webuzo-497-create-fallback-v2',
            'config_cached' => app()->configurationIsCached(),
            'local_contract_present' => is_file(storage_path('app/private/encoredisk-contract.json')),
            'local_contract_invalid' => (bool) config('user_storage.encoredisk.contract_error', false),
            'create_mapping_source' => ($configured === null || $configured === [])
                ? 'built_in_fallback' : 'configured',
            'create_uses_webdisk_account' => is_array($effective)
                && ($effective['act'] ?? null) === 'webdisk_account',
            'create_verifies_remote_account' => is_array($effective)
                && ($effective['confirmation'] ?? null) === 'created_account',
        ];
    }

    public function isConfigured()
    {
        return config('user_storage.driver') === 'native'
            && config('user_storage.encoredisk.enabled', false) === true
            && $this->credentialsConfigured();
    }

    public function selected(): bool
    {
        return config('user_storage.driver') === 'native';
    }

    public function connectionUrl(): string
    {
        return $this->hostUrl('port', 2006) . '/';
    }

    public function fingerprint(): string
    {
        return hash('sha256', $this->hostUrl('api_port', 2003) . '|' .
            config('user_storage.encoredisk.username') . '|' . $this->domain() . '|' .
            DB::connection()->getDatabaseName() . '|' .
            $this->connectionUrl() . '|' . $this->usernameFormat() .
            '|' . $this->homeFormat());
    }

    public function checkConnection(): bool
    {
        if (!$this->selected() || !$this->credentialsConfigured()) {
            throw new RuntimeException('Configure the Web Disk host and end-user API key first.');
        }
        $payload = $this->request($this->apiUrl('domainmanage'), []);
        if (!isset($payload['domains_list']) || !is_array($payload['domains_list'])) {
            throw new RuntimeException('Web Disk API did not return the documented domain list.');
        }
        return true;
    }

    public function ready(): bool
    {
        return $this->provisioningBlocker() === null;
    }

    /** Configuration-only diagnosis; never sends an API mutation or exposes credentials. */
    public function provisioningBlocker(): ?string
    {
        try {
            $this->assertReady();
            return null;
        } catch (RuntimeException $exception) {
            // Only expose our own validation messages, not infrastructure exceptions.
            return get_class($exception) === RuntimeException::class
                ? $exception->getMessage()
                : 'Unable to verify Web Disk management configuration. Check server logs.';
        } catch (\Throwable $exception) {
            return 'Unable to verify Web Disk management configuration. Check server logs.';
        }
    }

    public function isHostingAccount(string $account): bool
    {
        return strcasecmp($this->localName(trim($account)), (string) config('user_storage.encoredisk.username')) === 0;
    }

    /**
     * Only the canonical production deployment may administer external accounts.
     * Use configured application identity, never the incoming HTTP Host header.
     * Read-only API connectivity is deliberately separate from this restriction.
     */
    public function canManageAccounts(): bool
    {
        if (config('user_storage.driver') !== 'native'
            || !app()->environment('production')
            || rtrim((string) config('app.url'), '/') !== config('user_storage.encoredisk.production_url')) {
            return false;
        }

        // Do not target external accounts while using an alternate application
        // database selected by a request, even on the production hostname.
        $database = config('user_storage.encoredisk.application_database');
        return is_string($database) && $database !== ''
            && DB::connection()->getDatabaseName() === $database;
    }

    /**
     * Validate connection configuration and only the API actions needed by the
     * requested operation. Server access policy belongs to Webuzo.
     */
    public function assertReady(bool $newAccount = true, array $operations = ['create']): void
    {
        if (!$this->credentialsConfigured() || config('user_storage.driver') !== 'native'
            || ($newAccount && !$this->isConfigured())) {
            throw new RuntimeException('Web Disk is disabled or missing its API credentials.');
        }
        $this->assertManagementEnvironment();
        if (config('user_storage.encoredisk.contract_error', false)) {
            throw new RuntimeException('The local Web Disk API contract is invalid. Check storage/app/private/encoredisk-contract.json.');
        }

        $this->fingerprint();
        $this->connectionUrl();
        $required = [
            'list' => [],
            'create' => [['username', 'account'], ['password'], ['homedir'], ['permissions']],
            'password' => [['username', 'account'], ['password']],
            'permissions' => [['username', 'account'], ['permissions']],
            'delete' => [['username', 'account']],
            'homedir' => [['username', 'account'], ['homedir']],
        ];
        foreach (array_unique(array_merge(['list'], $operations)) as $operation) {
            if (!array_key_exists($operation, $required)) {
                throw new RuntimeException('Unknown Web Disk API operation.');
            }
            // prepare() resolves current and built-in mappings consistently.
            $this->prepare($operation, [
                'username' => 'ecuser-test', 'account' => $this->accountName('ecuser-test'),
                'domain' => $this->domain(), 'password' => 'mapping-validation-only',
                'homedir' => 'mapping-validation-only',
                'permissions' => in_array($operation, ['create', 'permissions'], true)
                    ? $this->permissionCode('read_only') : null,
                'real_name' => null, 'alternate_email' => null,
            ], $required[$operation]);
        }
        if (!in_array($this->usernameFormat(), ['local', 'qualified'], true)
            || !in_array($this->homeFormat(), ['absolute', 'home_relative'], true)) {
            throw new RuntimeException('Configure the Web Disk API username and directory formats.');
        }
        foreach (['account', 'homedir', 'permissions'] as $field) {
            $path = config('user_storage.encoredisk.account_fields.' . $field);
            if (!is_string($path) || $path === '') {
                throw new RuntimeException('Configure Web Disk account listing field paths.');
            }
        }
    }

    private function assertManagementEnvironment(): void
    {
        if (!$this->canManageAccounts()) {
            if (config('user_storage.driver') === 'native'
                && app()->environment('production')
                && rtrim((string) config('app.url'), '/') === config('user_storage.encoredisk.production_url')) {
                throw new RuntimeException('Web Disk account management is restricted to the canonical production database. Select the primary Encore Cloud database.');
            }
            throw new RuntimeException('Web Disk account management is restricted to the canonical production Encore Cloud application. Verify APP_ENV and APP_URL.');
        }
    }

    public function usableAccess(string $nativeAccess): string
    {
        if (!in_array($nativeAccess, ['read_only', 'read_write'], true)) {
            throw new RuntimeException('Invalid Web Disk access mode.');
        }
        return $nativeAccess;
    }

    public function homeDirectory(string $absolutePath): string
    {
        $home = '/home/' . config('user_storage.encoredisk.username');
        $home = rtrim($home, '/');
        $path = rtrim($absolutePath, '/');
        // Refuse paths outside this hosting account, including Windows/WAMP roots.
        if (!preg_match('~^/home/[A-Za-z0-9_-]+$~D', $home)
            || strpos($path, $home . '/') !== 0 || !is_dir($path)
            || !preg_match('~^/[A-Za-z0-9_./-]+$~D', $path)
            || realpath($path) !== $path) {
            throw new RuntimeException('The Web Disk service requires a verified personal directory inside the hosting account home.');
        }
        return $this->homeFormat() === 'home_relative'
            ? substr($path, strlen($home) + 1) : $path;
    }

    /** Return only account metadata, never raw API rows or password/hash fields. */
    public function accountInventory(): array
    {
        $accounts = [];
        foreach ($this->listAccounts() as $row) {
            if (!is_array($row)) {
                throw new RuntimeException('Web Disk account listing has an unexpected structure.');
            }
            $name = $this->readPath($row, config('user_storage.encoredisk.account_fields.account'), null);
            $home = $this->readPath($row, config('user_storage.encoredisk.account_fields.homedir'), null);
            $permission = $this->readPath($row, config('user_storage.encoredisk.account_fields.permissions'), null);
            if (!is_string($name) || trim($name) === '') {
                throw new RuntimeException('Web Disk account listing is missing a valid username field.');
            }
            if (!is_string($home)) {
                throw new RuntimeException('Web Disk account listing is missing a valid directory field.');
            }
            if (!is_string($permission) && !is_int($permission)) {
                // Webuzo's primary hosting account can have no subaccount
                // permission field. It is always protected and view-only.
                if (!$this->isHostingAccount($name)) {
                    throw new RuntimeException('Web Disk account listing is missing a valid permissions field.');
                }
                $permission = null;
            }
            $key = strtolower($name);
            if (isset($accounts[$key])) {
                throw new RuntimeException('The Web Disk service returned duplicate Web Disk identities.');
            }
            $accounts[$key] = ['account' => $name, 'homedir' => $home, 'permission' => $permission];
        }

        return array_values($accounts);
    }

    /** Accounts in another domain, or the hosting account itself, are view-only. */
    public function isLinkableAccount(string $account): bool
    {
        try {
            $local = strtolower($this->localName($account));
            return strlen($account) <= 190
                && in_array($this->usernameFormat(), ['local', 'qualified'], true)
                && preg_match('/\A[a-z0-9][a-z0-9._-]{2,63}\z/D', $local)
                && !$this->isHostingAccount($account)
                && strcasecmp($account, $this->accountName($account)) === 0;
        } catch (RuntimeException $exception) {
            return false;
        }
    }

    public function accessLabel($permission): string
    {
        if (!is_string($permission) && !is_int($permission)) {
            return 'unknown';
        }
        foreach (['read_only', 'read_write'] as $access) {
            $code = $this->configuredPermission($access);
            if ((is_string($code) || is_int($code)) && (string) $code === (string) $permission) {
                return $access;
            }
        }
        return 'unknown';
    }

    /** Inspect the exact account, never implicitly adopt an existing username. */
    public function findAccount(string $account): ?array
    {
        $account = $this->accountName($account);
        foreach ($this->accountInventory() as $row) {
            if (strcasecmp($row['account'], $account) === 0) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Webuzo's creation form sends a home-relative directory, while the account
     * listing may return an absolute path. Compare the same canonical identity.
     */
    public function homesMatch(string $actual, string $expected): bool
    {
        $left = $this->canonicalHome($actual);
        return $left !== null && $left === $this->canonicalHome($expected);
    }

    private function canonicalHome(string $path): ?string
    {
        $home = '/home/' . config('user_storage.encoredisk.username');
        $path = rtrim($path, '/');
        if (!preg_match('~^/home/[A-Za-z0-9_-]+$~D', $home)
            || $path === '' || strpos($path, '//') !== false
            || !preg_match('~^/?[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)*$~D', $path)
            || array_intersect(explode('/', $path), ['.', '..'])) {
            return null;
        }
        $absolute = $path[0] === '/' ? $path : $home . '/' . $path;
        return strpos($absolute, $home . '/') === 0 ? $absolute : null;
    }

    public function assertAccount(array $account, string $home, ?string $access = null): void
    {
        if (!$this->homesMatch($account['homedir'], $home)
            || ($access !== null && ((!is_string($account['permission']) && !is_int($account['permission']))
                || (string) $account['permission'] !== (string) $this->permissionCode($access)))) {
            throw new RuntimeException('Web Disk account directory or permissions do not match the expected personal account.');
        }
    }

    public function verifyLogin(string $account, string $password): void
    {
        $account = $this->accountName($account);
        try {
            $response = Http::withBasicAuth($account, $password)
                ->withHeaders(['Depth' => '0', 'Accept' => 'application/xml'])
                ->withOptions(['verify' => true, 'allow_redirects' => false])
                ->timeout(max(1, min(60, (int) config('user_storage.encoredisk.timeout', 30))))
                ->send('PROPFIND', $this->connectionUrl());
        } catch (\Throwable $exception) {
            throw new RuntimeException('Unable to verify the Web Disk login over HTTPS.');
        }
        if ($response->status() !== 207) {
            throw new RuntimeException('Web Disk login did not return HTTP 207.');
        }
    }

    public function createAccount($username, $password, $homedir, $permissions, $realName = null, $alternateEmail = null)
    {
        $account = $this->accountName($username);

        return $this->call('create', [
            'username' => $this->localName($account),
            'account' => $account,
            'domain' => $this->domain(),
            'password' => $this->requiredString($password, 'password'),
            'homedir' => $this->requiredString($homedir, 'home directory'),
            'permissions' => $this->permissionCode($permissions),
            'real_name' => $realName,
            'alternate_email' => $alternateEmail,
        ], [['username', 'account'], ['password'], ['homedir'], ['permissions']]);
    }

    public function setPassword($account, $password)
    {
        return $this->call('password', array_merge($this->accountParameters($account), [
            'password' => $this->requiredString($password, 'password'),
        ]), [['username', 'account'], ['password']]);
    }

    public function setPermissions($account, $permissions)
    {
        return $this->call('permissions', array_merge($this->accountParameters($account), [
            'permissions' => $this->permissionCode($permissions),
        ]), [['username', 'account'], ['permissions']]);
    }

    public function setHomeDirectory($account, $homedir)
    {
        // Do not delete/recreate an existing account to simulate this operation.
        return $this->call('homedir', array_merge($this->accountParameters($account), [
            'homedir' => $this->requiredString($homedir, 'home directory'),
        ]), [['username', 'account'], ['homedir']]);
    }

    public function deleteAccount($account)
    {
        // The installed API mapping must remove the login only, never files.
        return $this->call('delete', $this->accountParameters($account), [['username', 'account']]);
    }

    public function listAccounts()
    {
        return $this->call('list', ['domain' => $this->domain()]);
    }

    public function accountName($username)
    {
        $username = trim($this->requiredString($username, 'username'));
        $parts = explode('@', $username);

        if (count($parts) > 2 || !preg_match('/^[a-zA-Z0-9._-]+$/D', $parts[0])) {
            throw new RuntimeException('Invalid Web Disk username.');
        }

        $domain = $this->domain();

        if (isset($parts[1]) && strcasecmp($parts[1], $domain) !== 0) {
            throw new RuntimeException('Web Disk account is outside the configured domain.');
        }

        if (count($parts) === 2 && $this->usernameFormat() === 'local') {
            throw new RuntimeException('The Web Disk service requires an unqualified login name.');
        }
        return strtolower($parts[0]) . ($this->usernameFormat() === 'local' ? '' : '@' . $domain);
    }

    private function localName($account)
    {
        return explode('@', $account, 2)[0];
    }

    private function accountParameters($account)
    {
        $account = $this->accountName($account);

        return [
            'account' => $account,
            'username' => $this->localName($account),
            'domain' => $this->domain(),
        ];
    }

    private function domain()
    {
        $domain = config('user_storage.encoredisk.domain');

        if (!is_string($domain) || !preg_match('/^[a-zA-Z0-9.-]+$/D', $domain)) {
            throw new RuntimeException('Invalid Web Disk domain.');
        }

        return strtolower($domain);
    }

    private function requiredString($value, $label)
    {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Missing Web Disk ' . $label . '.');
        }

        return $value;
    }

    private function credentialsConfigured()
    {
        foreach (['host', 'username', 'api_key', 'domain'] as $field) {
            $value = config('user_storage.encoredisk.' . $field);
            if (!is_string($value) || trim($value) === '' || $value === 'YOUR_API_KEY') {
                return false;
            }
        }

        return true;
    }

    private function permissionCode($permissions)
    {
        if (!in_array($permissions, ['read_only', 'read_write', 'ro', 'rw'], true)) {
            throw new RuntimeException('Unknown Web Disk permission; refusing to grant access.');
        }

        $kind = in_array($permissions, ['read_only', 'ro'], true)
            ? 'read_only' : 'read_write';
        $value = $this->configuredPermission($kind);

        if (!is_string($value) && !is_int($value)) {
            throw new RuntimeException('Web Disk permission mapping has not been verified.');
        }
        // Webuzo 4.9.7 uses an empty string for read/write and "r" for read-only.
        $otherKind = $kind === 'read_only' ? 'read_write' : 'read_only';
        $otherValue = $this->configuredPermission($otherKind);
        if ((!is_string($otherValue) && !is_int($otherValue))
            || (string) ($kind === 'read_only' ? $value : $otherValue) === ''
            || (string) $value === (string) $otherValue) {
            throw new RuntimeException('Web Disk read-only and read-write mappings must differ.');
        }

        return $value;
    }

    private function apiUrl($action)
    {
        if (!is_string($action) || !preg_match('/^[a-zA-Z0-9_]+$/D', $action)) {
            throw new RuntimeException('Invalid Web Disk API action.');
        }

        return $this->hostUrl('api_port', 2003) . '/index.php?api=json&act=' . rawurlencode($action);
    }

    private function hostUrl(string $portField, int $default): string
    {
        $host = rtrim(trim((string) config('user_storage.encoredisk.host')), '/');
        if (strpos($host, '://') === false) {
            $host = 'https://' . $host;
        }

        $parts = parse_url($host);
        if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['port']) || isset($parts['query']) || isset($parts['fragment'])
            || !empty($parts['path'])) {
            throw new RuntimeException('Web Disk API requires an HTTPS host without a port, credentials or path.');
        }

        $port = config('user_storage.encoredisk.' . $portField, $default);
        if (!filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]])) {
            throw new RuntimeException('Invalid Web Disk API port.');
        }

        return 'https://' . $parts['host'] . ':' . $port;
    }

    private function call($name, array $values, array $requiredGroups = [])
    {
        if (!$this->credentialsConfigured() || config('user_storage.driver') !== 'native') {
            throw new RuntimeException('Web Disk API is not configured or has not been enabled after verification.');
        }
        // Guard direct service calls too, not only the account orchestrator.
        // Disabling provisioning still permits verified cleanup of existing accounts.
        if ($name === 'list') {
            // Inventory is read-only and can work while provisioning is disabled.
            $this->assertManagementEnvironment();
            foreach (['account', 'homedir', 'permissions'] as $field) {
                $path = config('user_storage.encoredisk.account_fields.' . $field);
                if (!is_string($path) || $path === '') {
                    throw new RuntimeException('Configure the verified Web Disk account listing fields.');
                }
            }
        } else {
            $this->assertReady($name === 'create', [$name]);
            if (!isset($values['account']) || !$this->isLinkableAccount($values['account'])) {
                throw new RuntimeException('Select a dedicated Web Disk username, not the hosting account.');
            }
        }

        [$operation, $url, $parameters] = $this->prepare($name, $values, $requiredGroups);
        $confirmCreation = $name === 'create' && ($operation['confirmation'] ?? null) === 'created_account';
        if ($confirmCreation && $this->findAccount($values['account']) !== null) {
            throw new RuntimeException('This Web Disk username already exists. Existing accounts are not overwritten.');
        }
        $payload = $this->request($url, $parameters);

        if ($confirmCreation) {
            // HTTP 200 and a generic Webuzo page title are not creation success.
            $account = $this->findAccount($values['account']);
            if ($account === null) {
                throw new RuntimeException('Web Disk account is missing after creation. Verify the result before retrying.');
            }
            $access = $this->accessLabel($values['permissions']);
            if ($access === 'unknown') {
                throw new RuntimeException('Web Disk permission mapping has not been verified.');
            }
            $this->assertAccount($account, $values['homedir'], $access);
            $this->verifyLogin($values['account'], $values['password']);
            return [];
        }

        $missing = new \stdClass();
        $actual = $this->readPath($payload, $operation['success_path'], $missing);
        if ($actual !== $operation['success_value']) {
            throw new RuntimeException('The Web Disk service did not confirm success for "' . $name . '". Verify the result before retrying.');
        }
        if (empty($operation['data_path'])) {
            return [];
        }
        $data = $this->readPath($payload, $operation['data_path'], $missing);
        if (!is_array($data)) {
            throw new RuntimeException('Web Disk API returned unexpected account data.');
        }
        return $data;
    }

    private function prepare($name, array $values, array $requiredGroups): array
    {
        $operation = $this->operationMapping($name);
        $confirmCreation = is_array($operation) && $name === 'create'
            && ($operation['confirmation'] ?? null) === 'created_account';
        if (!is_array($operation) || empty($operation['act'])
            || !isset($operation['parameters']) || !is_array($operation['parameters'])
            || (!$confirmCreation && (!isset($operation['success_path']) || !is_string($operation['success_path'])
                || trim($operation['success_path']) === ''
                || !array_key_exists('success_value', $operation)
                || !is_scalar($operation['success_value'])))) {
            if ($name === 'create') {
                throw new RuntimeException('The configured Web Disk create mapping is incomplete. Review the local API contract or clear its create override to use the built-in Webuzo mapping.');
            }
            throw new RuntimeException('Web Disk operation "' . $name . '" has no verified API mapping.');
        }

        if ($name === 'list' && empty($operation['data_path'])) {
            throw new RuntimeException('Web Disk list operation requires a verified account data path.');
        }

        // The built-in form requires a home-relative directory even if a
        // previously verified local installation stores absolute account homes.
        if ($confirmCreation && $operation['act'] === 'webdisk_account') {
            $home = $this->canonicalHome($values['homedir']);
            if ($home === null) {
                throw new RuntimeException('Invalid Web Disk personal directory.');
            }
            $values['homedir'] = substr($home, strlen('/home/' . config('user_storage.encoredisk.username') . '/'));
            // The input form and returned listing may use different codes on
            // a customized deployment. Keep the built-in form's input values.
            $access = $this->accessLabel($values['permissions']);
            if ($access === 'unknown') {
                throw new RuntimeException('Web Disk permission mapping has not been verified.');
            }
            $values['permissions'] = $access === 'read_only' ? 'r' : '';
        }

        $url = $this->apiUrl($operation['act']);
        $parameters = [];
        $used = [];

        foreach ($operation['parameters'] as $field => $value) {
            if (!is_string($field) || trim($field) === ''
                || in_array(strtolower($field), ['apiuser', 'apikey', 'api', 'act', 'loginas'], true)) {
                throw new RuntimeException('Invalid or reserved Web Disk API parameter.');
            }

            if (is_string($value) && substr($value, 0, 1) === '$') {
                $key = substr($value, 1);
                if (!array_key_exists($key, $values)) {
                    throw new RuntimeException('Unknown Web Disk API parameter placeholder.');
                }
                $used[] = $key;
                $value = $values[$key];
            }

            if ($value !== null) {
                if (!is_scalar($value)) {
                    throw new RuntimeException('Invalid Web Disk API parameter value.');
                }
                $parameters[$field] = $value;
            }
        }

        foreach ($requiredGroups as $group) {
            if (!array_intersect($group, $used)) {
                throw new RuntimeException('Verified Web Disk API mapping is missing a required account field.');
            }
        }

        return [$operation, $url, $parameters];
    }

    private function request(string $url, array $parameters): array
    {
        // Underlying server end-user API authentication: credentials in POST
        // form data, never the URL. No panel password or root access needed.
        $parameters['apiuser'] = config('user_storage.encoredisk.username');
        $parameters['apikey'] = config('user_storage.encoredisk.api_key');
        $timeout = (int) config('user_storage.encoredisk.timeout', 30);
        if ($timeout < 1 || $timeout > 60) {
            throw new RuntimeException('Invalid Web Disk API timeout.');
        }

        try {
            $response = Http::withHeaders(['Accept' => 'application/json'])
                ->withOptions(['verify' => true, 'allow_redirects' => false])
                ->timeout($timeout)
                ->asForm()
                ->post($url, $parameters);
        } catch (\Throwable $exception) {
            // Do not propagate transport exception text or request bodies:
            // these may include API keys or account passwords.
            throw new RuntimeException('Unable to reach Web Disk API; check HTTPS, network and API key IP restrictions.');
        }

        if (!$response->successful()) {
            throw new RuntimeException('Web Disk API returned HTTP ' . $response->status() . '.');
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            throw new RuntimeException('Web Disk API returned invalid JSON.');
        }

        // A success-looking field alongside an explicit API error is not success.
        if (!empty($payload['error']) || !empty($payload['errors'])) {
            throw new RuntimeException('The Web Disk service reported an API error. Review the operation mapping on the server.');
        }
        return $payload;
    }

    private function readPath(array $payload, $path, $default)
    {
        $current = $payload;

        foreach (explode('.', $path) as $part) {
            if (!is_array($current) || !array_key_exists($part, $current)) {
                return $default;
            }
            $current = $current[$part];
        }

        return $current;
    }
}
