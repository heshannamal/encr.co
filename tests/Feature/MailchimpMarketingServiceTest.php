<?php

namespace Tests\Feature;

use App\Services\MailchimpMarketingService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailchimpMarketingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.mailchimp.api_key' => 'development-key-us21',
        ]);
    }

    public function test_ping_can_be_tested_without_real_mailchimp(): void
    {
        Http::fake([
            'https://us21.api.mailchimp.com/3.0/ping' => Http::response([
                'health_status' => "Everything's Chimpy!",
            ], 200),
        ]);

        $service = new MailchimpMarketingService();

        $result = $service->ping();

        $this->assertSame("Everything's Chimpy!", $result['health_status']);

        Http::assertSent(function ($request) {
            return $request->method() === 'GET'
                && $request->url() === 'https://us21.api.mailchimp.com/3.0/ping';
        });
    }

    public function test_member_update_payload_can_be_verified_locally(): void
    {
        $listId = 'test-list';
        $email = 'customer@example.com';
        $hash = md5(strtolower($email));

        Http::fake([
            "https://us21.api.mailchimp.com/3.0/lists/{$listId}/members/{$hash}" => Http::response([
                'id' => $hash,
                'email_address' => $email,
                'status' => 'subscribed',
            ], 200),
        ]);

        $service = new MailchimpMarketingService();

        $service->updateMember($listId, $hash, [
            'email_address' => $email,
            'status' => 'subscribed',
            'merge_fields' => [
                'FNAME' => 'Test',
                'LNAME' => 'Customer',
            ],
        ]);

        Http::assertSent(function ($request) use ($listId, $hash) {
            $data = $request->data();

            return $request->method() === 'PATCH'
                && $request->url() === "https://us21.api.mailchimp.com/3.0/lists/{$listId}/members/{$hash}"
                && ($data['status'] ?? null) === 'subscribed'
                && data_get($data, 'merge_fields.FNAME') === 'Test';
        });
    }

    public function test_campaign_test_email_request_can_be_verified_without_sending(): void
    {
        $campaignId = 'draft-campaign';

        Http::fake([
            "https://us21.api.mailchimp.com/3.0/campaigns/{$campaignId}/actions/test"
                => Http::response('', 204),
        ]);

        $service = new MailchimpMarketingService();

        $service->sendCampaignTest(
            $campaignId,
            ['developer@example.com'],
            'html'
        );

        Http::assertSent(function ($request) use ($campaignId) {
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->url() === "https://us21.api.mailchimp.com/3.0/campaigns/{$campaignId}/actions/test"
                && ($data['send_type'] ?? null) === 'html'
                && ($data['test_emails'][0] ?? null) === 'developer@example.com';
        });
    }
}
