@extends('layouts.app', [
    'activePage' => 'Marketing Store Customers',
    'titlePage' => __('Store Customers')
])

@section('order-header')
    <span>Store Customers</span>
@endsection

@section('content')

@include('pages.marketing.partials.styles')
<style>
    #storeSyncProgress { font-variant-numeric: tabular-nums; white-space: nowrap; }
    #storeSyncProgress:empty { display: none; }
    #confirmStoreContactSync { min-width: 126px; }
    #confirmStoreContactSync[aria-busy="true"] { opacity: 1; cursor: progress; }
</style>

@php
    $currentPage = $contacts->currentPage();
    $lastPage = $contacts->lastPage();

    $pageNumbers = [];

    if ($lastPage <= 7) {
        $pageNumbers = $lastPage > 0
            ? range(1, $lastPage)
            : [];
    } else {
        $pageNumbers[] = 1;

        $startPage = max(2, $currentPage - 2);
        $endPage = min($lastPage - 1, $currentPage + 2);

        if ($startPage > 2) {
            $pageNumbers[] = '...';
        }

        for ($p = $startPage; $p <= $endPage; $p++) {
            $pageNumbers[] = $p;
        }

        if ($endPage < $lastPage - 1) {
            $pageNumbers[] = '...';
        }

        $pageNumbers[] = $lastPage;
    }

@endphp


<div class="mc-page mc-page-wide">

    {{-- Error --}}
    @if($error)
        <div
            class="alert alert-warning py-2"
            style="font-size:10px;border-radius:2px;"
        >
            {{ $error }}
        </div>
    @endif


    {{-- Filters --}}
    <form
        method="GET"
        action="{{ route('marketing.store-contacts.index') }}"
        class="mc-toolbar"
    >

        <div class="mc-toolbar-left">

            {{-- Order Status --}}
            @if(in_array('is_ordered', $columns, true))

                <select
                    name="order_status"
                    class="form-control mc-control"
                    style="width:145px;"
                >
                    <option value="">
                        Order Status | All
                    </option>

                    <option
                        value="1"
                        {{ request('order_status') === '1' ? 'selected' : '' }}
                    >
                        Ordered
                    </option>

                    <option
                        value="0"
                        {{ request('order_status') === '0' ? 'selected' : '' }}
                    >
                        Without Order
                    </option>
                </select>

            @endif


            {{-- Mailchimp Sync Status --}}
            <select
                name="sync_status"
                class="form-control mc-control"
                style="width:150px;"
            >
                <option value="">
                    Sync Status | All
                </option>

                <option
                    value="synced"
                    {{ request('sync_status') === 'synced' ? 'selected' : '' }}
                >
                    Synced
                </option>

                <option
                    value="unsynced"
                    {{ request('sync_status') === 'unsynced' ? 'selected' : '' }}
                >
                    Unsynced
                </option>
            </select>


            {{-- Per Page --}}
            <select
                name="per_page"
                class="form-control mc-control"
                style="width:105px;"
            >
                @foreach([10, 25, 50, 100] as $size)

                    <option
                        value="{{ $size }}"
                        {{ (int) $perPage === $size ? 'selected' : '' }}
                    >
                        {{ $size }} / page
                    </option>

                @endforeach
            </select>


            {{-- Filter --}}
            <button
                type="submit"
                class="btn mc-btn mc-btn-light"
                style="border:0;"
            >
                <i
                    class="fa fa-filter"
                    style="color:var(--mc-teal);"
                ></i>

                Filter
            </button>


            {{-- Reset --}}
            <a
                href="{{ route('marketing.store-contacts.index') }}"
                class="btn mc-btn mc-btn-light"
                style="border:0;"
            >
                <i class="fa fa-undo"></i>

                Reset
            </a>

        </div>


        {{-- Search --}}
        <div class="mc-toolbar-right">

            <div
                class="mc-search"
                style="min-width:380px;"
            >
                <i class="fa fa-search"></i>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    class="form-control mc-control"
                    placeholder="Search store customers ..."
                >
            </div>

        </div>

    </form>


    {{-- Store Customer Sync Form --}}
    <form
        method="POST"
        action="{{ route('marketing.store-contacts.sync-selected') }}"
        id="storeContactSyncForm"
    >
        @csrf

        <div class="mc-panel">

            {{-- Header --}}
            <div
                class="mc-panel-head"
                style="
                    align-items:flex-end;
                    gap:12px;
                    flex-wrap:wrap;
                "
            >

                <div>

                    <div class="mc-panel-title">
                        Store Customer List
                    </div>

                    <div class="mc-panel-sub">
                        Select store customers, then click Sync Selected to sync them to Mailchimp.
                    </div>

                </div>


                <div class="mc-actions">

                    {{-- Selected Bar --}}
                    <div
                        class="mc-selected"
                        id="storeSelectedBar"
                    >
                        <span class="mc-selected-pill">

                            <i class="fa fa-check-circle"></i>

                            <span id="storeSelectedCount">
                                0
                            </span>

                            Selected

                        </span>


                        <button
                            type="button"
                            class="btn mc-btn mc-btn-light"
                            id="clearStoreSelection"
                        >
                            Clear
                        </button>

                    </div>


                    {{-- Total Customers --}}
                    <span
                        class="mc-selected-pill"
                        style="display:inline-flex;"
                    >
                        <i class="fa fa-users"></i>

                        {{ number_format($contacts->total()) }}

                        Customer{{ $contacts->total() == 1 ? '' : 's' }}
                    </span>


                    {{-- Sync Selected --}}
                    <button
                        type="button"
                        class="btn mc-btn mc-btn-primary"
                        id="syncStoreSelected"
                        data-toggle="modal"
                        data-target="#storeContactSyncModal"
                        disabled
                    >
                        <i class="fa fa-refresh"></i>

                        Sync Selected
                    </button>

                </div>

            </div>


            {{-- Table --}}
            <div class="table-responsive">

                <table class="table mc-table">

                    <thead>

                        <tr>

                            {{-- Select All --}}
                            <th
                                style="
                                    width:35px;
                                    text-align:center;
                                "
                            >
                                <input
                                    type="checkbox"
                                    class="mc-check"
                                    id="storeSelectAll"
                                >
                            </th>


                            <th>#ID</th>

                            <th>Email</th>

                            <th>Name</th>

                            <th>Phone</th>

                            <th>Street</th>

                            <th>City</th>

                            <th>State</th>

                            <th>Country</th>

                            <th>Postal Code</th>

                            <th>Order Status</th>


                            <th>Mailchimp</th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse($contacts as $contact)

                            @php

                                $name = trim(
                                    ($contact->first_name ?? '')
                                    . ' '
                                    . ($contact->last_name ?? '')
                                );

                                $phone =
                                    $contact->phone_number
                                    ?? '-';

                                $street =
                                    $contact->street
                                    ?? '-';

                                $city =
                                    $contact->city
                                    ?? '-';

                                $state =
                                    $contact->state
                                    ?? '-';

                                $country =
                                    $contact->country
                                    ?? '-';

                                $postalCode =
                                    $contact->postal_code
                                    ?? '-';

                                $isSynced =
                                    (int) ($contact->mailchimp_synced ?? 0) === 1;

                            @endphp


                            <tr>

                                {{-- Checkbox --}}
                                <td class="text-center">

                                    <input
                                        type="checkbox"
                                        name="contact_ids[]"
                                        value="{{ $contact->getKey() }}"
                                        class="mc-check store-contact-check"
                                        {{ empty($contact->email) || $isSynced ? 'disabled' : '' }}
                                        title="{{ $isSynced ? 'Already synced to Mailchimp' : (empty($contact->email) ? 'Email address required' : '') }}"
                                    >

                                </td>


                                {{-- ID --}}
                                <td>
                                    {{ $contact->getKey() }}
                                </td>


                                {{-- Email --}}
                                <td>

                                    @if($contact->email)

                                        <strong>
                                            {{ $contact->email }}
                                        </strong>

                                    @else

                                        <span class="text-muted">
                                            -
                                        </span>

                                    @endif

                                </td>


                                {{-- Name --}}
                                <td>
                                    {{ $name ?: '-' }}
                                </td>


                                {{-- Phone --}}
                                <td>
                                    {{ $phone ?: '-' }}
                                </td>


                                {{-- Street --}}
                                <td>

                                    <div
                                        style="
                                            min-width:160px;
                                            max-width:260px;
                                            white-space:normal;
                                        "
                                    >
                                        {{ $street ?: '-' }}
                                    </div>

                                </td>


                                {{-- City --}}
                                <td>
                                    {{ $city ?: '-' }}
                                </td>


                                {{-- State --}}
                                <td>
                                    {{ $state ?: '-' }}
                                </td>


                                {{-- Country --}}
                                <td>
                                    {{ $country ?: '-' }}
                                </td>


                                {{-- Postal Code --}}
                                <td>
                                    {{ $postalCode ?: '-' }}
                                </td>


                                {{-- Order Status --}}
                                <td>

                                    @if((int) ($contact->is_ordered ?? 0) === 1)

                                        <span class="mc-badge success">

                                            <i class="fa fa-check-circle"></i>

                                            Ordered

                                        </span>

                                    @else

                                        <span class="mc-badge neutral">

                                            <i class="fa fa-minus-circle"></i>

                                            Without Order

                                        </span>

                                    @endif

                                </td>


                                {{-- Mailchimp Status --}}
                                <td>

                                    @if($isSynced)

                                        <span class="mc-badge success">
                                            <i class="fa fa-check-circle"></i>
                                            Synced
                                        </span>

                                    @else

                                        <span class="mc-badge neutral">
                                            Not Synced
                                        </span>

                                    @endif

                                </td>


                            </tr>


                        @empty

                            <tr>

                                <td
                                    colspan="12"
                                    class="mc-empty"
                                >
                                    No store customers found.
                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- Pagination --}}
            <div class="mc-pagination-row">

                <span>

                    Showing
                    {{ $contacts->firstItem() ?: 0 }}

                    to
                    {{ $contacts->lastItem() ?: 0 }}

                    of
                    {{ number_format($contacts->total()) }}

                    results

                </span>


                @if($lastPage > 1)

                    <div class="mc-compact-pagination">

                        {{-- Previous --}}
                        @if($contacts->onFirstPage())

                            <span class="disabled">
                                &#8249;
                            </span>

                        @else

                            <a href="{{ $contacts->previousPageUrl() }}">
                                &#8249;
                            </a>

                        @endif


                        {{-- Pages --}}
                        @foreach($pageNumbers as $pageNumber)

                            @if($pageNumber === '...')

                                <span class="dots">
                                    ...
                                </span>

                            @elseif($pageNumber == $currentPage)

                                <span class="active">
                                    {{ $pageNumber }}
                                </span>

                            @else

                                <a href="{{ $contacts->url($pageNumber) }}">
                                    {{ $pageNumber }}
                                </a>

                            @endif

                        @endforeach


                        {{-- Next --}}
                        @if($contacts->hasMorePages())

                            <a href="{{ $contacts->nextPageUrl() }}">
                                &#8250;
                            </a>

                        @else

                            <span class="disabled">
                                &#8250;
                            </span>

                        @endif

                    </div>

                @endif

            </div>

        </div>

    </form>

</div>



{{-- ========================================================= --}}
{{-- Mailchimp Sync Modal --}}
{{-- ========================================================= --}}

<div
    class="modal fade mc-modal"
    id="storeContactSyncModal"
    tabindex="-1"
>

    <div class="modal-dialog modal-dialog-centered">

        <form
            method="POST"
            action="{{ route('marketing.store-contacts.sync-selected') }}"
            class="modal-content"
            id="storeContactSyncModalForm"
        >
            @csrf


            {{-- Selected IDs are added here with JS --}}
            <div id="storeContactSyncSelectedInputs"></div>


            {{-- Header --}}
            <div class="modal-header">

                <div>

                    <h5 class="modal-title">
                        Sync Store Customers to Mailchimp
                    </h5>

                    <div class="mc-help">

                        <span id="storeModalSelectedCount">
                            0
                        </span>

                        selected customer(s)

                    </div>

                </div>


                <button
                    type="button"
                    class="close"
                    data-dismiss="modal"
                >
                    &times;
                </button>

            </div>


            {{-- Body --}}
            <div class="modal-body">

                <div
                    class="alert alert-light"
                    style="
                        font-size:10px;
                        border:1px solid #e8ecef;
                    "
                >
                    Selected Store Customers will be synced to the Mailchimp audience below.
                </div>


                {{-- Audience --}}
                <div class="form-group">

                    <label class="mc-label">
                        Audience *
                    </label>

                    <select
                        name="audience_id"
                        id="storeSyncAudience"
                        class="form-control mc-control"
                        required
                    >

                        <option value="">
                            Select Audience
                        </option>


                        @foreach($audiences as $item)

                            <option value="{{ $item['id'] }}">
                                {{ $item['name'] }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- Segment --}}
                <div class="form-group mb-0">

                    <label class="mc-label">
                        Static Segment
                    </label>

                    <select
                        name="segment_id"
                        id="storeSyncSegment"
                        class="form-control mc-control"
                        disabled
                    >
                        <option value="">
                            Select an audience first
                        </option>
                    </select>


                    <div class="mc-help mt-1">
                        Optional. Leave as “No Segment” to sync only to the selected audience.
                    </div>

                </div>

            </div>


            {{-- Footer --}}
            <div class="modal-footer">
                <span id="storeSyncProgress" class="mc-selected-pill mr-2" role="status" aria-live="polite"></span>

                <button
                    type="button"
                    class="btn mc-btn mc-btn-light"
                    data-dismiss="modal"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="btn mc-btn mc-btn-primary"
                    id="confirmStoreContactSync"
                >
                    <i class="fa fa-refresh"></i>

                    Sync to Mailchimp
                </button>

            </div>

        </form>

    </div>

</div>



<script>
(function () {

    var segmentOptionsBase = @json(url('/marketing/audiences'));


    /*
     * Refresh selected customer count
     */
    function refreshStoreSelection() {

        var $enabled = $('.store-contact-check:not(:disabled)');

        var $checked = $enabled.filter(':checked');

        var count = $checked.length;


        $('#storeSelectedCount').text(count);


        $('#storeSelectedBar')
            .toggleClass(
                'show',
                count > 0
            );


        $('#syncStoreSelected')
            .prop(
                'disabled',
                count === 0
            );


        $('#storeSelectAll')
            .prop(
                'checked',
                $enabled.length > 0
                && count === $enabled.length
            )
            .prop(
                'indeterminate',
                count > 0
                && count < $enabled.length
            );
    }


    /*
     * Individual checkbox
     */
    $(document).on(
        'change',
        '.store-contact-check',
        function () {

            refreshStoreSelection();

        }
    );


    /*
     * Select all
     */
    $('#storeSelectAll').on(
        'change',
        function () {

            $('.store-contact-check:not(:disabled)')
                .prop(
                    'checked',
                    $(this).is(':checked')
                );


            refreshStoreSelection();

        }
    );


    /*
     * Clear selection
     */
    $('#clearStoreSelection').on(
        'click',
        function () {

            $('.store-contact-check')
                .prop(
                    'checked',
                    false
                );


            $('#storeSelectAll')
                .prop(
                    'checked',
                    false
                );


            refreshStoreSelection();

        }
    );


    /*
     * Prepare modal
     */
    $('#storeContactSyncModal').on(
        'show.bs.modal',
        function (e) {

            var ids = $('.store-contact-check:checked')
                .map(function () {

                    return $(this).val();

                })
                .get();


            if (!ids.length) {

                e.preventDefault();

                return;

            }


            var html = '';


            ids.forEach(function (id) {

                html +=
                    '<input'
                    + ' type="hidden"'
                    + ' name="contact_ids[]"'
                    + ' value="'
                    + String(id).replace(/"/g, '&quot;')
                    + '">';

            });


            $('#storeContactSyncSelectedInputs')
                .html(html);


            $('#storeModalSelectedCount')
                .text(ids.length);


            /*
             * Reset audience
             */
            $('#storeSyncAudience')
                .val('');


            /*
             * Reset segment
             */
            $('#storeSyncSegment')
                .prop(
                    'disabled',
                    true
                )
                .html(
                    '<option value="">'
                    + 'Select an audience first'
                    + '</option>'
                );

        }
    );


    /*
     * Audience changed
     */
    $('#storeSyncAudience').on(
        'change',
        function () {

            var listId = $(this).val();

            var $segment = $('#storeSyncSegment');


            if (!listId) {

                $segment
                    .prop(
                        'disabled',
                        true
                    )
                    .html(
                        '<option value="">'
                        + 'Select an audience first'
                        + '</option>'
                    );

                return;
            }


            /*
             * Loading
             */
            $segment
                .prop(
                    'disabled',
                    true
                )
                .html(
                    '<option value="">'
                    + 'Loading segments...'
                    + '</option>'
                );


            /*
             * Load static segments
             */
            $.get(
                segmentOptionsBase
                + '/'
                + listId
                + '/segments/options'
            )
            .done(function (res) {

                $segment
                    .prop(
                        'disabled',
                        false
                    )
                    .html(
                        '<option value="">'
                        + 'No Segment'
                        + '</option>'
                    );


                (res.segments || [])
                    .forEach(function (segment) {

                        $('<option>', {
                            value: segment.id,
                            text: segment.name
                        })
                        .appendTo($segment);

                    });

            })
            .fail(function () {

                $segment
                    .prop(
                        'disabled',
                        false
                    )
                    .html(
                        '<option value="">'
                        + 'No Segment'
                        + '</option>'
                    );

            });

        }
    );


    /*
     * Submit sync
     */
    var syncing = false;
    $('#storeContactSyncModal').on('hide.bs.modal', function (e) {
        if (syncing) e.preventDefault();
    });

    $('#storeContactSyncModalForm').on(
        'submit',
        async function (e) {
            e.preventDefault();
            if (syncing) return;

            var count =
                $('#storeContactSyncSelectedInputs input[name="contact_ids[]"]')
                    .length;


            /*
             * Validate contacts
             */
            if (!count) {

                e.preventDefault();

                alert(
                    'Select at least one store customer.'
                );

                return;
            }


            /*
             * Validate audience
             */
            if (!$('#storeSyncAudience').val()) {

                e.preventDefault();

                alert(
                    'Select a Mailchimp audience.'
                );

                return;
            }


            const form = this;
            const fields = new FormData(form);
            const ids = fields.getAll('contact_ids[]');
            fields.delete('contact_ids[]');
            const controls = $(form).find('button:enabled, select:enabled');
            const progress = $('#storeSyncProgress');
            const submit = $('#confirmStoreContactSync');
            const idleLabel = submit.html();
            const remaining = new Set(ids);
            let synced = 0, skipped = 0, error = '';
            syncing = true;
            controls.prop('disabled', true);
            submit.attr('aria-busy', 'true')
                .html('<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Syncing…');
            progress.text('Processed 0/' + count);

            async function send(batch, prepare) {
                const body = new URLSearchParams(fields);
                batch.forEach(id => body.append('contact_ids[]', id));
                if (prepare) body.set('prepare', '1');
                const response = await fetch(form.action, {
                    method: 'POST', body, headers: { Accept: 'application/json' }
                });
                if (!response.ok || response.redirected) throw new Error('Request failed');
                return response.json();
            }

            try {
                const plan = await send(ids, true);
                if (!Array.isArray(plan.ids)) throw new Error('Invalid response');
                const valid = new Set(plan.ids);
                skipped = ids.length - valid.size;
                ids.forEach(id => { if (!valid.has(id)) remaining.delete(id); });
                let processed = skipped;
                progress.text('Processed ' + processed + '/' + count);
                for (const id of plan.ids) {
                    const result = await send([id]);
                    result.synced.forEach(id => {
                        if (remaining.delete(id)) synced++;
                    });
                    if (!error && result.errors.length) error = result.errors.join('\n');
                    processed++;
                    progress.text('Processed ' + processed + '/' + count);
                }
                // Let the final count paint before the blocking summary dialog.
                await new Promise(resolve => setTimeout(resolve, 400));
            } catch (err) {
                error = 'Sync interrupted. The last request may still be processing. Check Mailchimp before retrying.';
            } finally {
                syncing = false;
                controls.prop('disabled', false);
                submit.removeAttr('aria-busy').html(idleLabel);
                progress.empty();
                $('.store-contact-check:checked').each(function () {
                    this.checked = remaining.has(this.value);
                });
                refreshStoreSelection();
                $('#storeContactSyncModal').modal('hide');
            }

            let summary = synced + ' synced. ' + skipped + ' duplicate or invalid entries skipped.';
            if (remaining.size) summary += ' ' + remaining.size + ' remain selected for retry.';
            alert(summary + (error ? '\n' + error : ''));
            if (!remaining.size && synced) window.location.reload();

        }
    );


    /*
     * Initial state
     */
    refreshStoreSelection();

})();
</script>

@endsection
