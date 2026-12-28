<?php

namespace App\Http\Controllers;

use App\Models\SubscribeLog;
use App\Services\MailchimpMarketingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class MarketingController extends Controller
{
    public function __construct(
        protected MailchimpMarketingService $mailchimp
    ) {
    }

    /* =====================================================================
     | Dashboard
     * ===================================================================== */

    public function dashboard()
    {
        if (!auth()->user()->can('view marketing dashboard')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $data = [
            'audience' => null,
            'audiences' => [],
            'audienceId' => null,
            'campaigns' => [],
            'segments' => [],
            'templates' => [],
            'customers' => [],
            'contactCount' => 0,
            'subscribedCount' => 0,
            'recentOpenRate' => 0,
            'recentClickRate' => 0,
            'checkedAt' => now(),
            'error' => null,
        ];

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $listId = $this->mailchimp->defaultAudienceId();

            $data['audiences'] = $audiences;
            $data['audienceId'] = $listId;

            if ($listId) {
                $data['audience'] = $this->mailchimp->getAudience($listId);
                $data['segments'] = $this->mailchimp->listSegments($listId, ['count' => 6])['segments'] ?? [];
                $data['customers'] = $this->mailchimp->listMembers($listId, ['count' => 6])['members'] ?? [];

                $allMembers = $this->mailchimp->listMembers($listId, ['count' => 1, 'offset' => 0]);
                $subscribedMembers = $this->mailchimp->listMembers($listId, [
                    'count' => 1,
                    'offset' => 0,
                    'status' => 'subscribed',
                ]);

                $data['contactCount'] = (int) ($allMembers['total_items'] ?? 0);
                $data['subscribedCount'] = (int) ($subscribedMembers['total_items'] ?? 0);

                $stats = $data['audience']['stats'] ?? [];
                $data['recentOpenRate'] = (float) ($stats['open_rate'] ?? 0);
                $data['recentClickRate'] = (float) ($stats['click_rate'] ?? 0);
            }

            $campaigns = $this->mailchimp->listCampaigns(['count' => 6])['campaigns'] ?? [];

            foreach ($campaigns as &$campaign) {
                $campaign['_report'] = null;

                if (($campaign['status'] ?? '') === 'sent' && !empty($campaign['id'])) {
                    try {
                        $campaign['_report'] = $this->mailchimp->getCampaignReport($campaign['id']);
                    } catch (Throwable) {
                        $campaign['_report'] = null;
                    }
                }
            }
            unset($campaign);

            $data['campaigns'] = $campaigns;
            $data['templates'] = $this->mailchimp->listTemplates(['count' => 100])['templates'] ?? [];
        } catch (Throwable $e) {
            $data['error'] = $e->getMessage();
        }

        return view('pages.marketing.dashboard', compact('data'));
    }

    /* =====================================================================
     | Local subscribers
     * ===================================================================== */

    public function subscribers(Request $request)
    {
        if (!auth()->user()->can('view subscribers')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $subscribeLogModel = new SubscribeLog();
        $subscriberColumns = Schema::getColumnListing($subscribeLogModel->getTable());
        $query = SubscribeLog::query()->orderByDesc('id');

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search, $subscriberColumns) {
                $q->where('email', 'like', $search)
                    ->orWhere('platform', 'like', $search)
                    ->orWhere('sport', 'like', $search)
                    ->when(in_array('state', $subscriberColumns, true), fn ($q2) => $q2->orWhere('state', 'like', $search))
                    ->orWhere('parent_name', 'like', $search)
                    ->orWhere('player_name', 'like', $search)
                    ->orWhere('note', 'like', $search);
            });
        }

        if ($request->filled('sync_status') && in_array('mailchimp_synced_at', $subscriberColumns, true)) {
            if ($request->sync_status === 'synced') {
                $query->whereNotNull('mailchimp_synced_at');
            } elseif ($request->sync_status === 'unsynced') {
                $query->whereNull('mailchimp_synced_at');
            } else {
                $query->where('mailchimp_status', $request->sync_status);
            }
        }

        if ($request->filled('sport')) {
            $query->where('sport', $request->sport);
        }

        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));
        $subscribers = $query->paginate($perPage)->withQueryString();
        $sports = $this->activeSports();

        $audience = null;
        $audiences = [];
        $staticSegments = [];
        $selectedAudienceId = trim((string) $request->get('audience_id'));
        $mailchimpError = null;

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $listId = $selectedAudienceId ?: $this->mailchimp->defaultAudienceId();
            $selectedAudienceId = $listId ?: '';

            if ($listId) {
                $audience = $this->mailchimp->getAudience($listId);
                $segments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
                $staticSegments = array_values(array_filter(
                    $segments,
                    fn ($segment) => ($segment['type'] ?? '') === 'static'
                ));
            }
        } catch (Throwable $e) {
            $mailchimpError = $e->getMessage();
        }

        return view('pages.subscribers.index', compact(
            'subscribers',
            'audience',
            'audiences',
            'staticSegments',
            'selectedAudienceId',
            'mailchimpError',
            'sports',
            'perPage'
        ));
    }

    public function subscriberDetails(int $subscriberId)
    {
        if (!auth()->user()->can('view subscribers')) {
            return response()->json([
                'success' => false,
                'message' => 'Permission Not Granted!',
            ], 403);
        }

        try {
            $subscriber = SubscribeLog::findOrFail($subscriberId);
            if (!Schema::hasColumn($subscriber->getTable(), 'state')) {
                unset($validated['state']);
            }

            return response()->json([
                'success' => true,
                'subscriber' => $subscriber,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function subscriberUpdate(Request $request, int $subscriberId)
    {
        if (!auth()->user()->can('view subscribers')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'platform' => ['nullable', 'string', 'max:255'],
            'sport' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:100'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_cell' => ['nullable', 'string', 'max:255'],
            'player_name' => ['nullable', 'string', 'max:255'],
            'player_grade' => ['nullable', 'string', 'max:255'],
            'player_rec' => ['nullable', 'string', 'max:255'],
            'player_position' => ['nullable', 'string', 'max:255'],
            'player_years' => ['nullable', 'string', 'max:255'],
            'player_high_school' => ['nullable', 'string', 'max:255'],
            'player_youth_rec' => ['nullable', 'string', 'max:255'],
            'player_club' => ['nullable', 'string', 'max:255'],
            'other_comments' => ['nullable', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $subscriber = SubscribeLog::findOrFail($subscriberId);
            $emailChanged = strtolower(trim((string) $subscriber->email))
                !== strtolower(trim((string) $validated['email']));

            $subscriber->forceFill($validated);
            $subscriber->save();

            if ($emailChanged) {
                $this->updateSubscribeLogSyncColumnsByEmail($subscriber->email, [
                    'mailchimp_audience_id' => null,
                    'mailchimp_segment_id' => null,
                    'mailchimp_member_id' => null,
                    'mailchimp_subscriber_hash' => null,
                    'mailchimp_status' => null,
                    'mailchimp_rating' => null,
                    'mailchimp_last_changed_at' => null,
                    'mailchimp_synced_at' => null,
                    'mailchimp_sync_error' => null,
                ]);
            }

            return back()->with(
                'success',
                $emailChanged
                    ? 'Subscriber updated. Mailchimp sync status was reset because the email changed.'
                    : 'Subscriber updated.'
            );
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function syncSelectedSubscribers(Request $request)
    {
        if (!auth()->user()->can('view subscribers')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'segment_id' => ['nullable', 'string'],
            'subscriber_ids' => ['required', 'array', 'min:1'],
            'subscriber_ids.*' => ['integer', 'exists:subscribe_logs,id'],
        ]);

        $listId = trim((string) $validated['audience_id']);
        if ($listId === '') {
            return back()->with('error', 'Select a Mailchimp audience before syncing.');
        }

        $segmentId = trim((string) ($validated['segment_id'] ?? '')) ?: null;

        $subscribers = SubscribeLog::whereIn('id', $validated['subscriber_ids'])
            ->orderByDesc('id')
            ->get()
            ->filter(fn ($row) => filter_var($row->email, FILTER_VALIDATE_EMAIL))
            ->unique(fn ($row) => strtolower(trim((string) $row->email)))
            ->values();

        if ($subscribers->isEmpty()) {
            return back()->with('error', 'No selected row has a valid email address.');
        }

        $success = 0;
        $failed = 0;
        $errors = [];

        foreach ($subscribers as $subscriber) {
            try {
                $this->syncSubscribeLog($subscriber, $listId, $segmentId);
                $success++;
            } catch (Throwable $e) {
                $failed++;
                $errors[] = $subscriber->email . ': ' . $e->getMessage();
                $this->updateSubscribeLogSyncColumnsByEmail($subscriber->email, [
                    'mailchimp_sync_error' => $e->getMessage(),
                ]);
            }
        }

        $message = "{$success} unique subscriber(s) synced";
        if ($segmentId) {
            $message .= ' and added to the selected segment';
        }

        if ($failed > 0) {
            $message .= ", {$failed} failed. " . implode(' | ', array_slice($errors, 0, 3));
            return back()->with('warning', $message);
        }

        return back()->with('success', $message . '.');
    }

    public function syncSubscriber(Request $request, int $subscriberId)
    {
        if (!auth()->user()->can('view subscribers')) {
            return redirect()->back()->withError('Permission Not Granted!');
        }

        try {
            $listId = trim((string) $request->input('audience_id'));
            if ($listId === '') {
                throw new RuntimeException('Select a Mailchimp audience before syncing.');
            }

            $segmentId = trim((string) $request->input('segment_id')) ?: null;
            $this->syncSubscribeLog(SubscribeLog::findOrFail($subscriberId), $listId, $segmentId);

            return back()->with('success', 'Subscriber synced to Mailchimp.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* =====================================================================
     | System contacts
     * ===================================================================== */

    public function systemContacts(Request $request)
    {
        $this->requireMarketingAccess();

        $error = null;
        $contacts = collect();
        $columns = [];
        $audiences = [];
        $staticSegments = [];
        $selectedAudienceId = trim((string) $request->get('audience_id'));
        $sports = $this->activeSports();
        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));

        try {
            $modelClass = $this->systemContactModelClass();
            $model = new $modelClass();
            $columns = Schema::getColumnListing($model->getTable());

            if (!in_array('email', $columns, true)) {
                throw new RuntimeException('The project Contact model does not have an email column.');
            }

            $query = $modelClass::query()->orderByDesc($model->getKeyName());

            if ($request->filled('search')) {
                $needle = '%' . trim((string) $request->search) . '%';
                $searchable = array_values(array_intersect([
                    'email', 'first_name', 'last_name', 'company', 'company_name',
                    'phone', 'phone_no', 'sport', 'state', 'shipping_state',
                ], $columns));

                $query->where(function ($q) use ($searchable, $needle) {
                    foreach ($searchable as $index => $column) {
                        $index === 0
                            ? $q->where($column, 'like', $needle)
                            : $q->orWhere($column, 'like', $needle);
                    }
                });
            }

            if ($request->filled('sync_status') && in_array('mailchimp_synced_at', $columns, true)) {
                if ($request->sync_status === 'synced') {
                    $query->whereNotNull('mailchimp_synced_at');
                } elseif ($request->sync_status === 'unsynced') {
                    $query->whereNull('mailchimp_synced_at');
                } elseif (in_array('mailchimp_status', $columns, true)) {
                    $query->where('mailchimp_status', $request->sync_status);
                }
            }

            if ($request->filled('sport') && in_array('sport', $columns, true)) {
                $query->where('sport', $request->sport);
            }

            $contacts = $query->paginate($perPage)->withQueryString();

            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $listId = $selectedAudienceId ?: $this->mailchimp->defaultAudienceId();
            $selectedAudienceId = $listId ?: '';

            if ($listId) {
                $segments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
                $staticSegments = array_values(array_filter(
                    $segments,
                    fn ($segment) => ($segment['type'] ?? '') === 'static'
                ));
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            $contacts = new LengthAwarePaginator([], 0, $perPage, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        }

        return view('pages.marketing.system-contacts', compact(
            'contacts',
            'columns',
            'audiences',
            'staticSegments',
            'selectedAudienceId',
            'sports',
            'error',
            'perPage'
        ));
    }

    public function storeContacts(Request $request)
    {
        $this->requireMarketingAccess();

        $error = null;
        $contacts = collect();
        $columns = [];
        $audiences = [];
        $staticSegments = [];
        $selectedAudienceId = trim((string) $request->get('audience_id'));
        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));

        try {
            $modelClass = $this->storeContactModelClass();
            $model = new $modelClass();
            $columns = Schema::getColumnListing($model->getTable());

            if (!in_array('email', $columns, true)) {
                throw new RuntimeException(
                    'The project StoreCustomer model does not have an email column.'
                );
            }

            if (!in_array('mailchimp_synced', $columns, true)) {
                throw new RuntimeException(
                    'The StoreCustomer table does not have the mailchimp_synced column.'
                );
            }

            $query = $modelClass::query()
                ->orderByDesc($model->getKeyName());

            if ($request->filled('search')) {
                $needle = '%' . trim((string) $request->search) . '%';

                $searchable = array_values(array_intersect([
                    'email',
                    'first_name',
                    'last_name',
                    'street',
                    'city',
                    'state',
                    'country',
                    'postal_code',
                    'phone_number',
                ], $columns));

                if (!empty($searchable)) {
                    $query->where(function ($q) use ($searchable, $needle) {
                        foreach ($searchable as $index => $column) {
                            $index === 0
                                ? $q->where($column, 'like', $needle)
                                : $q->orWhere($column, 'like', $needle);
                        }
                    });
                }
            }

            if (
                $request->filled('order_status')
                && in_array('is_ordered', $columns, true)
            ) {
                $query->where(
                    'is_ordered',
                    (int) $request->order_status
                );
            }

            if ($request->sync_status === 'synced') {
                $query->where('mailchimp_synced', 1);
            } elseif ($request->sync_status === 'unsynced') {
                $query->where('mailchimp_synced', 0);
            }

            $contacts = $query
                ->paginate($perPage)
                ->withQueryString();

            /*
             * Mailchimp is needed only for the sync modal.
             * Store customer status/filtering is now completely local.
             */
            try {
                $audiences = $this->mailchimp
                    ->listAudiences(['count' => 100])['lists'] ?? [];

                $listId = $selectedAudienceId
                    ?: $this->mailchimp->defaultAudienceId();

                $selectedAudienceId = $listId ?: '';

                if ($listId) {
                    $segments = $this->mailchimp
                        ->listSegments(
                            $listId,
                            ['count' => 1000]
                        )['segments'] ?? [];

                    $staticSegments = array_values(array_filter(
                        $segments,
                        fn ($segment) => ($segment['type'] ?? '') === 'static'
                    ));
                }
            } catch (Throwable $mailchimpException) {
                /*
                 * Do not empty the StoreCustomer list if Mailchimp is unavailable.
                 */
                $error =
                    'Store customers loaded, but Mailchimp could not be loaded: '
                    . $mailchimpException->getMessage();
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();

            $contacts = new LengthAwarePaginator(
                [],
                0,
                $perPage,
                1,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        }

        return view('pages.marketing.store-contacts', compact(
            'contacts',
            'columns',
            'audiences',
            'staticSegments',
            'selectedAudienceId',
            'error',
            'perPage'
        ));
    }

    public function syncSelectedStoreContacts(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'segment_id' => ['nullable', 'string'],
            'contact_ids' => ['required', 'array', 'min:1'],
            'contact_ids.*' => ['integer'],
        ]);

        try {
            $modelClass = $this->storeContactModelClass();
            $model = new $modelClass();

            $listId = trim((string) $validated['audience_id']);

            if ($listId === '') {
                return back()->with(
                    'error',
                    'Select a Mailchimp audience before syncing.'
                );
            }

            $segmentId = trim(
                (string) ($validated['segment_id'] ?? '')
            ) ?: null;

            $contacts = $modelClass::query()
                ->whereIn(
                    $model->getKeyName(),
                    $validated['contact_ids']
                )
                ->where(function ($query) {
                    $query->whereNull('mailchimp_synced')
                        ->orWhere('mailchimp_synced', 0);
                })
                ->get()
                ->filter(
                    fn ($contact) => filter_var(
                        data_get($contact, 'email'),
                        FILTER_VALIDATE_EMAIL
                    )
                )
                ->unique(
                    fn ($contact) => strtolower(
                        trim((string) data_get($contact, 'email'))
                    )
                )
                ->values();

            // Deduplicate the full selection before the browser splits it into batches.
            if ($request->expectsJson() && $request->boolean('prepare')) {
                return response()->json(['ids' => $contacts->map(fn ($contact) => (string) $contact->getKey())->all()]);
            }

            if ($contacts->isEmpty()) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'No valid customers in this batch.'], 422);
                }
                return back()->with(
                    'error',
                    'No selected store customer has a valid email address.'
                );
            }

            $success = 0;
            $failed = 0;
            $errors = [];

            $syncedIds = [];
            $mergeFields = $this->mailchimp->ensureEncoreContactMergeFields($listId);
            foreach ($contacts as $contact) {
                try {
                    $this->syncStoreContact(
                        $contact,
                        $listId,
                        $mergeFields,
                        $segmentId
                    );

                    $contact->newQuery()
                        ->where(
                            $contact->getKeyName(),
                            $contact->getKey()
                        )
                        ->update([
                            'mailchimp_synced' => 1,
                        ]);

                    $syncedIds[] = (string) $contact->getKey();
                    $success++;
                } catch (Throwable $e) {
                    $failed++;

                    $errors[] =
                        data_get($contact, 'email')
                        . ': '
                        . $e->getMessage();

                    $this->updateModelSyncColumns($contact, [
                        'mailchimp_sync_error' => $e->getMessage(),
                    ]);
                }
            }

            if ($request->expectsJson()) {
                return response()->json(['synced' => $syncedIds, 'errors' => array_slice($errors, 0, 3)]);
            }

            $message = "{$success} unique store customer(s) synced";

            if ($segmentId) {
                $message .= ' and added to the selected segment';
            }

            if ($failed > 0) {
                return back()->with(
                    'warning',
                    $message
                    . ", {$failed} failed. "
                    . implode(' | ', array_slice($errors, 0, 3))
                );
            }

            return back()->with('success', $message . '.');
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                report($e);
                return response()->json(['message' => 'Could not complete the Mailchimp request.'], 502);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    public function syncSelectedSystemContacts(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'segment_id' => ['nullable', 'string'],
            'contact_ids' => ['required', 'array', 'min:1'],
            'contact_ids.*' => ['integer'],
        ]);

        try {
            $modelClass = $this->systemContactModelClass();
            $model = new $modelClass();
            $listId = trim((string) $validated['audience_id']);
            $segmentId = trim((string) ($validated['segment_id'] ?? '')) ?: null;

            $contacts = $modelClass::query()
                ->whereIn($model->getKeyName(), $validated['contact_ids'])
                ->get()
                ->filter(fn ($contact) => filter_var(data_get($contact, 'email'), FILTER_VALIDATE_EMAIL))
                ->unique(fn ($contact) => strtolower(trim((string) data_get($contact, 'email'))))
                ->values();

            if ($contacts->isEmpty()) {
                return back()->with('error', 'No selected system contact has a valid email address.');
            }

            $success = 0;
            $failed = 0;
            $errors = [];

            foreach ($contacts as $contact) {
                try {
                    $this->syncSystemContact($contact, $listId, $segmentId);
                    $success++;
                } catch (Throwable $e) {
                    $failed++;
                    $errors[] = data_get($contact, 'email') . ': ' . $e->getMessage();
                    $this->updateModelSyncColumns($contact, [
                        'mailchimp_sync_error' => $e->getMessage(),
                    ]);
                }
            }

            $message = "{$success} unique system contact(s) synced";
            if ($segmentId) {
                $message .= ' and added to the selected segment';
            }

            if ($failed > 0) {
                return back()->with('warning', $message . ", {$failed} failed. " . implode(' | ', array_slice($errors, 0, 3)));
            }

            return back()->with('success', $message . '.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* =====================================================================
     | Customers / Mailchimp contacts
     * ===================================================================== */

    public function contacts(Request $request)
    {
        $this->requireMarketingAccess();

        $audiences = [];
        $members = [];
        $staticSegments = [];
        $error = null;
        $totalItems = 0;
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 100;
        $selectedAudienceId = $request->get('audience_id');
        $sports = $this->activeSports();

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $selectedAudienceId = $selectedAudienceId ?: $this->mailchimp->defaultAudienceId();

            if ($selectedAudienceId) {
                $this->mailchimp->ensureEncoreContactMergeFields($selectedAudienceId);
                $segments = $this->mailchimp->listSegments($selectedAudienceId, ['count' => 1000])['segments'] ?? [];
                $staticSegments = array_values(array_filter($segments, fn ($s) => ($s['type'] ?? '') === 'static'));

                if ($request->filled('search')) {
                    $search = $this->mailchimp->searchMembers($request->search, $selectedAudienceId);
                    $found = array_merge(
                        $search['exact_matches']['members'] ?? [],
                        $search['full_search']['members'] ?? []
                    );

                    $collection = collect($found)->unique('id');
                    if ($request->filled('status')) {
                        $collection = $collection->where('status', $request->status);
                    }
                    $members = $collection->values()->all();
                    $totalItems = count($members);
                } else {
                    $params = [
                        'count' => $perPage,
                        'offset' => ($page - 1) * $perPage,
                    ];
                    if ($request->filled('status')) {
                        $params['status'] = $request->status;
                    }

                    $response = $this->mailchimp->listMembers($selectedAudienceId, $params);
                    $members = $response['members'] ?? [];
                    $totalItems = $response['total_items'] ?? count($members);
                }
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        $totalPages = max(1, (int) ceil($totalItems / $perPage));

        return view('pages.marketing.contacts', compact(
            'audiences',
            'members',
            'staticSegments',
            'selectedAudienceId',
            'error',
            'totalItems',
            'page',
            'totalPages',
            'sports'
        ));
    }

    public function moveSelectedContacts(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'source_audience_id' => ['required', 'string'],
            'destination_audience_id' => ['required', 'string'],
            'destination_segment_id' => ['nullable', 'string'],
            'contact_hashes' => ['required', 'array', 'min:1', 'max:500'],
            'contact_hashes.*' => ['required', 'string'],
        ]);

        $sourceListId = $validated['source_audience_id'];
        $destinationListId = $validated['destination_audience_id'];
        $segmentId = trim((string) ($validated['destination_segment_id'] ?? ''));

        try {
            $destinationSegment = $segmentId !== ''
                ? $this->requireStaticSegment($destinationListId, $segmentId)
                : null;

            $success = 0;
            $failed = 0;
            $alreadyThere = 0;
            $errors = [];

            foreach (array_values(array_unique($validated['contact_hashes'])) as $subscriberHash) {
                try {
                    $result = $this->moveMailchimpContact(
                        $sourceListId,
                        $subscriberHash,
                        $destinationListId,
                        $destinationSegment
                    );

                    if (($result['action'] ?? '') === 'already_in_segment') {
                        $alreadyThere++;
                    } else {
                        $success++;
                    }
                } catch (Throwable $e) {
                    $failed++;

                    $email = $subscriberHash;
                    try {
                        $sourceMember = $this->mailchimp->getMember($sourceListId, $subscriberHash);
                        $email = $sourceMember['email_address'] ?? $email;
                    } catch (Throwable) {
                        // Keep hash as the identifier when source lookup also fails.
                    }

                    $errors[] = $email . ': ' . $e->getMessage();
                }
            }

            $message = "{$success} contact(s) moved/updated";

            if ($alreadyThere > 0) {
                $message .= ", {$alreadyThere} already in the selected segment";
            }

            if ($failed > 0) {
                return back()->with(
                    'warning',
                    $message . ", {$failed} failed. " .
                    implode(' | ', array_slice($errors, 0, 3))
                );
            }

            return back()->with('success', $message . '.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactEdit(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        try {
            $listId = $this->resolveAudienceId($request);
            $audience = $this->mailchimp->getAudience($listId);
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $member = $this->mailchimp->getMember($listId, $subscriberHash);
            $tags = $this->mailchimp->listMemberTags($listId, $subscriberHash)['tags'] ?? [];
            $notes = $this->mailchimp->listMemberNotes($listId, $subscriberHash)['notes'] ?? [];
            $activity = $this->mailchimp->listMemberActivity($listId, $subscriberHash)['activity'] ?? [];
            $segments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
            $this->mailchimp->ensureEncoreContactMergeFields($listId);
            $mergeFields = $this->mailchimp->listMergeFields($listId)['merge_fields'] ?? [];
            $sports = $this->activeSports();

            $availableMergeTags = collect($mergeFields)
                ->mapWithKeys(function ($field) {
                    $tag = strtoupper(trim((string) ($field['tag'] ?? '')));
                    return $tag !== '' ? [$tag => $field] : [];
                });

            $staticSegments = array_values(array_filter(
                $segments,
                fn ($segment) => ($segment['type'] ?? '') === 'static'
            ));

            $memberTagNames = collect($tags)
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->filter()
                ->values()
                ->all();

            $currentStaticSegment = collect($staticSegments)->first(
                fn ($segment) => in_array(
                    strtolower(trim((string) ($segment['name'] ?? ''))),
                    $memberTagNames,
                    true
                )
            );

            return view('pages.marketing.contact-edit', compact(
                'listId',
                'audience',
                'audiences',
                'member',
                'tags',
                'notes',
                'activity',
                'staticSegments',
                'currentStaticSegment',
                'availableMergeTags',
                'sports'
            ));
        } catch (Throwable $e) {
            return redirect()
                ->route('marketing.contacts.index')
                ->with('error', $e->getMessage());
        }
    }

    public function contactDetails(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        try {
            $listId = $this->resolveAudienceId($request);
            $member = $this->mailchimp->getMember($listId, $subscriberHash);
            $tags = $this->mailchimp->listMemberTags($listId, $subscriberHash)['tags'] ?? [];
            $notes = $this->mailchimp->listMemberNotes($listId, $subscriberHash)['notes'] ?? [];
            $activity = $this->mailchimp->listMemberActivity($listId, $subscriberHash)['activity'] ?? [];
            $events = $this->mailchimp->listMemberEvents($listId, $subscriberHash)['events'] ?? [];
            $segments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
            $staticSegments = array_values(array_filter($segments, fn ($s) => ($s['type'] ?? '') === 'static'));

            $tagNames = collect($tags)->pluck('name')->map(fn ($name) => strtolower((string) $name))->all();
            foreach ($staticSegments as &$segment) {
                $segment['is_member'] = in_array(strtolower((string) ($segment['name'] ?? '')), $tagNames, true);
            }
            unset($segment);

            return response()->json([
                'success' => true,
                'member' => $member,
                'tags' => $tags,
                'notes' => $notes,
                'activity' => $activity,
                'events' => $events,
                'segments' => $staticSegments,
            ]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function contactStore(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'contact_type' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'max:100'],
            'sport' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:subscribed,pending,transactional'],
            'language' => ['nullable', 'string', 'max:10'],
            'vip' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string'],
            'segment_ids' => ['nullable', 'array'],
            'segment_ids.*' => ['string'],
        ]);

        try {
            $mergeFields = $this->mailchimp->ensureEncoreContactMergeFields($validated['audience_id']);
            $availableTags = collect($mergeFields)
                ->pluck('tag')
                ->map(fn ($tag) => strtoupper(trim((string) $tag)))
                ->filter()
                ->all();

            $mergePayload = [];
            $candidateFields = [
                'FNAME' => $validated['first_name'] ?? '',
                'LNAME' => $validated['last_name'] ?? '',
                'TYPE' => $validated['contact_type'] ?? '',
                'PLATFORM' => $validated['platform'] ?? '',
                'SPORT' => $validated['sport'] ?? '',
                'STATE' => $validated['state'] ?? '',
            ];

            foreach ($candidateFields as $tag => $value) {
                if (in_array($tag, $availableTags, true)) {
                    $mergePayload[$tag] = $value;
                }
            }

            $member = $this->mailchimp->upsertMember($validated['audience_id'], $validated['email'], [
                'status_if_new' => $validated['status'],
                'language' => $validated['language'] ?? null,
                'vip' => $request->boolean('vip'),
                'merge_fields' => $mergePayload,
                'skip_merge_validation' => true,
            ]);

            $hash = $this->mailchimp->subscriberHash($validated['email']);
            $tags = $this->csvValues($validated['tags'] ?? '');
            if ($tags) {
                $this->mailchimp->changeMemberTags($validated['audience_id'], $hash, $tags, []);
            }

            foreach ($validated['segment_ids'] ?? [] as $segmentId) {
                $segment = $this->mailchimp->getSegment($validated['audience_id'], $segmentId);
                if (($segment['type'] ?? '') === 'static') {
                    $this->mailchimp->addSegmentMember($validated['audience_id'], $segmentId, $validated['email']);
                }
            }

            return back()->with('success', 'Customer added to Mailchimp.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function contactUpdate(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'contact_type' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string', 'max:100'],
            'sport' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:subscribed,unsubscribed,pending,transactional'],
            'language' => ['nullable', 'string', 'max:10'],
            'vip' => ['nullable', 'boolean'],
        ]);

        try {
            $mergeFields = $this->mailchimp->listMergeFields($validated['audience_id'])['merge_fields'] ?? [];
            $availableTags = collect($mergeFields)
                ->pluck('tag')
                ->map(fn ($tag) => strtoupper(trim((string) $tag)))
                ->filter()
                ->all();

            $mergePayload = [];
            $fieldMap = [
                'FNAME' => $validated['first_name'] ?? '',
                'LNAME' => $validated['last_name'] ?? '',
                'TYPE' => $validated['contact_type'] ?? '',
                'PLATFORM' => $validated['platform'] ?? '',
                'SPORT' => $validated['sport'] ?? '',
                'STATE' => $validated['state'] ?? '',
            ];

            foreach ($fieldMap as $tag => $value) {
                if (in_array($tag, $availableTags, true)) {
                    $mergePayload[$tag] = $value;
                }
            }

            $payload = [
                'email_address' => $validated['email'],
                'status' => $validated['status'],
                'language' => $validated['language'] ?? '',
                'vip' => $request->boolean('vip'),
            ];

            if ($mergePayload !== []) {
                $payload['merge_fields'] = $mergePayload;
            }

            $updatedMember = $this->mailchimp->updateMember(
                $validated['audience_id'],
                $subscriberHash,
                $payload
            );

            $newHash = $updatedMember['id'] ?? $this->mailchimp->subscriberHash($validated['email']);

            return redirect()
                ->route('marketing.contacts.edit', [$newHash, 'audience_id' => $validated['audience_id']])
                ->with('success', 'Customer updated.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function contactTags(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'tags_add' => ['nullable', 'string'],
            'tags_remove' => ['nullable', 'string'],
        ]);

        try {
            $this->mailchimp->changeMemberTags(
                $validated['audience_id'],
                $subscriberHash,
                $this->csvValues($validated['tags_add'] ?? ''),
                $this->csvValues($validated['tags_remove'] ?? '')
            );
            return redirect()->to(route('marketing.contacts.edit', [$subscriberHash, 'audience_id' => $validated['audience_id']]) . '#segmentTagsTab')->with('success', 'Customer tags updated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactSegments(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'segment_id' => ['nullable', 'string'],
        ]);

        try {
            $allSegments = $this->mailchimp->listSegments(
                $validated['audience_id'],
                ['count' => 1000]
            )['segments'] ?? [];

            $staticSegments = array_values(array_filter(
                $allSegments,
                fn ($segment) => ($segment['type'] ?? '') === 'static'
            ));

            $memberTags = $this->mailchimp->listMemberTags(
                $validated['audience_id'],
                $subscriberHash
            )['tags'] ?? [];

            $tagNames = collect($memberTags)
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->all();

            $selectedSegmentId = trim((string) ($validated['segment_id'] ?? ''));

            /*
             * This page intentionally manages one segment selection.
             *
             * Static segments are represented by Mailchimp tags. A member may
             * still have other tags, so remove only the currently selected
             * static segment instead of stripping every tag-backed segment.
             */
            $currentSegment = collect($staticSegments)->first(function ($segment) use ($tagNames) {
                $segmentName = strtolower(trim((string) ($segment['name'] ?? '')));

                return in_array($segmentName, $tagNames, true);
            });

            $currentSegmentId = (string) data_get($currentSegment, 'id', '');

            if (
                $currentSegmentId !== ''
                && $currentSegmentId !== $selectedSegmentId
            ) {
                $this->mailchimp->removeSegmentMember(
                    $validated['audience_id'],
                    $currentSegmentId,
                    $subscriberHash
                );
            }

            if ($selectedSegmentId !== '') {
                $selectedSegment = collect($staticSegments)->first(
                    fn ($segment) => (string) ($segment['id'] ?? '') === $selectedSegmentId
                );

                if (!$selectedSegment) {
                    throw new RuntimeException('Selected static segment was not found.');
                }

                if ($selectedSegmentId !== $currentSegmentId) {
                    $this->mailchimp->addSegmentMember(
                        $validated['audience_id'],
                        $selectedSegmentId,
                        $validated['email']
                    );
                }
            }

            return redirect()->to(route('marketing.contacts.edit', [$subscriberHash, 'audience_id' => $validated['audience_id']]) . '#segmentTagsTab')->with('success', 'Customer static segment updated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactMove(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'source_audience_id' => ['required', 'string'],
            'destination_audience_id' => ['required', 'string'],
            'destination_segment_id' => ['nullable', 'string'],
        ]);

        $sourceListId = $validated['source_audience_id'];
        $destinationListId = $validated['destination_audience_id'];
        $segmentId = trim((string) ($validated['destination_segment_id'] ?? ''));

        if ($sourceListId === $destinationListId && $segmentId === '') {
            return back()->with(
                'error',
                'Choose a static segment, or choose a different destination audience.'
            );
        }

        try {
            $destinationSegment = $segmentId !== ''
                ? $this->requireStaticSegment($destinationListId, $segmentId)
                : null;

            $result = $this->moveMailchimpContact(
                $sourceListId,
                $subscriberHash,
                $destinationListId,
                $destinationSegment
            );

            $targetHash = $result['member']['id']
                ?? $this->mailchimp->subscriberHash(
                    $result['member']['email_address']
                    ?? $result['email']
                );

            $message = match ($result['action'] ?? '') {
                'moved_audience' => 'Customer moved to the selected audience.',
                'added_segment' => 'Customer added to the selected static segment.',
                'already_in_segment' => 'Customer is already in the selected static segment.',
                default => 'Customer audience/segment updated.',
            };

            return redirect()
                ->to(
                    route('marketing.contacts.edit', [
                        $targetHash,
                        'audience_id' => $destinationListId,
                    ]) . '#segmentTagsTab'
                )
                ->with('success', $message);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactNoteStore(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->mailchimp->addMemberNote($validated['audience_id'], $subscriberHash, $validated['note']);
            return redirect()->to(route('marketing.contacts.edit', [$subscriberHash, 'audience_id' => $validated['audience_id']]) . '#notesTab')->with('success', 'Customer note added.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactNoteUpdate(Request $request, string $subscriberHash, string $noteId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->mailchimp->updateMemberNote($validated['audience_id'], $subscriberHash, $noteId, $validated['note']);
            return redirect()->to(route('marketing.contacts.edit', [$subscriberHash, 'audience_id' => $validated['audience_id']]) . '#notesTab')->with('success', 'Customer note updated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactNoteDestroy(Request $request, string $subscriberHash, string $noteId)
    {
        $this->requireMarketingAccess();
        $request->validate(['audience_id' => ['required', 'string']]);

        try {
            $this->mailchimp->deleteMemberNote($request->audience_id, $subscriberHash, $noteId);
            return redirect()->to(route('marketing.contacts.edit', [$subscriberHash, 'audience_id' => $request->audience_id]) . '#notesTab')->with('success', 'Customer note deleted.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactEventStore(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:30'],
            'properties_json' => ['nullable', 'string'],
        ]);

        try {
            $properties = [];
            if (!empty($validated['properties_json'])) {
                $properties = json_decode($validated['properties_json'], true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($properties)) {
                    throw new RuntimeException('Event properties must be a JSON object.');
                }
            }

            $this->mailchimp->addMemberEvent($validated['audience_id'], $subscriberHash, $validated['name'], $properties);
            return back()->with('success', 'Customer event recorded.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactArchive(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();
        $request->validate(['audience_id' => ['required', 'string']]);

        try {
            $this->mailchimp->archiveMember($request->audience_id, $subscriberHash);
            return redirect()->route('marketing.contacts.index', ['audience_id' => $request->audience_id])->with('success', 'Customer archived from the audience.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function contactPermanentDelete(Request $request, string $subscriberHash)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'email' => ['required', 'email'],
            'confirm_text' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_text']) !== trim($validated['email'])) {
            return back()->with('error', 'Permanent delete confirmation did not match the customer email.');
        }

        try {
            $this->mailchimp->permanentlyDeleteMember($validated['audience_id'], $subscriberHash);
            return redirect()->route('marketing.contacts.index', ['audience_id' => $validated['audience_id']])->with('success', 'Customer permanently deleted from Mailchimp.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* =====================================================================
     | Audiences & segments
     * ===================================================================== */

    public function audiences(Request $request)
    {
        $this->requireMarketingAccess();

        $audiences = [];
        $segments = collect();
        $error = null;
        $selectedAudienceId = $request->get('audience_id');
        $selectedAudience = null;
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $selectedAudienceId = $selectedAudienceId ?: $this->mailchimp->defaultAudienceId();

            if ($selectedAudienceId) {
                $selectedAudience = $this->mailchimp->getAudience($selectedAudienceId);
                $allSegments = collect(
                    $this->mailchimp->listSegments($selectedAudienceId, ['count' => 1000])['segments'] ?? []
                );

                if ($request->filled('search')) {
                    $needle = strtolower(trim((string) $request->search));
                    $allSegments = $allSegments->filter(function ($segment) use ($needle) {
                        $haystack = strtolower(
                            ($segment['name'] ?? '') . ' ' .
                            ($segment['type'] ?? '') . ' ' .
                            json_encode(data_get($segment, 'options.conditions', []))
                        );

                        return str_contains($haystack, $needle);
                    });
                }

                $allSegments = $allSegments->sortByDesc(
                    fn ($segment) => (string) ($segment['updated_at'] ?? $segment['created_at'] ?? '')
                )->values();

                $segments = new LengthAwarePaginator(
                    $allSegments->slice(($page - 1) * $perPage, $perPage)->values(),
                    $allSegments->count(),
                    $perPage,
                    $page,
                    [
                        'path' => $request->url(),
                        'query' => $request->query(),
                    ]
                );
            } else {
                $segments = new LengthAwarePaginator([], 0, $perPage, $page, [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]);
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            $segments = new LengthAwarePaginator([], 0, $perPage, $page, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        }

        return view('pages.marketing.audiences', compact(
            'audiences',
            'segments',
            'selectedAudienceId',
            'selectedAudience',
            'error',
            'perPage'
        ));
    }

    public function audienceCreate()
    {
        $this->requireMarketingAccess();

        return view('pages.marketing.audience-create');
    }

    public function audienceStore(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'company' => ['required', 'string', 'max:255'],
            'address1' => ['required', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'zip' => ['required', 'string', 'max:30'],
            'country' => ['required', 'string', 'size:2'],
            'from_name' => ['required', 'string', 'max:100'],
            'from_email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:150'],
            'language' => ['required', 'string', 'max:10'],
            'permission_reminder' => ['required', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notification_email' => ['required', 'email', 'max:255'],
            'double_optin' => ['nullable', 'boolean'],
            'marketing_permissions' => ['nullable', 'boolean'],
            'notify_subscribe' => ['nullable', 'boolean'],
            'notify_unsubscribe' => ['nullable', 'boolean'],
        ]);

        try {
            $payload = [
                'name' => trim($validated['name']),

                'contact' => [
                    'company' => trim($validated['company']),
                    'phone' => trim((string) ($validated['phone'] ?? '')),
                    'address1' => trim($validated['address1']),
                    'address2' => trim((string) ($validated['address2'] ?? '')),
                    'city' => trim($validated['city']),
                    'state' => trim($validated['state']),
                    'zip' => trim($validated['zip']),
                    'country' => strtoupper(trim($validated['country'])),
                ],

                'permission_reminder' => trim(
                    $validated['permission_reminder']
                ),

                'campaign_defaults' => [
                    'from_name' => trim($validated['from_name']),
                    'from_email' => trim($validated['from_email']),
                    'subject' => trim((string) ($validated['subject'] ?? '')),
                    'language' => trim($validated['language']),
                ],

                'email_type_option' => false,
                'double_optin' => $request->boolean('double_optin'),
                'marketing_permissions' => $request->boolean('marketing_permissions'),
                'notify_on_subscribe' => $request->boolean('notify_subscribe') ? $validated['notification_email'] : '',
                'notify_on_unsubscribe' => $request->boolean('notify_unsubscribe') ? $validated['notification_email'] : '',
            ];

            $audience = $this->mailchimp->createAudience($payload);

            $audienceId = trim(
                (string) ($audience['id'] ?? '')
            );

            if ($audienceId === '') {
                throw new RuntimeException(
                    'Mailchimp created the audience but did not return an audience ID.'
                );
            }

            return redirect()
                ->route(
                    'marketing.audiences.index',
                    ['audience_id' => $audienceId]
                )
                ->with(
                    'success',
                    'Mailchimp audience created successfully.'
                );
        } catch (Throwable $e) {
            return redirect()->route('marketing.audiences.create')
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }


    public function segmentCreate(Request $request)
    {
        $this->requireMarketingAccess();

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $selectedAudienceId = trim((string) $request->get('audience_id'))
                ?: $this->mailchimp->defaultAudienceId();

            return view('pages.marketing.segment-create', compact(
                'audiences',
                'selectedAudienceId'
            ));
        } catch (Throwable $e) {
            return redirect()
                ->route('marketing.audiences.index')
                ->with('error', $e->getMessage());
        }
    }

    public function audienceSegmentOptions(string $listId)
    {
        if (
            !auth()->user()->can('view marketing module')
            && !auth()->user()->can('view subscribers')
        ) {
            return response()->json(['success' => false, 'message' => 'Permission Not Granted!'], 403);
        }

        try {
            $segments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
            $segments = array_values(array_filter(
                $segments,
                fn ($segment) => ($segment['type'] ?? '') === 'static'
            ));

            return response()->json(['success' => true, 'segments' => $segments]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function segmentEdit(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();

        try {
            $audience = $this->mailchimp->getAudience($listId);
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            $allMembers = collect($this->mailchimp->listAllSegmentMembers($listId, $segmentId));
            $allSegments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
            $staticDestinations = array_values(array_filter($allSegments, function ($candidate) use ($segmentId) {
                return ($candidate['type'] ?? '') === 'static'
                    && (string) ($candidate['id'] ?? '') !== (string) $segmentId;
            }));

            if ($request->filled('member_search')) {
                $needle = strtolower(trim((string) $request->member_search));
                $allMembers = $allMembers->filter(function ($member) use ($needle) {
                    $name = trim(
                        data_get($member, 'merge_fields.FNAME', '') . ' ' .
                        data_get($member, 'merge_fields.LNAME', '')
                    );
                    $haystack = strtolower(
                        ($member['email_address'] ?? '') . ' ' .
                        $name . ' ' .
                        ($member['status'] ?? '')
                    );
                    return str_contains($haystack, $needle);
                });
            }

            $sort = $request->get('sort', 'email_asc');
            $sorters = [
                'email_asc' => fn ($member) => strtolower((string) ($member['email_address'] ?? '')),
                'email_desc' => fn ($member) => strtolower((string) ($member['email_address'] ?? '')),
                'name_asc' => fn ($member) => strtolower(trim(
                    data_get($member, 'merge_fields.FNAME', '') . ' ' . data_get($member, 'merge_fields.LNAME', '')
                )),
                'name_desc' => fn ($member) => strtolower(trim(
                    data_get($member, 'merge_fields.FNAME', '') . ' ' . data_get($member, 'merge_fields.LNAME', '')
                )),
                'rating_desc' => fn ($member) => (int) ($member['member_rating'] ?? 0),
                'last_changed_desc' => fn ($member) => (string) ($member['last_changed'] ?? ''),
            ];

            $sorter = $sorters[$sort] ?? $sorters['email_asc'];
            $descending = in_array($sort, ['email_desc', 'name_desc', 'rating_desc', 'last_changed_desc'], true);
            $allMembers = $descending
                ? $allMembers->sortByDesc($sorter)
                : $allMembers->sortBy($sorter);

            $perPage = min(100, max(10, (int) $request->get('per_page', 25)));
            $total = $allMembers->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min(max(1, (int) $request->get('page', 1)), $lastPage);
            $items = $allMembers->values()->slice(($page - 1) * $perPage, $perPage)->values();

            $members = new LengthAwarePaginator(
                $items,
                $total,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->except('page'),
                ]
            );

            return view('pages.marketing.segment-edit', compact(
                'audience',
                'segment',
                'members',
                'staticDestinations',
                'listId',
                'segmentId',
                'sort',
                'perPage'
            ));
        } catch (Throwable $e) {
            return redirect()
                ->route('marketing.audiences.index', ['audience_id' => $listId])
                ->with('error', $e->getMessage());
        }
    }

    public function segmentDetails(string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();

        try {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            $response = $this->mailchimp->listSegmentMembers($listId, $segmentId, ['count' => 1000]);
            $allSegments = $this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [];
            $staticDestinations = array_values(array_filter($allSegments, function ($s) use ($segmentId) {
                return ($s['type'] ?? '') === 'static' && (string) ($s['id'] ?? '') !== (string) $segmentId;
            }));

            return response()->json([
                'success' => true,
                'segment' => $segment,
                'members' => $response['members'] ?? [],
                'total_items' => $response['total_items'] ?? 0,
                'static_destinations' => $staticDestinations,
            ]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function segmentStore(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:150'],
            'segment_type' => ['required', 'in:static,rules'],
            'emails' => ['nullable', 'string'],
            'match' => ['nullable', 'in:any,all'],
            'conditions_json' => ['nullable', 'string'],
        ]);

        try {
            $payload = ['name' => $validated['name']];

            if ($validated['segment_type'] === 'static') {
                $payload['static_segment'] = $this->emailValues($validated['emails'] ?? '');
            } else {
                if (empty($validated['conditions_json'])) {
                    throw new RuntimeException('Rule-based segments require condition JSON.');
                }

                $conditions = json_decode($validated['conditions_json'], true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($conditions)) {
                    throw new RuntimeException('Conditions must be a JSON array.');
                }

                $payload['options'] = [
                    'match' => $validated['match'] ?? 'all',
                    'conditions' => $conditions,
                ];
            }

            $segment = $this->mailchimp->createSegment($validated['audience_id'], $payload);
            $segmentId = $segment['id'] ?? null;

            if ($segmentId) {
                return redirect()
                    ->route('marketing.segments.edit', [
                        $validated['audience_id'],
                        $segmentId,
                    ])
                    ->with('success', 'Segment created.');
            }

            return redirect()
                ->route('marketing.audiences.index', ['audience_id' => $validated['audience_id']])
                ->with('success', 'Segment created.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function segmentUpdate(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'match' => ['nullable', 'in:any,all'],
            'conditions_json' => ['nullable', 'string'],
        ]);

        try {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            $payload = ['name' => $validated['name']];

            if (($segment['type'] ?? '') === 'saved' && !empty($validated['conditions_json'])) {
                $conditions = json_decode($validated['conditions_json'], true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($conditions)) {
                    throw new RuntimeException('Conditions must be a JSON array.');
                }
                $payload['options'] = [
                    'match' => $validated['match'] ?? data_get($segment, 'options.match', 'all'),
                    'conditions' => $conditions,
                ];
            }

            $this->mailchimp->updateSegment($listId, $segmentId, $payload);
            return back()->with('success', 'Segment updated.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function segmentAddMember(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate(['email' => ['required', 'email']]);

        try {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            if (($segment['type'] ?? '') !== 'static') {
                throw new RuntimeException('Members can be manually added only to static segments/tags.');
            }

            $this->mailchimp->addSegmentMember($listId, $segmentId, $validated['email']);
            return back()->with('success', 'Member added to segment.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function segmentRemoveMembers(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['email'],
        ]);

        try {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            if (($segment['type'] ?? '') !== 'static') {
                throw new RuntimeException('Members can be manually removed only from static segments/tags.');
            }

            foreach (array_chunk($validated['emails'], 500) as $chunk) {
                $this->mailchimp->batchSegmentMembers($listId, $segmentId, [], $chunk);
            }

            return back()->with('success', 'Selected members removed from the segment.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function segmentCopyTransfer(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'action_type' => ['required', 'in:copy,transfer'],
            'destination_segment_id' => ['required', 'string'],
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['email'],
        ]);

        try {
            $source = $this->mailchimp->getSegment($listId, $segmentId);
            $destination = $this->mailchimp->getSegment($listId, $validated['destination_segment_id']);

            if (($destination['type'] ?? '') !== 'static') {
                throw new RuntimeException('Destination must be a static segment/tag.');
            }

            if ($validated['action_type'] === 'transfer' && ($source['type'] ?? '') !== 'static') {
                throw new RuntimeException('Transfer requires a static source segment. Use Copy for rule-based segments.');
            }

            foreach (array_chunk($validated['emails'], 500) as $chunk) {
                $this->mailchimp->batchSegmentMembers(
                    $listId,
                    $validated['destination_segment_id'],
                    $chunk,
                    []
                );
            }

            if ($validated['action_type'] === 'transfer') {
                foreach (array_chunk($validated['emails'], 500) as $chunk) {
                    $this->mailchimp->batchSegmentMembers($listId, $segmentId, [], $chunk);
                }
            }

            return back()->with('success', ucfirst($validated['action_type']) . ' completed for selected members.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function segmentDuplicate(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate(['name' => ['required', 'string', 'max:150']]);

        try {
            $members = $this->mailchimp->listAllSegmentMembers($listId, $segmentId);
            $emails = collect($members)->pluck('email_address')->filter()->unique()->values()->all();

            $this->mailchimp->createSegment($listId, [
                'name' => $validated['name'],
                'static_segment' => $emails,
            ]);

            return back()->with('success', 'Segment duplicated as a static segment.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function segmentDestroy(Request $request, string $listId, string $segmentId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'segment_name' => ['required', 'string'],
            'confirm_text' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_text']) !== trim($validated['segment_name'])) {
            return back()->with('error', 'Delete confirmation did not match the segment name.');
        }

        try {
            $this->mailchimp->deleteSegment($listId, $segmentId);
            return redirect()->route('marketing.audiences.index', ['audience_id' => $listId])->with('success', 'Segment deleted.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* =====================================================================
     | Templates
     * ===================================================================== */

    public function templates(Request $request)
    {
        $this->requireMarketingAccess();

        $folders = [];
        $audiences = [];
        $selectedAudienceId = trim((string) $request->get('audience_id'));
        $selectedAudience = null;
        $audienceMergeFields = [];
        $error = null;
        $requestedPage = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(10, (int) $request->get('per_page', 10)));

        try {
            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];

            if ($selectedAudienceId === '') {
                $selectedAudienceId = $this->mailchimp->defaultAudienceId() ?: '';
            }

            if ($selectedAudienceId !== '') {
                $selectedAudience = $this->mailchimp->getAudience($selectedAudienceId);

                $audienceMergeFields = $this->mailchimp->listMergeFields(
                    $selectedAudienceId
                )['merge_fields'] ?? [];
            }

            $allTemplates = collect($this->mailchimp->listTemplates(['count' => 1000])['templates'] ?? []);
            $folders = $this->mailchimp->listTemplateFolders()['folders'] ?? [];

            $folderNames = collect($folders)
                ->mapWithKeys(fn ($folder) => [
                    (string) ($folder['id'] ?? '') => (string) ($folder['name'] ?? ''),
                ]);

            if ($request->filled('search')) {
                $needle = strtolower(trim((string) $request->search));

                $allTemplates = $allTemplates->filter(function ($template) use ($needle, $folderNames) {
                    $folderName = $folderNames->get(
                        (string) ($template['folder_id'] ?? ''),
                        ''
                    );

                    return str_contains(
                        strtolower(
                            ($template['name'] ?? '') . ' ' .
                            ($template['category'] ?? '') . ' ' .
                            ($template['type'] ?? '') . ' ' .
                            ($template['content_type'] ?? '') . ' ' .
                            $folderName
                        ),
                        $needle
                    );
                });
            }

            if ($request->filled('folder_id')) {
                $allTemplates = $allTemplates->filter(
                    fn ($template) => (string) ($template['folder_id'] ?? '') === (string) $request->folder_id
                );
            }

            $allTemplates = $allTemplates->sortByDesc(
                fn ($template) => (string) ($template['date_edited'] ?? $template['date_created'] ?? '')
            )->values();

            $totalTemplates = $allTemplates->count();
            $lastPage = max(1, (int) ceil($totalTemplates / $perPage));
            $page = min($requestedPage, $lastPage);

            $templates = new LengthAwarePaginator(
                $allTemplates->slice(($page - 1) * $perPage, $perPage)->values(),
                $totalTemplates,
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->except('page'),
                ]
            );
        } catch (Throwable $e) {
            $error = $e->getMessage();
            $page = 1;
            $templates = new LengthAwarePaginator([], 0, $perPage, $page, [
                'path' => $request->url(),
                'query' => $request->except('page'),
            ]);
        }

        return view('pages.marketing.templates', compact(
            'templates',
            'folders',
            'audiences',
            'selectedAudienceId',
            'selectedAudience',
            'audienceMergeFields',
            'error',
            'perPage'
        ));
    }

    public function templateDetails(string $templateId)
    {
        $this->requireMarketingAccess();

        try {
            return response()->json([
                'success' => true,
                'template' => $this->mailchimp->getTemplate($templateId),
                'default_content' => $this->mailchimp->getTemplateDefaultContent($templateId),
            ]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function templateView(string $templateId)
    {
        $this->requireMarketingAccess();

        try {
            $template = $this->mailchimp->getTemplate($templateId);
            $defaultContent = $this->mailchimp->getTemplateDefaultContent($templateId);

            return view('pages.marketing.template-view', compact(
                'template',
                'defaultContent',
                'templateId'
            ));
        } catch (Throwable $e) {
            return redirect()
                ->route('marketing.templates.index')
                ->with('error', $e->getMessage());
        }
    }

    public function templateImportFromLink(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'template_url' => ['required', 'url', 'max:2048'],
        ]);

        try {
            $url = trim($validated['template_url']);
            $this->assertMailchimpTemplateShareUrl($url);

            $existingTemplates = $this->mailchimp->listTemplates(['count' => 1000])['templates'] ?? [];
            $baselineIds = collect($existingTemplates)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->values()
                ->all();

            $request->session()->put('mailchimp_template_share_import', [
                'name' => trim($validated['name']),
                'template_url' => $url,
                'baseline_ids' => $baselineIds,
                'started_at' => now()->utc()->toIso8601String(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'share_url' => $url,
                    'message' => 'Open the Mailchimp share link, accept the template, then return to Encore.',
                ]);
            }

            return redirect()->away($url);
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function templateImportFromLinkFinalize(Request $request)
    {
        $this->requireMarketingAccess();

        try {
            $pending = $request->session()->get('mailchimp_template_share_import');

            if (!$pending || empty($pending['name']) || !isset($pending['baseline_ids'])) {
                return response()->json([
                    'success' => false,
                    'pending' => false,
                    'message' => 'No pending shared-template import was found.',
                ], 422);
            }

            $templates = collect(
                $this->mailchimp->listTemplates(['count' => 1000])['templates'] ?? []
            );

            $baseline = collect($pending['baseline_ids'])
                ->map(fn ($id) => (string) $id)
                ->all();

            $created = $templates
                ->reject(fn ($template) => in_array((string) ($template['id'] ?? ''), $baseline, true))
                ->sortByDesc(fn ($template) => (string) ($template['date_created'] ?? $template['date_edited'] ?? ''))
                ->first();

            if (!$created || empty($created['id'])) {
                return response()->json([
                    'success' => false,
                    'pending' => true,
                    'message' => 'Mailchimp has not added the shared template yet. Finish the Mailchimp share flow, then check again.',
                ]);
            }

            $updated = $this->mailchimp->updateTemplate(
                $created['id'],
                ['name' => trim((string) $pending['name'])]
            );

            $request->session()->forget('mailchimp_template_share_import');

            return response()->json([
                'success' => true,
                'pending' => false,
                'template' => $updated,
                'message' => 'Shared template imported and renamed to ' . trim((string) $pending['name']) . '.',
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'pending' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function templateBulkMove(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'template_ids' => ['required', 'array', 'min:1', 'max:100'],
            'template_ids.*' => ['required'],
            'folder_id' => ['nullable', 'string'],
        ]);

        $success = 0;
        $failed = [];
        $folderId = trim((string) ($validated['folder_id'] ?? ''));

        foreach (array_values(array_unique($validated['template_ids'])) as $templateId) {
            try {
                $this->mailchimp->updateTemplate($templateId, [
                    'folder_id' => $folderId,
                ]);
                $success++;
            } catch (Throwable $e) {
                $failed[] = $templateId . ': ' . $e->getMessage();
            }
        }

        if ($failed) {
            return back()->with(
                'warning',
                $success . ' template(s) moved; ' . count($failed) . ' failed. ' . implode(' | ', array_slice($failed, 0, 3))
            );
        }

        return back()->with('success', $success . ' template(s) moved.');
    }

    public function templateBulkCopy(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'template_ids' => ['required', 'array', 'min:1', 'max:20'],
            'template_ids.*' => ['required'],
            'audience_id' => ['required', 'string'],
            'folder_id' => ['nullable', 'string'],
        ]);

        $success = 0;
        $failed = [];
        $folderId = trim((string) ($validated['folder_id'] ?? ''));

        foreach (array_values(array_unique($validated['template_ids'])) as $templateId) {
            try {
                $this->copyMailchimpTemplateViaCampaign(
                    $templateId,
                    $validated['audience_id'],
                    $folderId !== '' ? $folderId : null
                );
                $success++;
            } catch (Throwable $e) {
                $failed[] = $templateId . ': ' . $e->getMessage();
            }
        }

        if ($failed) {
            return back()->with(
                'warning',
                $success . ' template(s) copied; ' . count($failed) . ' failed. ' . implode(' | ', array_slice($failed, 0, 3))
            );
        }

        return back()->with('success', $success . ' template(s) copied.');
    }

    public function templateStore(Request $request)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'html' => ['required', 'string'],
            'folder_id' => ['nullable', 'string'],
        ]);

        try {
            $this->mailchimp->createTemplate($validated['name'], $validated['html'], $validated['folder_id'] ?? null);
            return back()->with('success', 'Template created.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function templateUpdate(Request $request, string $templateId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'folder_id' => ['nullable', 'string'],
            'html' => ['nullable', 'string'],
        ]);

        try {
            $payload = ['name' => $validated['name']];
            if ($request->has('folder_id')) {
                $payload['folder_id'] = $validated['folder_id'] ?? '';
            }
            if (!empty($validated['html'])) {
                $payload['html'] = $validated['html'];
            }

            $this->mailchimp->updateTemplate($templateId, $payload);
            return back()->with('success', 'Template updated.');
        } catch (Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function templateDestroy(Request $request, string $templateId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'template_name' => ['required', 'string'],
            'confirm_text' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_text']) !== trim($validated['template_name'])) {
            return back()->with('error', 'Delete confirmation did not match the template name.');
        }

        try {
            $this->mailchimp->deleteTemplate($templateId);
            return back()->with('success', 'Template deleted/inactivated in Mailchimp.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function templateFolderStore(Request $request)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate(['name' => ['required', 'string', 'max:150']]);

        try {
            $this->mailchimp->createTemplateFolder($validated['name']);
            return back()->with('success', 'Template folder created.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function templateFolderUpdate(Request $request, string $folderId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate(['name' => ['required', 'string', 'max:150']]);

        try {
            $this->mailchimp->updateTemplateFolder($folderId, $validated['name']);
            return back()->with('success', 'Template folder renamed.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function templateFolderDestroy(Request $request, string $folderId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'folder_name' => ['required', 'string'],
            'confirm_text' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_text']) !== trim($validated['folder_name'])) {
            return back()->with('error', 'Delete confirmation did not match the folder name.');
        }

        try {
            $this->mailchimp->deleteTemplateFolder($folderId);
            return back()->with('success', 'Template folder deleted. Templates were left unfiled by Mailchimp.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* =====================================================================
     | Campaigns
     * ===================================================================== */

    public function campaigns(Request $request)
    {
        $this->requireMarketingAccess();

        $campaigns = collect();
        $audiences = [];
        $templates = [];
        $segments = [];
        $error = null;
        $defaultAudienceId = null;
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(10, (int) $request->get('per_page', 50)));

        try {
            $params = ['count' => 1000];
            if ($request->filled('status')) {
                $params['status'] = $request->status;
            }

            $allCampaigns = collect($this->mailchimp->listCampaigns($params)['campaigns'] ?? []);

            if ($request->filled('search')) {
                $needle = strtolower(trim((string) $request->search));
                $allCampaigns = $allCampaigns->filter(fn ($campaign) => str_contains(
                    strtolower(
                        ($campaign['id'] ?? '') . ' ' .
                        data_get($campaign, 'settings.title', '') . ' ' .
                        data_get($campaign, 'settings.subject_line', '') . ' ' .
                        data_get($campaign, 'recipients.list_name', '')
                    ),
                    $needle
                ));
            }

            $allCampaigns = $allCampaigns->sortByDesc(
                fn ($campaign) => (string) ($campaign['send_time'] ?? $campaign['create_time'] ?? '')
            )->values();

            $campaigns = new LengthAwarePaginator(
                $allCampaigns->slice(($page - 1) * $perPage, $perPage)->values(),
                $allCampaigns->count(),
                $perPage,
                $page,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );

            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $templates = $this->mailchimp->listTemplates(['count' => 1000])['templates'] ?? [];
            $defaultAudienceId = $this->mailchimp->defaultAudienceId();

            if ($defaultAudienceId) {
                $segments = $this->mailchimp->listSegments($defaultAudienceId, ['count' => 1000])['segments'] ?? [];
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
            $campaigns = new LengthAwarePaginator([], 0, $perPage, $page, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        }

        return view('pages.marketing.campaigns', compact(
            'campaigns',
            'audiences',
            'templates',
            'segments',
            'defaultAudienceId',
            'error',
            'perPage'
        ));
    }

    public function campaignEdit(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);
            $content = $this->mailchimp->getCampaignContent($campaignId);
            $checklist = $this->mailchimp->getCampaignChecklist($campaignId);

            $report = null;
            if (in_array($campaign['status'] ?? '', ['sent', 'sending'], true)) {
                try {
                    $report = $this->mailchimp->getCampaignReport($campaignId);
                } catch (Throwable) {
                    $report = null;
                }
            }

            $audiences = $this->mailchimp->listAudiences(['count' => 100])['lists'] ?? [];
            $listId = data_get($campaign, 'recipients.list_id') ?: $this->mailchimp->defaultAudienceId();
            $segments = $listId
                ? ($this->mailchimp->listSegments($listId, ['count' => 1000])['segments'] ?? [])
                : [];

            return view('pages.marketing.campaign-edit', compact(
                'campaign',
                'content',
                'checklist',
                'report',
                'audiences',
                'segments',
                'campaignId'
            ));
        } catch (Throwable $e) {
            return redirect()
                ->route('marketing.campaigns.index')
                ->with('error', $e->getMessage());
        }
    }

    public function campaignDetails(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);
            $content = $this->mailchimp->getCampaignContent($campaignId);
            $checklist = $this->mailchimp->getCampaignChecklist($campaignId);
            $report = null;

            if (in_array($campaign['status'] ?? '', ['sent', 'sending'], true)) {
                try {
                    $report = $this->mailchimp->getCampaignReport($campaignId);
                } catch (Throwable) {
                    $report = null;
                }
            }

            return response()->json([
                'success' => true,
                'campaign' => $campaign,
                'content' => $content,
                'checklist' => $checklist,
                'report' => $report,
            ]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function campaignStore(Request $request)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'audience_id' => ['required', 'string'],
            'segment_id' => ['nullable', 'string'],
            'title' => ['required', 'string', 'max:150'],
            'subject_line' => ['required', 'string', 'max:150'],
            'preview_text' => ['nullable', 'string', 'max:255'],
            'from_name' => ['required', 'string', 'max:150'],
            'reply_to' => ['required', 'email'],
            'template_id' => ['nullable', 'integer'],
        ]);

        try {
            $recipients = ['list_id' => $validated['audience_id']];

            if (!empty($validated['segment_id'])) {
                $recipients['segment_opts'] = [
                    'saved_segment_id' => (int) $validated['segment_id'],
                ];
            }

            $settings = [
                'title' => $validated['title'],
                'subject_line' => $validated['subject_line'],
                'preview_text' => $validated['preview_text'] ?? '',
                'from_name' => $validated['from_name'],
                'reply_to' => $validated['reply_to'],
            ];

            $contentType = 'template';

            if (!empty($validated['template_id'])) {
                $settings['template_id'] = (int) $validated['template_id'];

                try {
                    $selectedTemplate = $this->mailchimp->getTemplate($validated['template_id']);
                    if (($selectedTemplate['content_type'] ?? '') === 'multichannel') {
                        $contentType = 'multichannel';
                    }
                } catch (Throwable) {
                    // Keep the Classic/template content type fallback.
                }
            }

            $campaign = $this->mailchimp->createCampaign([
                'type' => 'regular',
                'content_type' => $contentType,
                'recipients' => $recipients,
                'settings' => $settings,
                'tracking' => [
                    'opens' => true,
                    'html_clicks' => true,
                    'text_clicks' => true,
                    'ecomm360' => true,
                ],
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'campaign' => $campaign,
                    'edit_url' => route('marketing.campaigns.edit', $campaign['id']),
                ]);
            }

            return redirect()
                ->route('marketing.campaigns.edit', $campaign['id'])
                ->with('success', 'Campaign draft created. Complete the content, test it, then schedule or send it.');
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function campaignUpdate(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);
            $status = (string) ($campaign['status'] ?? 'save');
            $isEditable = in_array($status, ['save', 'paused'], true);

            $lifecycleAction = trim((string) $request->input('lifecycle_action', ''));

            $allowedLifecycleActions = array_keys(
                $this->availableCampaignLifecycleActions($campaign)
            );

            if (
                $lifecycleAction !== ''
                && !in_array($lifecycleAction, $allowedLifecycleActions, true)
            ) {
                return back()->with(
                    'error',
                    'That lifecycle action is not available for the current Mailchimp campaign state.'
                );
            }

            if ($isEditable) {
                $validated = $request->validate([
                    'title' => ['required', 'string', 'max:150'],
                    'subject_line' => ['required', 'string', 'max:150'],
                    'preview_text' => ['nullable', 'string', 'max:255'],
                    'from_name' => ['required', 'string', 'max:150'],
                    'reply_to' => ['required', 'email'],
                    'audience_id' => ['required', 'string'],
                    'segment_id' => ['nullable', 'string'],
                    'html' => ['nullable', 'string'],
                    'plain_text' => ['nullable', 'string'],
                    'lifecycle_action' => ['nullable', 'string'],
                ]);

                $recipients = [
                    'list_id' => $validated['audience_id'],
                ];

                if (!empty($validated['segment_id'])) {
                    $recipients['segment_opts'] = [
                        'saved_segment_id' => (int) $validated['segment_id'],
                    ];
                }

                $this->mailchimp->updateCampaign($campaignId, [
                    'recipients' => $recipients,
                    'settings' => [
                        'title' => $validated['title'],
                        'subject_line' => $validated['subject_line'],
                        'preview_text' => $validated['preview_text'] ?? '',
                        'from_name' => $validated['from_name'],
                        'reply_to' => $validated['reply_to'],
                    ],
                ]);

                $contentPayload = [];

                if (
                    array_key_exists('html', $validated)
                    && trim((string) ($validated['html'] ?? '')) !== ''
                ) {
                    $contentPayload['html'] = (string) $validated['html'];
                }

                if (array_key_exists('plain_text', $validated)) {
                    $contentPayload['plain_text'] = (string) ($validated['plain_text'] ?? '');
                }

                if ($contentPayload !== []) {
                    $this->mailchimp->setCampaignContent(
                        $campaignId,
                        $contentPayload
                    );
                }
            } else {
                /*
                 * Sent / scheduled / sending campaigns cannot have their
                 * settings or content edited through Mailchimp. Allow this
                 * same Save button to apply only a valid lifecycle action.
                 */
                $request->validate([
                    'lifecycle_action' => ['required', 'string'],
                ]);
            }

            if ($lifecycleAction !== '') {
                return $this->applyCampaignLifecycleAction(
                    $campaignId,
                    $campaign,
                    $lifecycleAction
                );
            }

            return back()->with(
                'success',
                'Campaign settings and content saved.'
            );
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function campaignContentUpdate(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'html' => ['nullable', 'string'],
            'plain_text' => ['nullable', 'string'],
        ]);

        if (empty($validated['html']) && empty($validated['plain_text'])) {
            return back()->with('error', 'Enter HTML or plain-text content.');
        }

        try {
            $payload = [];
            if (!empty($validated['html'])) {
                $payload['html'] = $validated['html'];
            }
            if (!empty($validated['plain_text'])) {
                $payload['plain_text'] = $validated['plain_text'];
            }
            $this->mailchimp->setCampaignContent($campaignId, $payload);
            return back()->with('success', 'Campaign content updated.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignSchedule(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'schedule_time' => ['required', 'date'],
            'timewarp' => ['nullable', 'boolean'],
        ]);

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (($campaign['status'] ?? '') !== 'save') {
                return back()->with(
                    'error',
                    'Only a Mailchimp draft campaign can be scheduled. Unschedule it first if necessary.'
                );
            }

            if (!in_array(($campaign['type'] ?? ''), ['regular', 'plaintext'], true)) {
                return back()->with(
                    'error',
                    'This campaign type is not scheduled through the standard Mailchimp schedule action.'
                );
            }

            $checklist = $this->mailchimp->getCampaignChecklist($campaignId);

            if (!($checklist['is_ready'] ?? false)) {
                $problems = collect($checklist['items'] ?? [])
                    ->filter(fn ($item) => ($item['type'] ?? '') !== 'success')
                    ->map(
                        fn ($item) =>
                            ($item['heading'] ?? 'Issue') . ': ' .
                            ($item['details'] ?? '')
                    )
                    ->take(4)
                    ->implode(' | ');

                return back()->withInput()->with(
                    'error',
                    'Campaign is not ready to schedule. ' . $problems
                );
            }

            $timezone = config('app.timezone', 'UTC');

            $requested = Carbon::parse(
                $validated['schedule_time'],
                $timezone
            )->second(0);

            if ($requested->lte(now($timezone)->addMinutes(2))) {
                return back()->withInput()->with(
                    'error',
                    'Choose a schedule time at least a few minutes in the future.'
                );
            }

            $scheduledLocal = $this->roundToNextQuarterHour($requested);
            $scheduledUtc = $scheduledLocal->copy()->utc();

            $this->mailchimp->scheduleCampaign(
                $campaignId,
                $scheduledUtc->format('Y-m-d\TH:i:s\Z'),
                $request->boolean('timewarp')
            );

            $message =
                'Campaign scheduled for ' .
                $scheduledLocal->format('M d, Y h:i A') .
                ' ' . $timezone . '.';

            if (!$scheduledLocal->equalTo($requested)) {
                $message .=
                    ' Mailchimp schedules on 15-minute boundaries, so the requested time was rounded up.';
            }

            return back()->with('success', $message);
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function campaignUnschedule(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                !array_key_exists(
                    'unschedule',
                    $this->availableCampaignLifecycleActions($campaign)
                )
            ) {
                return back()->with(
                    'error',
                    'Unschedule is not available for the current Mailchimp campaign state.'
                );
            }

            $this->mailchimp->unscheduleCampaign($campaignId);

            return back()->with(
                'success',
                'Campaign unscheduled and returned to draft.'
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignSend(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                !array_key_exists(
                    'send',
                    $this->availableCampaignLifecycleActions($campaign)
                )
            ) {
                return back()->with(
                    'error',
                    'Send Now is not available for the current Mailchimp campaign state.'
                );
            }

            $checklist = $this->mailchimp->getCampaignChecklist($campaignId);

            if (!($checklist['is_ready'] ?? false)) {
                $problems = collect($checklist['items'] ?? [])
                    ->filter(fn ($item) => ($item['type'] ?? '') !== 'success')
                    ->map(
                        fn ($item) =>
                            ($item['heading'] ?? 'Issue') . ': ' .
                            ($item['details'] ?? '')
                    )
                    ->take(4)
                    ->implode(' | ');

                return back()->with(
                    'error',
                    'Campaign is not ready to send. ' . $problems
                );
            }

            $this->mailchimp->sendCampaign($campaignId);

            return back()->with(
                'success',
                'Campaign send started.'
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignTest(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'test_emails' => ['required', 'string'],
            'send_type' => ['required', 'in:html,plaintext'],
        ]);

        $emails = $this->emailValues($validated['test_emails']);

        if (!$emails) {
            return back()->with(
                'error',
                'Enter at least one valid test email.'
            );
        }

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (($campaign['status'] ?? '') !== 'save') {
                return back()->with(
                    'error',
                    'Send Test is shown only for a Mailchimp draft campaign.'
                );
            }

            $this->mailchimp->sendCampaignTest(
                $campaignId,
                $emails,
                $validated['send_type']
            );

            return back()->with(
                'success',
                'Test email request sent to Mailchimp.'
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignReplicate(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                !in_array(
                    ($campaign['status'] ?? ''),
                    ['save', 'sent'],
                    true
                )
            ) {
                return back()->with(
                    'error',
                    'Mailchimp only supports campaign replication from a saved draft or sent campaign.'
                );
            }

            $copy = $this->mailchimp->replicateCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $copy['id'])
                ->with(
                    'success',
                    'Campaign replicated as a new draft.'
                );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignResend(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();

        $validated = $request->validate([
            'shortcut_type' => [
                'required',
                'in:to_non_openers,to_new_subscribers,to_non_clickers,to_non_purchasers',
            ],
        ]);

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                ($campaign['status'] ?? '') !== 'sent'
                || !($campaign['resendable'] ?? false)
            ) {
                return back()->with(
                    'error',
                    'Mailchimp does not currently mark this campaign as resendable.'
                );
            }

            $copy = $this->mailchimp->resendCampaign(
                $campaignId,
                $validated['shortcut_type']
            );

            return redirect()
                ->route('marketing.campaigns.edit', $copy['id'])
                ->with(
                    'success',
                    'Resend campaign draft created.'
                );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignCancel(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                ($campaign['status'] ?? '') !== 'sending'
                || !data_get($campaign, 'delivery_status.can_cancel', false)
            ) {
                return back()->with(
                    'error',
                    'Mailchimp does not currently allow this campaign send to be cancelled.'
                );
            }

            $this->mailchimp->cancelCampaignSend($campaignId);

            return back()->with(
                'success',
                'Campaign cancellation requested.'
            );
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignPause(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                ($campaign['type'] ?? '') !== 'rss'
                || !in_array(
                    ($campaign['status'] ?? ''),
                    ['schedule', 'sending'],
                    true
                )
            ) {
                return back()->with(
                    'error',
                    'Pause RSS is not available for this campaign state.'
                );
            }

            $this->mailchimp->pauseRssCampaign($campaignId);

            return back()->with('success', 'RSS campaign paused.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignResume(string $campaignId)
    {
        $this->requireMarketingAccess();

        try {
            $campaign = $this->mailchimp->getCampaign($campaignId);

            if (
                ($campaign['type'] ?? '') !== 'rss'
                || ($campaign['status'] ?? '') !== 'paused'
            ) {
                return back()->with(
                    'error',
                    'Resume RSS is not available for this campaign state.'
                );
            }

            $this->mailchimp->resumeRssCampaign($campaignId);

            return back()->with('success', 'RSS campaign resumed.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function campaignDestroy(Request $request, string $campaignId)
    {
        $this->requireMarketingAccess();
        $validated = $request->validate([
            'campaign_title' => ['required', 'string'],
            'confirm_text' => ['required', 'string'],
        ]);

        if (trim($validated['confirm_text']) !== trim($validated['campaign_title'])) {
            return back()->with('error', 'Delete confirmation did not match the campaign title.');
        }

        try {
            $this->mailchimp->deleteCampaign($campaignId);
            return back()->with('success', 'Campaign deleted.');
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function apiDiagnostics()
    {
        $this->requireMarketingAccess();

        $tests = [];
        $audienceId = null;

        $run = function (string $name, callable $callback) use (&$tests) {
            try {
                $result = $callback();

                $tests[] = [
                    'name' => $name,
                    'success' => true,
                    'message' => 'OK',
                    'result' => $result,
                ];
            } catch (Throwable $e) {
                $tests[] = [
                    'name' => $name,
                    'success' => false,
                    'message' => $e->getMessage(),
                    'result' => null,
                ];
            }
        };

        $run('Ping', fn () => $this->mailchimp->ping());

        $run('List Audiences', function () use (&$audienceId) {
            $result = $this->mailchimp->listAudiences(['count' => 5]);
            $audienceId = $result['lists'][0]['id'] ?? null;
            return [
                'total_items' => $result['total_items'] ?? count($result['lists'] ?? []),
                'first_audience_id' => $audienceId,
            ];
        });

        if (!$audienceId) {
            try {
                $audienceId = $this->mailchimp->defaultAudienceId();
            } catch (Throwable) {
                $audienceId = null;
            }
        }

        if ($audienceId) {
            $run('Read Audience', fn () => $this->mailchimp->getAudience($audienceId));
            $run('Read Members', fn () => $this->mailchimp->listMembers($audienceId, ['count' => 1]));
            $run('Read Segments', fn () => $this->mailchimp->listSegments($audienceId, ['count' => 1]));
        }

        $run('Read Templates', fn () => $this->mailchimp->listTemplates(['count' => 1]));
        $run('Read Campaigns', fn () => $this->mailchimp->listCampaigns(['count' => 1]));

        return view('pages.marketing.api-test', compact('tests', 'audienceId'));
    }

    protected function requireStaticSegment(string $listId, string $segmentId): array
    {
        $segments = $this->mailchimp->listSegments(
            $listId,
            ['count' => 1000]
        )['segments'] ?? [];

        $segment = collect($segments)->first(function ($candidate) use ($segmentId) {
            return (string) ($candidate['id'] ?? '') === (string) $segmentId
                && ($candidate['type'] ?? '') === 'static';
        });

        if (!$segment) {
            throw new RuntimeException(
                'The selected segment was not found in the destination audience, or it is not a static segment.'
            );
        }

        return $segment;
    }

    protected function moveMailchimpContact(
        string $sourceListId,
        string $subscriberHash,
        string $destinationListId,
        ?array $destinationSegment = null
    ): array {
        $sourceMember = $this->mailchimp->getMember(
            $sourceListId,
            $subscriberHash
        );

        $email = trim((string) ($sourceMember['email_address'] ?? ''));

        if ($email === '') {
            throw new RuntimeException('Mailchimp did not return an email address for this contact.');
        }

        /*
         * Same audience = segment assignment only.
         */
        if ($sourceListId === $destinationListId) {
            if (!$destinationSegment) {
                throw new RuntimeException(
                    'Choose a static segment when the destination audience is the current audience.'
                );
            }

            $tags = $this->mailchimp->listMemberTags(
                $sourceListId,
                $subscriberHash
            )['tags'] ?? [];

            $tagNames = collect($tags)
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->all();

            $segmentName = strtolower(
                trim((string) ($destinationSegment['name'] ?? ''))
            );

            if ($segmentName !== '' && in_array($segmentName, $tagNames, true)) {
                return [
                    'action' => 'already_in_segment',
                    'email' => $email,
                    'member' => $sourceMember,
                ];
            }

            $this->mailchimp->addSegmentMember(
                $sourceListId,
                (string) $destinationSegment['id'],
                $email
            );

            return [
                'action' => 'added_segment',
                'email' => $email,
                'member' => $sourceMember,
            ];
        }

        /*
         * Mailchimp's own audience move/copy workflow is limited to subscribed
         * contacts. Do not silently change consent for unsubscribed/cleaned
         * contacts just to make a cross-audience transfer work.
         */
        if (($sourceMember['status'] ?? '') !== 'subscribed') {
            throw new RuntimeException(
                'Only subscribed contacts can be moved to another audience. This contact is ' .
                ucfirst((string) ($sourceMember['status'] ?? 'unknown')) . '.'
            );
        }

        /*
         * Copy only merge fields that also exist in the destination audience.
         */
        $destinationFields = $this->mailchimp->ensureEncoreContactMergeFields(
            $destinationListId
        );

        $availableTags = collect($destinationFields)
            ->pluck('tag')
            ->map(fn ($tag) => strtoupper(trim((string) $tag)))
            ->filter()
            ->all();

        $mergePayload = [];

        foreach (($sourceMember['merge_fields'] ?? []) as $tag => $value) {
            $tag = strtoupper(trim((string) $tag));

            if (
                $tag !== ''
                && in_array($tag, $availableTags, true)
                && $value !== null
                && $value !== ''
            ) {
                $mergePayload[$tag] = $value;
            }
        }

        $copyPayload = [
            'status_if_new' => 'subscribed',
            'skip_merge_validation' => true,
        ];

        if ($mergePayload !== []) {
            $copyPayload['merge_fields'] = $mergePayload;
        }

        foreach (['email_type', 'language', 'vip'] as $key) {
            if (
                array_key_exists($key, $sourceMember)
                && $sourceMember[$key] !== null
                && $sourceMember[$key] !== ''
            ) {
                $copyPayload[$key] = $sourceMember[$key];
            }
        }

        $destinationMember = $this->mailchimp->upsertMember(
            $destinationListId,
            $email,
            $copyPayload
        );

        $destinationHash = $destinationMember['id']
            ?? $this->mailchimp->subscriberHash($email);

        if ($destinationSegment) {
            $targetTags = $this->mailchimp->listMemberTags(
                $destinationListId,
                $destinationHash
            )['tags'] ?? [];

            $targetTagNames = collect($targetTags)
                ->pluck('name')
                ->map(fn ($name) => strtolower(trim((string) $name)))
                ->all();

            $segmentName = strtolower(
                trim((string) ($destinationSegment['name'] ?? ''))
            );

            if (
                $segmentName === ''
                || !in_array($segmentName, $targetTagNames, true)
            ) {
                $this->mailchimp->addSegmentMember(
                    $destinationListId,
                    (string) $destinationSegment['id'],
                    $email
                );
            }
        }

        /*
         * Archive the source only after the destination copy + segment step
         * succeeded. This makes "move" a safe copy-then-archive operation.
         */
        try {
            $this->mailchimp->archiveMember(
                $sourceListId,
                $subscriberHash
            );
        } catch (Throwable $e) {
            throw new RuntimeException(
                'The contact was copied to the destination audience, but the source contact could not be archived: ' .
                $e->getMessage()
            );
        }

        return [
            'action' => 'moved_audience',
            'email' => $email,
            'member' => $destinationMember,
        ];
    }

    protected function copyMailchimpTemplateViaCampaign(
        int|string $templateId,
        string $audienceId,
        ?string $folderId = null
    ): array {
        $template = $this->mailchimp->getTemplate($templateId);
        $audience = $this->mailchimp->getAudience($audienceId);
        $defaults = $audience['campaign_defaults'] ?? [];

        $fromName = trim((string) ($defaults['from_name'] ?? config('app.name', 'Encore')));
        $replyTo = trim((string) ($defaults['from_email'] ?? config('mail.from.address') ?? optional(auth()->user())->email ?? 'noreply@example.com'));

        if ($fromName === '') {
            $fromName = config('app.name', 'Encore');
        }

        if (!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyTo = optional(auth()->user())->email ?: 'noreply@example.com';
        }

        $helperCampaignId = null;

        try {
            $helperContentType = ($template['content_type'] ?? '') === 'multichannel'
                ? 'multichannel'
                : 'template';

            $helperCampaign = $this->mailchimp->createCampaign([
                'type' => 'regular',
                'content_type' => $helperContentType,
                'recipients' => [
                    'list_id' => $audienceId,
                ],
                'settings' => [
                    'title' => '__Encore Template Copy ' . $templateId,
                    'subject_line' => 'Template copy helper',
                    'from_name' => $fromName,
                    'reply_to' => $replyTo,
                    'template_id' => (int) $templateId,
                ],
            ]);

            $helperCampaignId = $helperCampaign['id'] ?? null;

            if (!$helperCampaignId) {
                throw new RuntimeException('Mailchimp did not return a helper campaign id.');
            }

            $content = $this->mailchimp->getCampaignContent($helperCampaignId);
            $html = trim((string) ($content['html'] ?? $content['archive_html'] ?? ''));

            if ($html === '') {
                throw new RuntimeException(
                    'Mailchimp did not expose rendered HTML for this template, so it could not be copied.'
                );
            }

            $copyName = trim((string) ($template['name'] ?? 'Template')) . ' - Copy';

            return $this->mailchimp->createTemplate(
                $copyName,
                $html,
                $folderId
            );
        } finally {
            if ($helperCampaignId) {
                try {
                    $this->mailchimp->deleteCampaign($helperCampaignId);
                } catch (Throwable) {
                    // Do not hide a successful template copy because helper cleanup failed.
                }
            }
        }
    }

    protected function assertMailchimpTemplateShareUrl(string $url): void
    {
        $parts = parse_url($url);

        if (!is_array($parts)) {
            throw new RuntimeException('Invalid Mailchimp template share link.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? '')));
        $path = strtolower((string) ($parts['path'] ?? ''));
        $query = strtolower((string) ($parts['query'] ?? ''));

        if ($scheme !== 'https') {
            throw new RuntimeException('Use the HTTPS Mailchimp template share link.');
        }

        if (
            $host !== 'mailchimp.com'
            && !str_ends_with($host, '.mailchimp.com')
        ) {
            throw new RuntimeException(
                'Paste the Mailchimp Share by URL link, not a normal webpage URL.'
            );
        }

        if (
            !str_contains($path, 'share')
            && !str_contains($path, 'template')
            && !str_contains($query, 'share')
            && !str_contains($query, 'template')
        ) {
            throw new RuntimeException(
                'This does not look like a Mailchimp template share link.'
            );
        }
    }

    protected function availableCampaignLifecycleActions(array $campaign): array
    {
        $status = (string) ($campaign['status'] ?? 'save');
        $type = (string) ($campaign['type'] ?? 'regular');

        $actions = [];

        if ($status === 'save') {
            $actions['send'] = $type === 'rss'
                ? 'Start RSS Campaign'
                : 'Send Now';
        }

        if ($status === 'schedule' && $type !== 'rss') {
            $actions['unschedule'] = 'Unschedule';
        }

        if (in_array($status, ['save', 'sent'], true)) {
            $actions['replicate'] = 'Replicate';
        }

        if (
            $status === 'sending'
            && in_array($type, ['regular', 'plaintext'], true)
            && data_get($campaign, 'delivery_status.can_cancel', false)
        ) {
            $actions['cancel'] = 'Cancel Send';
        }

        if ($type === 'rss') {
            if ($status === 'paused') {
                $actions['resume'] = 'Resume RSS';
            } elseif (in_array($status, ['schedule', 'sending'], true)) {
                $actions['pause'] = 'Pause RSS';
            }
        }

        return $actions;
    }

    protected function applyCampaignLifecycleAction(
        string $campaignId,
        array $campaign,
        string $action
    ) {
        $allowed = $this->availableCampaignLifecycleActions($campaign);

        if (!array_key_exists($action, $allowed)) {
            return back()->with(
                'error',
                'That lifecycle action is not available for the current Mailchimp campaign state.'
            );
        }

        if ($action === 'send') {
            $checklist = $this->mailchimp->getCampaignChecklist($campaignId);

            if (!($checklist['is_ready'] ?? false)) {
                $problems = collect($checklist['items'] ?? [])
                    ->filter(fn ($item) => ($item['type'] ?? '') !== 'success')
                    ->map(
                        fn ($item) =>
                            ($item['heading'] ?? 'Issue') . ': ' .
                            ($item['details'] ?? '')
                    )
                    ->take(4)
                    ->implode(' | ');

                return back()->with(
                    'error',
                    'Campaign is not ready to send. ' . $problems
                );
            }

            $this->mailchimp->sendCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $campaignId)
                ->with('success', 'Campaign send started.');
        }

        if ($action === 'unschedule') {
            $this->mailchimp->unscheduleCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $campaignId)
                ->with(
                    'success',
                    'Campaign unscheduled and returned to draft.'
                );
        }

        if ($action === 'replicate') {
            $copy = $this->mailchimp->replicateCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $copy['id'])
                ->with(
                    'success',
                    'Campaign replicated as a new draft.'
                );
        }

        if ($action === 'cancel') {
            $this->mailchimp->cancelCampaignSend($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $campaignId)
                ->with(
                    'success',
                    'Campaign cancellation requested.'
                );
        }

        if ($action === 'pause') {
            $this->mailchimp->pauseRssCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $campaignId)
                ->with('success', 'RSS campaign paused.');
        }

        if ($action === 'resume') {
            $this->mailchimp->resumeRssCampaign($campaignId);

            return redirect()
                ->route('marketing.campaigns.edit', $campaignId)
                ->with('success', 'RSS campaign resumed.');
        }

        return back()->with(
            'error',
            'Unsupported campaign lifecycle action.'
        );
    }

    /* =====================================================================
     | Helpers
     * ===================================================================== */

    protected function systemContactModelClass(): string
    {
        foreach ([
            \App\Models\Contact::class,
        ] as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Could not find the project Contact model. Expected App\\Models\\Contact, App\\Models\\Contacts, or App\\Contact.'
        );
    }
    protected function storeContactModelClass(): string
    {
        foreach ([
            \App\Models\StoreCustomer::class,
        ] as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Could not find the project StoreCustomer model. Expected App\\Models\\StoreCustomer, App\\Models\\StoreCustomers, or App\\StoreCustomer.'
        );
    }

    protected function systemContactValue($contact, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            $value = data_get($contact, $key);
            if ($value !== null && trim((string) $value) !== '') {
                return $value;
            }
        }

        return $default;
    }

    protected function updateModelSyncColumns($model, array $values): void
    {
        $table = $model->getTable();
        $columns = Schema::getColumnListing($table);
        $payload = array_intersect_key($values, array_flip($columns));

        if ($payload === []) {
            return;
        }

        $model->newQuery()
            ->where($model->getKeyName(), $model->getKey())
            ->update($payload);
    }

    protected function updateSubscribeLogSyncColumnsByEmail(string $email, array $values): void
    {
        $model = new SubscribeLog();
        $columns = Schema::getColumnListing($model->getTable());
        $payload = array_intersect_key($values, array_flip($columns));

        if ($payload === []) {
            return;
        }

        SubscribeLog::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim($email))])
            ->update($payload);
    }

    protected function syncSystemContact($contact, string $listId, ?string $segmentId = null): array
    {
        $email = trim((string) $this->systemContactValue($contact, ['email'], ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('System contact email is invalid.');
        }

        $mergeFields = $this->mailchimp->ensureEncoreContactMergeFields($listId);
        $availableTags = collect($mergeFields)
            ->pluck('tag')
            ->map(fn ($tag) => strtoupper(trim((string) $tag)))
            ->filter()
            ->all();

        /*
         * System Contacts always enter Mailchimp with a fixed platform value.
         * Only fields that exist as Mailchimp merge fields are included.
         */
        $candidateFields = [
            'FNAME' => trim((string) $this->systemContactValue($contact, ['first_name', 'firstname'], '')),
            'LNAME' => trim((string) $this->systemContactValue($contact, ['last_name', 'lastname'], '')),
            'PLATFORM' => 'Encore Customers',
            'SPORT' => trim((string) $this->systemContactValue($contact, ['sport'], '')),
            'STATE' => trim((string) $this->systemContactValue($contact, ['state', 'shipping_state'], '')),
        ];

        $mergePayload = [];
        foreach ($candidateFields as $tag => $value) {
            if ($value !== '' && in_array($tag, $availableTags, true)) {
                $mergePayload[$tag] = $value;
            }
        }

        $payload = [
            'status_if_new' => 'subscribed',
            'skip_merge_validation' => true,
        ];

        if ($mergePayload !== []) {
            $payload['merge_fields'] = $mergePayload;
        }

        $member = $this->mailchimp->upsertMember($listId, $email, $payload);
        $hash = $this->mailchimp->subscriberHash($email);

        if ($segmentId) {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            if (($segment['type'] ?? '') !== 'static') {
                throw new RuntimeException('Selected segment is not a static segment.');
            }

            $this->mailchimp->batchSegmentMembers($listId, $segmentId, [$email], []);
        }

        $this->updateModelSyncColumns($contact, [
            'mailchimp_audience_id' => $listId,
            'mailchimp_segment_id' => $segmentId,
            'mailchimp_member_id' => $member['id'] ?? null,
            'mailchimp_subscriber_hash' => $hash,
            'mailchimp_status' => $member['status'] ?? null,
            'mailchimp_rating' => $member['member_rating'] ?? null,
            'mailchimp_last_changed_at' => !empty($member['last_changed']) ? Carbon::parse($member['last_changed']) : null,
            'mailchimp_synced_at' => now(),
            'mailchimp_sync_error' => null,
        ]);

        return $member;
    }

    protected function syncStoreContact(
        $contact,
        string $listId,
        array $mergeFields,
        ?string $segmentId = null
    ): array {
        $email = trim((string) data_get($contact, 'email', ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'Store customer email is invalid.'
            );
        }

        $availableTags = collect($mergeFields)
            ->pluck('tag')
            ->map(
                fn ($tag) => strtoupper(
                    trim((string) $tag)
                )
            )
            ->filter()
            ->all();

        $candidateFields = [
            'FNAME' => trim(
                (string) data_get($contact, 'first_name', '')
            ),
            'LNAME' => trim(
                (string) data_get($contact, 'last_name', '')
            ),
            'PLATFORM' => 'Encore Store Customers',
            'STATE' => trim(
                (string) data_get($contact, 'state', '')
            ),
        ];

        $mergePayload = [];

        foreach ($candidateFields as $tag => $value) {
            if (
                $value !== ''
                && in_array($tag, $availableTags, true)
            ) {
                $mergePayload[$tag] = $value;
            }
        }

        $payload = [
            'status_if_new' => 'subscribed',
            'skip_merge_validation' => true,
        ];

        if ($mergePayload !== []) {
            $payload['merge_fields'] = $mergePayload;
        }

        $member = $this->mailchimp->upsertMember(
            $listId,
            $email,
            $payload
        );

        $hash = $this->mailchimp->subscriberHash($email);

        if ($segmentId) {
            $segment = $this->mailchimp->getSegment(
                $listId,
                $segmentId
            );

            if (($segment['type'] ?? '') !== 'static') {
                throw new RuntimeException(
                    'Selected segment is not a static segment.'
                );
            }

            $this->mailchimp->batchSegmentMembers(
                $listId,
                $segmentId,
                [$email],
                []
            );
        }

        $this->updateModelSyncColumns($contact, [
            'mailchimp_audience_id' => $listId,
            'mailchimp_segment_id' => $segmentId,
            'mailchimp_member_id' => $member['id'] ?? null,
            'mailchimp_subscriber_hash' => $hash,
            'mailchimp_status' => $member['status'] ?? null,
            'mailchimp_rating' => $member['member_rating'] ?? null,
            'mailchimp_last_changed_at' =>
                !empty($member['last_changed'])
                    ? Carbon::parse($member['last_changed'])
                    : null,
            'mailchimp_synced_at' => now(),
            'mailchimp_sync_error' => null,
            'mailchimp_synced' => 1,
        ]);

        return $member;
    }

    public function updateStoreCustomerSyncStatus(Request $request)
    {
        $this->requireMarketingAccess();

        try {
            $modelClass = $this->storeContactModelClass();
            $model = new $modelClass();

            $columns = Schema::getColumnListing($model->getTable());

            if (!in_array('mailchimp_synced', $columns, true)) {
                throw new RuntimeException(
                    'The StoreCustomer table does not have the mailchimp_synced column.'
                );
            }

            // Fixed Mailchimp audience ID
            $listId = '9b73e34626';

            $offset = 0;
            $count = 100;
            $total = null;
            $mailchimpEmails = [];

            /*
            * Retrieve all Mailchimp email addresses before
            * modifying any local database records.
            */
            do {
                $response = retry(3, function () use (
                    $listId,
                    $count,
                    $offset
                ) {
                    return $this->mailchimp->listMembers(
                        $listId,
                        [
                            'count' => $count,
                            'offset' => $offset,
                            'fields' => 'members.email_address,total_items',
                        ]
                    );
                }, 1000);

                if (
                    !isset($response['members'], $response['total_items'])
                    || !is_array($response['members'])
                    || !is_numeric($response['total_items'])
                ) {
                    throw new RuntimeException(
                        'Invalid response received from Mailchimp.'
                    );
                }

                $members = $response['members'];
                $received = count($members);
                $reportedTotal = (int) $response['total_items'];

                if ($total !== null && $total !== $reportedTotal) {
                    throw new RuntimeException(
                        'Mailchimp audience changed during synchronization. Please retry.'
                    );
                }

                $total = $reportedTotal;

                foreach ($members as $member) {
                    $email = strtolower(
                        trim((string) ($member['email_address'] ?? ''))
                    );

                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException(
                            'Invalid member email received from Mailchimp.'
                        );
                    }

                    $mailchimpEmails[$email] = true;
                }

                $offset += $received;

                if ($received === 0 && $offset < $total) {
                    throw new RuntimeException(
                        'Mailchimp returned an incomplete contact list.'
                    );
                }

            } while ($offset < $total);

            if (count($mailchimpEmails) !== $total) {
                throw new RuntimeException(
                    'Mailchimp contact count mismatch. Please retry.'
                );
            }

            $emails = array_keys($mailchimpEmails);

            /*
            * Update local records only after successfully
            * retrieving the complete Mailchimp audience.
            */
            $result = $model->getConnection()->transaction(
                function () use ($modelClass, $emails) {

                    // Reset local synchronization statuses.
                    $modelClass::query()
                        ->where(function ($query) {
                            $query->whereNull('mailchimp_synced')
                                ->orWhere('mailchimp_synced', '!=', 0);
                        })
                        ->update([
                            'mailchimp_synced' => 0,
                        ]);

                    // Mark matching customers as synchronized.
                    foreach (array_chunk($emails, 500) as $chunk) {
                        $modelClass::query()
                            ->whereIn(
                                DB::raw('LOWER(TRIM(email))'),
                                $chunk
                            )
                            ->update([
                                'mailchimp_synced' => 1,
                            ]);
                    }

                    return [
                        'synced' => $modelClass::query()
                            ->where('mailchimp_synced', 1)
                            ->count(),

                        'unsynced' => $modelClass::query()
                            ->where('mailchimp_synced', 0)
                            ->count(),
                    ];
                }
            );

            $mailchimpCount = count($emails);

            return redirect()
                ->route('marketing.store-contacts.index')
                ->with(
                    'success',
                    "Sync status updated successfully. "
                    . "Audience: {$listId}. "
                    . "Mailchimp contacts: {$mailchimpCount}. "
                    . "Synced customers: {$result['synced']}. "
                    . "Unsynced customers: {$result['unsynced']}."
                );

        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('marketing.store-contacts.index')
                ->with(
                    'error',
                    'Mailchimp sync status update failed. '
                    . $e->getMessage()
                );
        }
    }

    protected function activeSports()
    {
        try {
            if (class_exists(\App\Models\Sport::class)) {
                $model = new \App\Models\Sport();
                $table = $model->getTable();
                $columns = Schema::hasTable($table)
                    ? Schema::getColumnListing($table)
                    : [];

                $orderColumn = in_array('name', $columns, true)
                    ? 'name'
                    : (in_array('sport_name', $columns, true)
                        ? 'sport_name'
                        : (in_array('title', $columns, true) ? 'title' : $model->getKeyName()));

                return \App\Models\Sport::query()
                    ->where('active', 1)
                    ->orderBy($orderColumn)
                    ->get();
            }

            if (Schema::hasTable('sports')) {
                $columns = Schema::getColumnListing('sports');

                $orderColumn = in_array('name', $columns, true)
                    ? 'name'
                    : (in_array('sport_name', $columns, true)
                        ? 'sport_name'
                        : (in_array('title', $columns, true) ? 'title' : 'id'));

                return DB::table('sports')
                    ->where('active', 1)
                    ->orderBy($orderColumn)
                    ->get();
            }
        } catch (Throwable) {
            // Fall through to the safe default below.
        }

        return collect([
            (object) [
                'id' => null,
                'name' => 'lacrosse',
            ],
        ]);
    }

    protected function syncSubscribeLog(
        SubscribeLog $subscriber,
        ?string $listId = null,
        ?string $segmentId = null
    ): array {
        if (!filter_var($subscriber->email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Subscriber email is invalid.');
        }

        $listId = $listId ?: $this->mailchimp->defaultAudienceId();
        if (!$listId) {
            throw new RuntimeException('No Mailchimp audience exists for this account.');
        }

        /*
         * SPORT and STATE are optional Encore merge fields. Mailchimp merge
         * fields are audience-defined, so create them when possible. If the
         * account cannot create another field, the sync still uses whichever
         * fields already exist.
         */
        $mergeFields = $this->mailchimp->ensureEncoreContactMergeFields($listId);
        $availableTags = collect($mergeFields)
            ->pluck('tag')
            ->map(fn ($tag) => strtoupper(trim((string) $tag)))
            ->filter()
            ->all();

        [$firstName, $lastName] = $this->splitName($subscriber->parent_name);

        $candidateFields = [
            'FNAME' => trim((string) $firstName),
            'LNAME' => trim((string) $lastName),
            'PLATFORM' => trim((string) ($subscriber->platform ?? '')),
            'SPORT' => trim((string) ($subscriber->sport ?? '')),
            'STATE' => trim((string) ($subscriber->state ?? '')),
        ];

        $mergePayload = [];
        foreach ($candidateFields as $tag => $value) {
            if ($value !== '' && in_array($tag, $availableTags, true)) {
                $mergePayload[$tag] = $value;
            }
        }

        $payload = [
            'status_if_new' => 'subscribed',
            'skip_merge_validation' => true,
        ];

        if ($mergePayload !== []) {
            $payload['merge_fields'] = $mergePayload;
        }

        $member = $this->mailchimp->upsertMember(
            $listId,
            $subscriber->email,
            $payload
        );

        $hash = $this->mailchimp->subscriberHash($subscriber->email);

        if ($segmentId) {
            $segment = $this->mailchimp->getSegment($listId, $segmentId);
            if (($segment['type'] ?? '') !== 'static') {
                throw new RuntimeException('Selected segment is not a static segment.');
            }

            $this->mailchimp->batchSegmentMembers($listId, $segmentId, [$subscriber->email], []);
        }

        $this->updateSubscribeLogSyncColumnsByEmail($subscriber->email, [
            'mailchimp_audience_id' => $listId,
            'mailchimp_segment_id' => $segmentId,
            'mailchimp_member_id' => $member['id'] ?? null,
            'mailchimp_subscriber_hash' => $hash,
            'mailchimp_status' => $member['status'] ?? null,
            'mailchimp_rating' => $member['member_rating'] ?? null,
            'mailchimp_last_changed_at' => !empty($member['last_changed']) ? Carbon::parse($member['last_changed']) : null,
            'mailchimp_synced_at' => now(),
            'mailchimp_sync_error' => null,
        ]);

        return $member;
    }

    protected function resolveAudienceId(Request $request): string
    {
        $listId = trim((string) $request->get('audience_id')) ?: $this->mailchimp->defaultAudienceId();
        if (!$listId) {
            throw new RuntimeException('No Mailchimp audience is available.');
        }
        return $listId;
    }

    protected function requireMarketingAccess(): void
    {
        if (!auth()->user()->can('view marketing module')) {
            abort(403, 'Permission Not Granted!');
        }
    }

    protected function csvValues(?string $value): array
    {
        return collect(explode(',', (string) $value))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function emailValues(?string $value): array
    {
        return collect(preg_split('/[\s,;]+/', (string) $value))
            ->map(fn ($email) => trim($email))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    protected function splitName(?string $name): array
    {
        $name = trim((string) $name);
        if ($name === '') {
            return ['', ''];
        }

        $parts = preg_split('/\s+/', $name);
        $first = array_shift($parts);
        return [$first, implode(' ', $parts)];
    }

    protected function roundToNextQuarterHour(Carbon $date): Carbon
    {
        $date = $date->copy()->second(0);
        $remainder = $date->minute % 15;
        if ($remainder !== 0) {
            $date->addMinutes(15 - $remainder);
        }
        return $date;
    }
}