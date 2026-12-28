<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class CpanelWebDiskService
{
    public function isConfigured()
    {
        return (bool) (
            config('user_storage.driver') === 'cpanel'
            && config('user_storage.cpanel.host')
            && config('user_storage.cpanel.username')
            && config('user_storage.cpanel.api_token')
            && config('user_storage.cpanel.domain')
        );
    }

    public function createAccount($username, $password, $homedir, $permissions, $realName = null, $alternateEmail = null)
    {
        return $this->call('UserManager', 'create_user', [
            'username' => $username,
            'domain' => config('user_storage.cpanel.domain'),
            'password' => $password,
            'real_name' => $realName,
            'alternate_email' => $alternateEmail,
            'services.webdisk.enabled' => 1,
            'services.webdisk.homedir' => $homedir,
            'services.webdisk.perms' => $this->permissionCode($permissions),
        ]);
    }

    public function setPassword($account, $password)
    {
        return $this->call('WebDisk', 'set_password', [
            'user' => $account,
            'password' => $password,
        ]);
    }

    public function setPermissions($account, $permissions)
    {
        return $this->call('WebDisk', 'set_permissions', [
            'user' => $account,
            'perms' => $this->permissionCode($permissions),
        ]);
    }

    public function setHomeDirectory($account, $homedir)
    {
        return $this->call('WebDisk', 'set_homedir', [
            'user' => $account,
            'homedir' => $homedir,
        ]);
    }

    public function deleteAccount($account)
    {
        return $this->call('WebDisk', 'delete_user', [
            'user' => $account,
        ]);
    }

    public function accountName($username)
    {
        if (strpos($username, '@') !== false) {
            return $username;
        }

        return $username . '@' . config('user_storage.cpanel.domain');
    }

    private function permissionCode($permissions)
    {
        return $permissions === 'read_only' ? 'ro' : 'rw';
    }

    private function call($module, $function, array $parameters)
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('cPanel Web Disk API is not configured.');
        }

        $host = rtrim(config('user_storage.cpanel.host'), '/');
        if (strpos($host, 'http://') !== 0 && strpos($host, 'https://') !== 0) {
            $host = 'https://' . $host;
        }

        if (parse_url($host, PHP_URL_PORT) === null) {
            $host .= ':' . config('user_storage.cpanel.port', 2083);
        }

        $url = $host . '/execute/' . $module . '/' . $function;
        $authorization = 'cpanel '
            . config('user_storage.cpanel.username')
            . ':'
            . config('user_storage.cpanel.api_token');

        $parameters = array_filter($parameters, function ($value) {
            return $value !== null && $value !== '';
        });

        $response = Http::withHeaders([
                'Authorization' => $authorization,
                'Accept' => 'application/json',
            ])
            ->withOptions([
                'verify' => (bool) config('user_storage.cpanel.verify_ssl', true),
            ])
            ->timeout((int) config('user_storage.cpanel.timeout', 30))
            ->asForm()
            ->post($url, $parameters);

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new RuntimeException(
                'cPanel API returned an invalid response (HTTP ' . $response->status() . ').'
            );
        }

        $result = $this->responseResult($payload);
        $message = $this->responseMessage($payload);

        if (!$response->successful()) {
            throw new RuntimeException(
                'cPanel API returned HTTP ' . $response->status()
                . ($message ? ': ' . $message : '.')
            );
        }

        $status = $this->responseStatus($payload, $result);

        if ($status !== 1) {
            throw new RuntimeException(
                $message ?: 'cPanel rejected the operation. ' . $this->responseShape($payload)
            );
        }

        return isset($result['data']) ? $result['data'] : [];
    }

    private function responseResult(array $payload)
    {
        if (isset($payload['result']) && is_array($payload['result'])) {
            return $payload['result'];
        }

        if (isset($payload['cpanelresult']) && is_array($payload['cpanelresult'])) {
            return $payload['cpanelresult'];
        }

        return $payload;
    }

    private function responseStatus(array $payload, array $result)
    {
        $candidates = [
            isset($result['status']) ? $result['status'] : null,
            isset($result['metadata']['result']) ? $result['metadata']['result'] : null,
            isset($result['event']['result']) ? $result['event']['result'] : null,
            isset($payload['status']) ? $payload['status'] : null,
            isset($payload['metadata']['result']) ? $payload['metadata']['result'] : null,
            isset($payload['cpanelresult']['event']['result']) ? $payload['cpanelresult']['event']['result'] : null,
        ];

        foreach ($candidates as $candidate) {
            if ($candidate !== null && $candidate !== '') {
                return (int) $candidate;
            }
        }

        return null;
    }

    private function responseMessage(array $payload)
    {
        $messages = [];
        $this->collectResponseMessages($payload, $messages);

        return implode(' ', array_values(array_unique($messages)));
    }

    private function collectResponseMessages(array $values, array &$messages)
    {
        $messageKeys = [
            'error',
            'errors',
            'message',
            'messages',
            'warning',
            'warnings',
            'reason',
            'statusmsg',
            'status_message',
        ];

        foreach ($values as $key => $value) {
            if (in_array(strtolower((string) $key), $messageKeys, true)) {
                $this->collectMessages($value, $messages);
            }

            if (is_array($value)) {
                $this->collectResponseMessages($value, $messages);
            }
        }
    }

    private function collectMessages($value, array &$messages)
    {
        if (is_string($value) || is_numeric($value)) {
            $message = trim((string) $value);

            if ($message !== '') {
                $messages[] = $message;
            }

            return;
        }

        if (is_array($value)) {
            foreach ($value as $nestedValue) {
                $this->collectMessages($nestedValue, $messages);
            }
        }
    }

    private function responseShape(array $payload)
    {
        if ($payload === []) {
            return 'The API returned an empty JSON response.';
        }

        $topLevelKeys = implode(', ', array_keys($payload));
        $resultKeys = [];

        if (isset($payload['result']) && is_array($payload['result'])) {
            $resultKeys = array_keys($payload['result']);
        } elseif (isset($payload['cpanelresult']) && is_array($payload['cpanelresult'])) {
            $resultKeys = array_keys($payload['cpanelresult']);
        }

        return 'Response keys: [' . $topLevelKeys . ']'
            . ($resultKeys ? '; result keys: [' . implode(', ', $resultKeys) . '].' : '.');
    }
}
