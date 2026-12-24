<?php

namespace App\Console\Commands;

use App\Http\Controllers\QuickBooksController;
use App\Models\QuickbooksToken;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class AutoSyncQuickBooksCommand extends Command
{
    protected $signature = 'quickbooks:auto-sync';

    protected $description = 'Automatically import payment records into QuickBooks';

    public function handle(
        QuickBooksController $controller
    ): int {

        try {

            /*
            |--------------------------------------------------------------------------
            | Load Saved QuickBooks Token
            |--------------------------------------------------------------------------
            */

            $quickbooksToken = QuickbooksToken::find(1);

            if (!$quickbooksToken) {
                $this->error(
                    'QuickBooks token not found. Please connect QuickBooks first.'
                );

                return self::FAILURE;
            }

            if (!$quickbooksToken->realm_id) {
                $this->error(
                    'QuickBooks realm ID not found. Please reconnect QuickBooks.'
                );

                return self::FAILURE;
            }

            if (!$quickbooksToken->refresh_token) {
                $this->error(
                    'QuickBooks refresh token not found. Please reconnect QuickBooks.'
                );

                return self::FAILURE;
            }

            /*
            |--------------------------------------------------------------------------
            | Refresh Access Token Before Auto Sync
            |--------------------------------------------------------------------------
            */

            if (
                !$quickbooksToken->access_token ||
                !$quickbooksToken->access_token_expires_at ||
                now()->greaterThanOrEqualTo(
                    $quickbooksToken->access_token_expires_at
                        ->subMinutes(5)
                )
            ) {
                $quickbooksToken = $this->refreshQuickBooksToken(
                    $quickbooksToken
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Put Tokens Into Session For Existing QuickBooksService
            |--------------------------------------------------------------------------
            */

            session([
                'quickbooks.access_token' =>
                    $quickbooksToken->access_token,

                'quickbooks.refresh_token' =>
                    $quickbooksToken->refresh_token,

                'quickbooks.realm_id' =>
                    $quickbooksToken->realm_id,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Run Auto Sync
            |--------------------------------------------------------------------------
            */

            $result = $controller->AutoSyncToQuickbook();

            /*
            |--------------------------------------------------------------------------
            | Save New Session Tokens If Service Refreshed Them
            |--------------------------------------------------------------------------
            */

            $quickbooksToken->update([
                'access_token' =>
                    session('quickbooks.access_token')
                    ?: $quickbooksToken->access_token,

                'refresh_token' =>
                    session('quickbooks.refresh_token')
                    ?: $quickbooksToken->refresh_token,

                'realm_id' =>
                    session('quickbooks.realm_id')
                    ?: $quickbooksToken->realm_id,
            ]);

            $this->table(
                [
                    'Scanned',
                    'Imported',
                    'Skipped',
                    'Failed',
                    'Email Sent',
                ],
                [[
                    $result['scanned'] ?? 0,
                    $result['imported'] ?? 0,
                    $result['skipped'] ?? 0,
                    $result['failed'] ?? 0,
                    !empty($result['email_sent'])
                        ? 'Yes'
                        : 'No',
                ]]
            );

            return ($result['failed'] ?? 0) > 0
                ? self::FAILURE
                : self::SUCCESS;

        } catch (Throwable $exception) {

            report($exception);

            $this->error(
                $exception->getMessage()
            );

            return self::FAILURE;
        }
    }

    private function refreshQuickBooksToken(
        QuickbooksToken $quickbooksToken
    ): QuickbooksToken {

        $response = Http::asForm()
            ->withHeaders([
                'Authorization' => 'Basic ' . base64_encode(
                    config('services.qbo.client_id')
                    . ':'
                    . config('services.qbo.client_secret')
                ),
                'Accept' => 'application/json',
            ])
            ->post(
                'https://oauth.platform.intuit.com/oauth2/v1/tokens/bearer',
                [
                    'grant_type' => 'refresh_token',
                    'refresh_token' =>
                        $quickbooksToken->refresh_token,
                ]
            );

        $data = $response->json();

        if (!$response->successful()) {
            throw new \Exception(
                'QuickBooks token refresh failed: '
                . json_encode($data)
            );
        }

        if (empty($data['access_token'])) {
            throw new \Exception(
                'QuickBooks access token not returned.'
            );
        }

        $quickbooksToken->update([
            'access_token' => $data['access_token'],

            'refresh_token' =>
                $data['refresh_token']
                ?? $quickbooksToken->refresh_token,

            'access_token_expires_at' => now()->addSeconds(
                $data['expires_in'] ?? 3600
            ),
        ]);

        return $quickbooksToken->fresh();
    }
}
