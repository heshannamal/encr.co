<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class USPSService
{
    protected string $oauthUrl;
    protected string $paymentUrl;
    protected string $apiUrl;

    protected ?string $clientId;
    protected ?string $clientSecret;

    public function __construct()
    {
        /*
         * Local/Test:
         * USPS_OAUTH_URL=https://apis.usps.com
         * USPS_PAYMENT_URL=https://apis.usps.com
         * USPS_API_URL=https://apis-tem.usps.com
         *
         * Live:
         * USPS_OAUTH_URL=https://apis.usps.com
         * USPS_PAYMENT_URL=https://apis.usps.com
         * USPS_API_URL=https://apis.usps.com
         */

        $this->oauthUrl = rtrim(config('services.usps.oauth_url'), '/');
        $this->paymentUrl = rtrim(config('services.usps.payment_url'), '/');
        $this->apiUrl = rtrim(config('services.usps.api_url'), '/');

        $this->clientId = config('services.usps.consumer_key');
        $this->clientSecret = config('services.usps.consumer_secret');
    }

    public function getAccessToken(): string
    {
        if (empty($this->clientId) || empty($this->clientSecret)) {
            throw new Exception('USPS Consumer Key or Consumer Secret is missing. Check .env and config/services.php.');
        }

        $cacheKey = 'usps_access_token_' . md5($this->oauthUrl . '_' . $this->clientId);

        return Cache::remember($cacheKey, now()->addMinutes(430), function () {
            $url = $this->oauthUrl . '/oauth2/v3/token';

            $response = Http::acceptJson()
                ->asJson()
                ->post($url, [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ]);

            if (!$response->successful()) {
                Log::error('USPS OAuth failed', [
                    'url' => $url,
                    'status' => $response->status(),
                    'body_json' => $response->json(),
                    'body_raw' => $response->body(),
                    'consumer_key_exists' => !empty($this->clientId),
                    'consumer_secret_exists' => !empty($this->clientSecret),
                ]);

                throw new Exception('USPS OAuth failed. Status: ' . $response->status() . ' Body: ' . $response->body());
            }

            $json = $response->json();

            Log::info('USPS OAuth success', [
                'url' => $url,
                'token_type' => $json['token_type'] ?? null,
                'expires_in' => $json['expires_in'] ?? null,
                'scope' => $json['scope'] ?? null,
            ]);

            if (empty($json['access_token'])) {
                throw new Exception('USPS OAuth succeeded but access_token is missing. Body: ' . $response->body());
            }

            return $json['access_token'];
        });
    }

    public function getDomesticRates(array $data): array
    {
        $token = $this->getAccessToken();

        $url = $this->apiUrl . '/prices/v3/base-rates/search';

        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->post($url, $data);

        if (!$response->successful()) {
            Log::error('USPS rate request failed', [
                'url' => $url,
                'status' => $response->status(),
                'body_json' => $response->json(),
                'body_raw' => $response->body(),
                'payload' => $data,
            ]);

            throw new Exception('Unable to get USPS shipping rates. Status: ' . $response->status() . ' Body: ' . $response->body());
        }

        return $response->json();
    }

    public function getPaymentAuthorizationToken(): string
    {
        $crid = config('services.usps.crid');
        $mid = config('services.usps.mid');
        $manifestMid = config('services.usps.manifest_mid');
        $accountType = config('services.usps.account_type', 'EPS');
        $accountNumber = config('services.usps.account_number');

        if (empty($crid) || empty($mid) || empty($manifestMid) || empty($accountType) || empty($accountNumber)) {
            throw new Exception('USPS payment details missing. Check USPS_CRID, USPS_MID, USPS_MANIFEST_MID, USPS_ACCOUNT_TYPE, USPS_ACCOUNT_NUMBER.');
        }

        $cacheKey = 'usps_payment_authorization_token_' . md5(
            $this->paymentUrl . '_' . $crid . '_' . $mid . '_' . $accountNumber
        );

        return Cache::remember($cacheKey, now()->addMinutes(470), function () use (
            $crid,
            $mid,
            $manifestMid,
            $accountType,
            $accountNumber
        ) {
            $token = $this->getAccessToken();

            $payload = [
                'roles' => [
                    [
                        'roleName' => 'PAYER',
                        'CRID' => $crid,
                        'MID' => $mid,
                        'manifestMID' => $manifestMid,
                        'accountType' => $accountType,
                        'accountNumber' => $accountNumber,
                    ],
                    [
                        'roleName' => 'LABEL_OWNER',
                        'CRID' => $crid,
                        'MID' => $mid,
                        'manifestMID' => $manifestMid,
                        'accountType' => $accountType,
                        'accountNumber' => $accountNumber,
                    ],
                ],
            ];

            $url = $this->paymentUrl . '/payments/v3/payment-authorization';

            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::error('USPS payment authorization failed', [
                    'url' => $url,
                    'status' => $response->status(),
                    'body_json' => $response->json(),
                    'body_raw' => $response->body(),
                    'payload' => $payload,
                ]);

                throw new Exception('USPS Payment Authorization failed. Status: ' . $response->status() . ' Body: ' . $response->body());
            }

            $json = $response->json();

            Log::info('USPS payment authorization success', [
                'url' => $url,
                'response_keys' => array_keys($json ?? []),
            ]);

            if (empty($json['paymentAuthorizationToken'])) {
                throw new Exception('USPS paymentAuthorizationToken missing. Body: ' . $response->body());
            }

            return $json['paymentAuthorizationToken'];
        });
    }

    public function createDomesticLabel(array $labelData): array
    {
        $token = $this->getAccessToken();
        $paymentToken = $this->getPaymentAuthorizationToken();

        $url = $this->apiUrl . '/labels/v3/label';

        $response = Http::withToken($token)
            ->withHeaders([
                'X-Payment-Authorization-Token' => $paymentToken,
            ])
            ->asJson()
            ->post($url, $labelData);

        if (!$response->successful()) {
            Log::error('USPS label creation failed', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),

                // Do not log the complete payload because it contains
                // customer names, addresses, phone numbers and email addresses.
            ]);

            throw new Exception(
                'USPS label creation failed. Status: ' .
                $response->status() .
                ' Body: ' .
                $response->body()
            );
        }

        return $this->parseDomesticLabelResponse(
            $response->body(),
            (string) $response->header('Content-Type')
        );
    }

    private function parseDomesticLabelResponse(
        string $responseBody,
        string $contentType
    ): array {
        if (!preg_match('/boundary="?([^";]+)"?/i', $contentType, $matches)) {
            throw new Exception(
                'USPS label response boundary is missing. Content-Type: ' .
                $contentType
            );
        }

        $boundary = '--' . $matches[1];
        $parts = explode($boundary, $responseBody);

        $metadata = null;
        $pdfContent = null;

        foreach ($parts as $part) {
            $part = ltrim($part, "\r\n");

            if ($part === '' || str_starts_with($part, '--')) {
                continue;
            }

            $sections = preg_split("/\r\n\r\n|\n\n/", $part, 2);

            if (!$sections || count($sections) !== 2) {
                continue;
            }

            [$rawHeaders, $content] = $sections;

            // Remove only the multipart line ending.
            $content = preg_replace("/\r\n$/", '', $content, 1);

            if (str_contains($rawHeaders, 'name="labelMetadata"')) {
                $decodedMetadata = json_decode(trim($content), true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception(
                        'Unable to decode USPS label metadata: ' .
                        json_last_error_msg()
                    );
                }

                $metadata = $decodedMetadata;
            }

            if (str_contains($rawHeaders, 'name="labelImage"')) {
                $pdfContent = $content;
            }
        }

        if (empty($metadata)) {
            throw new Exception('USPS label metadata was not found.');
        }

        if (empty($pdfContent) || !str_starts_with($pdfContent, '%PDF-')) {
            throw new Exception('USPS label PDF was not found.');
        }

        $trackingNumber = $metadata['trackingNumber'] ?? null;

        if (empty($trackingNumber)) {
            throw new Exception('USPS tracking number was not returned.');
        }

        $filename = preg_replace(
            '/[^A-Za-z0-9_-]/',
            '',
            $trackingNumber
        ) . '.pdf';

        $relativePath = 'usps-labels/' . $filename;

        Storage::disk('public')->put($relativePath, $pdfContent);

        return [
            'trackingNumber' => $trackingNumber,
            'postage' => $metadata['postage'] ?? null,
            'labelMetadata' => $metadata,
            'labelPath' => $relativePath,
            'labelUrl' => Storage::disk('public')->url($relativePath),
        ];
    }

    public function clearTokens(): void
    {
        Cache::forget('usps_access_token');

        foreach ([
            'usps_access_token_' . md5($this->oauthUrl . '_' . $this->clientId),
            'usps_payment_authorization_token_' . md5(
                $this->paymentUrl . '_' .
                config('services.usps.crid') . '_' .
                config('services.usps.mid') . '_' .
                config('services.usps.account_number')
            ),
        ] as $key) {
            Cache::forget($key);
        }
    }
}
