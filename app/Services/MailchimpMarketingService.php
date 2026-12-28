<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MailchimpMarketingService
{
    protected string $apiKey;
    protected string $serverPrefix;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = trim((string) config('services.mailchimp.api_key'));
        $this->serverPrefix = $this->serverPrefixFromApiKey($this->apiKey);
        $this->baseUrl = $this->serverPrefix !== ''
            ? "https://{$this->serverPrefix}.api.mailchimp.com/3.0"
            : '';
    }

    public function configured(): bool
    {
        return $this->apiKey !== '' && $this->serverPrefix !== '';
    }

    public function serverPrefix(): string
    {
        return $this->serverPrefix;
    }

    public function ping(): array
    {
        return $this->request('GET', '/ping');
    }

    public function defaultAudienceId(): ?string
    {
        return Cache::remember('mailchimp.default_audience_id', now()->addMinutes(10), function () {
            $response = $this->listAudiences(['count' => 1, 'offset' => 0]);
            return $response['lists'][0]['id'] ?? null;
        });
    }

    public function listAudiences(array $params = []): array
    {
        return $this->request('GET', '/lists', array_merge([
            'count' => 100,
            'offset' => 0,
        ], $params));
    }

    public function createAudience(array $payload): array
    {
        $audience = $this->request(
            'POST',
            '/lists',
            $payload
        );

        Cache::forget('mailchimp.default_audience_id');

        return $audience;
    }

    public function getAudience(string $listId): array
    {
        return $this->request('GET', "/lists/{$listId}");
    }

    /* -----------------------------------------------------------------
     | Contacts / members
     * ----------------------------------------------------------------- */

    public function listMembers(string $listId, array $params = []): array
    {
        return $this->request('GET', "/lists/{$listId}/members", array_merge([
            'count' => 100,
            'offset' => 0,
            'sort_field' => 'last_changed',
            'sort_dir' => 'DESC',
        ], $params));
    }

    public function searchMembers(string $query, ?string $listId = null): array
    {
        $params = ['query' => trim($query)];
        if ($listId) {
            $params['list_id'] = $listId;
        }
        return $this->request('GET', '/search-members', $params);
    }

    public function getMember(string $listId, string $emailOrHash): array
    {
        $hash = str_contains($emailOrHash, '@')
            ? $this->subscriberHash($emailOrHash)
            : $emailOrHash;

        return $this->request('GET', "/lists/{$listId}/members/{$hash}");
    }

    public function upsertMember(string $listId, string $email, array $data = []): array
    {
        $hash = $this->subscriberHash($email);

        $payload = [
            'email_address' => trim($email),
            'status_if_new' => $data['status_if_new'] ?? 'pending',
            'merge_fields' => $data['merge_fields'] ?? [],
        ];

        foreach (['status', 'email_type', 'language', 'vip', 'interests'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }

        $path = "/lists/{$listId}/members/{$hash}";
        if (!empty($data['skip_merge_validation'])) {
            $path .= '?skip_merge_validation=true';
        }

        return $this->request('PUT', $path, $payload);
    }

    public function updateMember(string $listId, string $subscriberHash, array $data): array
    {
        return $this->request('PATCH', "/lists/{$listId}/members/{$subscriberHash}", $data);
    }

    public function archiveMember(string $listId, string $subscriberHash): array
    {
        return $this->request('DELETE', "/lists/{$listId}/members/{$subscriberHash}");
    }

    public function permanentlyDeleteMember(string $listId, string $subscriberHash): array
    {
        return $this->request('POST', "/lists/{$listId}/members/{$subscriberHash}/actions/delete-permanent");
    }

    public function listMemberTags(string $listId, string $subscriberHash): array
    {
        return $this->request('GET', "/lists/{$listId}/members/{$subscriberHash}/tags", [
            'count' => 1000,
        ]);
    }

    public function changeMemberTags(string $listId, string $subscriberHash, array $activate = [], array $deactivate = []): array
    {
        $tags = [];

        foreach ($activate as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = ['name' => $tag, 'status' => 'active'];
            }
        }

        foreach ($deactivate as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = ['name' => $tag, 'status' => 'inactive'];
            }
        }

        if (!$tags) {
            return [];
        }

        return $this->request('POST', "/lists/{$listId}/members/{$subscriberHash}/tags", [
            'tags' => $tags,
        ]);
    }

    public function listMemberNotes(string $listId, string $subscriberHash): array
    {
        return $this->request('GET', "/lists/{$listId}/members/{$subscriberHash}/notes", [
            'count' => 100,
            'sort_field' => 'updated_at',
            'sort_dir' => 'DESC',
        ]);
    }

    public function addMemberNote(string $listId, string $subscriberHash, string $note): array
    {
        return $this->request('POST', "/lists/{$listId}/members/{$subscriberHash}/notes", [
            'note' => $note,
        ]);
    }

    public function updateMemberNote(string $listId, string $subscriberHash, string $noteId, string $note): array
    {
        return $this->request('PATCH', "/lists/{$listId}/members/{$subscriberHash}/notes/{$noteId}", [
            'note' => $note,
        ]);
    }

    public function deleteMemberNote(string $listId, string $subscriberHash, string $noteId): array
    {
        return $this->request('DELETE', "/lists/{$listId}/members/{$subscriberHash}/notes/{$noteId}");
    }

    public function listMemberActivity(string $listId, string $subscriberHash): array
    {
        /*
         * The /activity endpoint returns the member's latest 50 email events
         * using the stable action/title/timestamp fields used by the UI.
         */
        return $this->request(
            'GET',
            "/lists/{$listId}/members/{$subscriberHash}/activity"
        );
    }

    public function listMemberEvents(string $listId, string $subscriberHash): array
    {
        return $this->request('GET', "/lists/{$listId}/members/{$subscriberHash}/events", [
            'count' => 50,
        ]);
    }

    public function addMemberEvent(string $listId, string $subscriberHash, string $name, array $properties = []): array
    {
        $payload = ['name' => $name];
        if ($properties) {
            $payload['properties'] = $properties;
        }

        return $this->request('POST', "/lists/{$listId}/members/{$subscriberHash}/events", $payload);
    }

    public function listMergeFields(string $listId): array
    {
        return $this->request('GET', "/lists/{$listId}/merge-fields", ['count' => 100]);
    }

    public function ensureStandardMergeFields(string $listId): void
    {
        $response = $this->listMergeFields($listId);
        $existing = collect($response['merge_fields'] ?? [])
            ->pluck('tag')
            ->map(fn ($tag) => strtoupper((string) $tag))
            ->all();

        $wanted = [
            'TYPE' => 'Contact Type',
            'PLATFORM' => 'Platform',
            'SPORT' => 'Sport',
            'STATE' => 'State',
        ];

        foreach ($wanted as $tag => $name) {
            if (!in_array($tag, $existing, true)) {
                $this->request('POST', "/lists/{$listId}/merge-fields", [
                    'name' => $name,
                    'type' => 'text',
                    'tag' => $tag,
                    'required' => false,
                    'public' => false,
                ]);
            }
        }
    }

    /**
     * Ensure the optional Encore contact fields used by subscriber/system-contact sync.
     *
     * These are custom audience merge fields in Mailchimp. Creation is best-effort:
     * if the account has reached its merge-field limit, syncing still continues using
     * the fields that already exist.
     */
    public function ensureEncoreContactMergeFields(string $listId): array
    {
        $wanted = [
            'SPORT' => 'Sport',
            'STATE' => 'State',
        ];

        $response = $this->listMergeFields($listId);
        $existing = collect($response['merge_fields'] ?? [])
            ->pluck('tag')
            ->map(fn ($tag) => strtoupper(trim((string) $tag)))
            ->filter()
            ->all();

        foreach ($wanted as $tag => $name) {
            if (in_array($tag, $existing, true)) {
                continue;
            }

            try {
                $this->request('POST', "/lists/{$listId}/merge-fields", [
                    'name' => $name,
                    'type' => 'text',
                    'tag' => $tag,
                    'required' => false,
                    'public' => false,
                ]);
            } catch (RuntimeException) {
                // Optional field creation must never block a contact sync.
            }
        }

        return $this->listMergeFields($listId)['merge_fields'] ?? [];
    }

    /* -----------------------------------------------------------------
     | Segments / tags
     * ----------------------------------------------------------------- */

    public function listSegments(string $listId, array $params = []): array
    {
        return $this->request('GET', "/lists/{$listId}/segments", array_merge([
            'count' => 1000,
            'offset' => 0,
        ], $params));
    }

    public function getSegment(string $listId, string $segmentId): array
    {
        return $this->request('GET', "/lists/{$listId}/segments/{$segmentId}");
    }

    public function createSegment(string $listId, array $payload): array
    {
        return $this->request('POST', "/lists/{$listId}/segments", $payload);
    }

    public function updateSegment(string $listId, string $segmentId, array $payload): array
    {
        return $this->request('PATCH', "/lists/{$listId}/segments/{$segmentId}", $payload);
    }

    public function deleteSegment(string $listId, string $segmentId): array
    {
        return $this->request('DELETE', "/lists/{$listId}/segments/{$segmentId}");
    }

    public function listSegmentMembers(string $listId, string $segmentId, array $params = []): array
    {
        return $this->request('GET', "/lists/{$listId}/segments/{$segmentId}/members", array_merge([
            'count' => 1000,
            'offset' => 0,
            'include_cleaned' => true,
            'include_transactional' => true,
            'include_unsubscribed' => true,
        ], $params));
    }

    public function listAllSegmentMembers(string $listId, string $segmentId): array
    {
        $all = [];
        $offset = 0;
        $count = 1000;
        $total = null;

        do {
            $page = $this->listSegmentMembers($listId, $segmentId, [
                'count' => $count,
                'offset' => $offset,
            ]);

            $members = $page['members'] ?? [];
            $all = array_merge($all, $members);
            $total = $page['total_items'] ?? count($all);
            $offset += $count;
        } while (count($all) < $total && count($members) > 0);

        return $all;
    }

    public function addSegmentMember(string $listId, string $segmentId, string $email): array
    {
        return $this->request('POST', "/lists/{$listId}/segments/{$segmentId}/members", [
            'email_address' => trim($email),
        ]);
    }

    public function removeSegmentMember(string $listId, string $segmentId, string $subscriberHash): array
    {
        return $this->request('DELETE', "/lists/{$listId}/segments/{$segmentId}/members/{$subscriberHash}");
    }

    public function batchSegmentMembers(string $listId, string $segmentId, array $emailsToAdd = [], array $emailsToRemove = []): array
    {
        return $this->request('POST', "/lists/{$listId}/segments/{$segmentId}", [
            'members_to_add' => array_values(array_unique($emailsToAdd)),
            'members_to_remove' => array_values(array_unique($emailsToRemove)),
        ]);
    }

    /* -----------------------------------------------------------------
     | Templates / template folders
     * ----------------------------------------------------------------- */

    public function listTemplates(array $params = []): array
    {
        return $this->request('GET', '/templates', array_merge([
            'count' => 1000,
            'offset' => 0,
            'type' => 'user',
        ], $params));
    }

    public function getTemplate(int|string $templateId): array
    {
        return $this->request('GET', "/templates/{$templateId}");
    }

    public function getTemplateDefaultContent(int|string $templateId): array
    {
        return $this->request('GET', "/templates/{$templateId}/default-content");
    }

    public function createTemplate(string $name, string $html, ?string $folderId = null): array
    {
        $payload = ['name' => $name, 'html' => $html];
        if ($folderId !== null && $folderId !== '') {
            $payload['folder_id'] = $folderId;
        }
        return $this->request('POST', '/templates', $payload);
    }

    public function updateTemplate(int|string $templateId, array $payload): array
    {
        return $this->request('PATCH', "/templates/{$templateId}", $payload);
    }

    public function deleteTemplate(int|string $templateId): array
    {
        return $this->request('DELETE', "/templates/{$templateId}");
    }

    public function listTemplateFolders(): array
    {
        return $this->request('GET', '/template-folders', ['count' => 1000]);
    }

    public function createTemplateFolder(string $name): array
    {
        return $this->request('POST', '/template-folders', ['name' => $name]);
    }

    public function updateTemplateFolder(string $folderId, string $name): array
    {
        return $this->request('PATCH', "/template-folders/{$folderId}", ['name' => $name]);
    }

    public function deleteTemplateFolder(string $folderId): array
    {
        return $this->request('DELETE', "/template-folders/{$folderId}");
    }

    /* -----------------------------------------------------------------
     | Campaigns
     * ----------------------------------------------------------------- */

    public function listCampaigns(array $params = []): array
    {
        return $this->request('GET', '/campaigns', array_merge([
            'count' => 100,
            'offset' => 0,
            'sort_field' => 'create_time',
            'sort_dir' => 'DESC',
        ], $params));
    }

    public function searchCampaigns(string $query): array
    {
        return $this->request('GET', '/search-campaigns', ['query' => trim($query)]);
    }

    public function getCampaign(string $campaignId): array
    {
        return $this->request('GET', "/campaigns/{$campaignId}");
    }

    public function createCampaign(array $payload): array
    {
        return $this->request('POST', '/campaigns', $payload);
    }

    public function updateCampaign(string $campaignId, array $payload): array
    {
        return $this->request('PATCH', "/campaigns/{$campaignId}", $payload);
    }

    public function deleteCampaign(string $campaignId): array
    {
        return $this->request('DELETE', "/campaigns/{$campaignId}");
    }

    public function getCampaignContent(string $campaignId): array
    {
        return $this->request('GET', "/campaigns/{$campaignId}/content");
    }

    public function setCampaignContent(string $campaignId, array $payload): array
    {
        return $this->request('PUT', "/campaigns/{$campaignId}/content", $payload);
    }

    public function getCampaignChecklist(string $campaignId): array
    {
        return $this->request('GET', "/campaigns/{$campaignId}/send-checklist");
    }

    public function sendCampaign(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/send");
    }

    public function scheduleCampaign(string $campaignId, string $utcIsoDateTime, bool $timewarp = false): array
    {
        $payload = ['schedule_time' => $utcIsoDateTime];
        if ($timewarp) {
            $payload['timewarp'] = true;
        }
        return $this->request('POST', "/campaigns/{$campaignId}/actions/schedule", $payload);
    }

    public function unscheduleCampaign(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/unschedule");
    }

    public function sendCampaignTest(string $campaignId, array $emails, string $sendType = 'html'): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/test", [
            'test_emails' => array_values(array_unique($emails)),
            'send_type' => $sendType,
        ]);
    }

    public function replicateCampaign(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/replicate");
    }

    public function resendCampaign(string $campaignId, string $shortcutType): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/create-resend", [
            'shortcut_type' => $shortcutType,
        ]);
    }

    public function cancelCampaignSend(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/cancel-send");
    }

    public function pauseRssCampaign(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/pause");
    }

    public function resumeRssCampaign(string $campaignId): array
    {
        return $this->request('POST', "/campaigns/{$campaignId}/actions/resume");
    }

    public function getCampaignReport(string $campaignId): array
    {
        return $this->request('GET', "/reports/{$campaignId}");
    }

    public function subscriberHash(string $email): string
    {
        return md5(strtolower(trim($email)));
    }

    /* -----------------------------------------------------------------
     | HTTP core
     * ----------------------------------------------------------------- */

    protected function request(string $method, string $uri, array $data = []): array
    {
        $this->assertConfigured();

        $client = Http::withToken($this->apiKey)
            ->acceptJson()
            ->asJson()
            ->timeout(45);

        $url = $this->baseUrl . $uri;
        $method = strtoupper($method);

        /** @var Response $response */
        if ($method === 'GET') {
            $response = $client->get($url, $data);
        } elseif ($method === 'POST') {
            $response = $client->post($url, $this->withoutNulls($data));
        } elseif ($method === 'PUT') {
            $response = $client->put($url, $this->withoutNulls($data));
        } elseif ($method === 'PATCH') {
            $response = $client->patch($url, $this->withoutNulls($data));
        } elseif ($method === 'DELETE') {
            $response = $client->delete($url, $this->withoutNulls($data));
        } else {
            throw new RuntimeException("Unsupported Mailchimp HTTP method: {$method}");
        }

        if (!$response->successful()) {
            $json = $response->json();
            $detail = $json['detail'] ?? $json['title'] ?? $response->body();
            $errors = $json['errors'] ?? null;

            if ($errors) {
                $detail .= ' | ' . json_encode($errors, JSON_UNESCAPED_SLASHES);
            }

            throw new RuntimeException(
                'Mailchimp API [' . $response->status() . '] ' . $detail
            );
        }

        if ($response->status() === 204 || trim($response->body()) === '') {
            return [];
        }

        return $response->json() ?: [];
    }

    protected function withoutNulls(array $data): array
    {
        return array_filter($data, static fn ($value) => $value !== null);
    }

    protected function assertConfigured(): void
    {
        if ($this->apiKey === '') {
            throw new RuntimeException('MAILCHIMP_API_KEY is missing from .env.');
        }

        if ($this->serverPrefix === '') {
            throw new RuntimeException(
                'Could not determine the Mailchimp server prefix from the API key. ' .
                'The API key must normally end with a suffix such as -us21.'
            );
        }
    }

    protected function serverPrefixFromApiKey(string $apiKey): string
    {
        if ($apiKey === '' || !preg_match('/-([a-z]{2}\d+)$/i', $apiKey, $matches)) {
            return '';
        }

        return strtolower($matches[1]);
    }
}
