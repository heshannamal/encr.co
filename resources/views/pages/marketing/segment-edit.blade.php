@extends('layouts.app', ['activePage' => 'Marketing Audiences', 'titlePage' => __('Segment')])

@php
    $isStatic = ($segment['type'] ?? '') === 'static';
    $conditions = data_get($segment, 'options.conditions', []);

    /*
     * Build a compact pagination window without Laravel's default
     * pagination Blade/SVG markup. This avoids CSS conflicts with the
     * application's existing pagination styles.
     */
    $currentPage = $members->currentPage();
    $lastPage = $members->lastPage();

    $pageStart = max(1, $currentPage - 2);
    $pageEnd = min($lastPage, $currentPage + 2);

    if (($pageEnd - $pageStart) < 4) {
        if ($pageStart === 1) {
            $pageEnd = min($lastPage, 5);
        } elseif ($pageEnd === $lastPage) {
            $pageStart = max(1, $lastPage - 4);
        }
    }
@endphp

@section('order-header')
    <span>{{ $segment['name'] ?? 'Segment' }}</span>
@endsection

@section('back-btn')
    <a href="{{ route('marketing.audiences.index', ['audience_id' => $listId]) }}"
       class="home-btn-color"
       title="Back to Audiences & Segments">
        BACK TO AUDIENCES & SEGMENTS
    </a>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<style>
    /* Segment page pagination - intentionally self-contained. */
    .segment-pagination-row {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:16px;
        padding:10px 14px;
        border-top:1px solid #edf0f3;
        background:#fff;
        min-height:52px;
    }

    .segment-pagination-summary {
        font-size:10px;
        color:#8b95a5;
        white-space:nowrap;
    }

    .segment-pagination {
        display:flex;
        align-items:center;
        gap:4px;
        margin-left:auto;
    }

    .segment-page-link {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        min-width:31px;
        height:31px;
        padding:0 8px;
        border:1px solid #e2e6ea;
        background:#fff;
        color:#667085 !important;
        font-size:10px;
        line-height:1;
        text-decoration:none !important;
        border-radius:2px;
        box-shadow:none !important;
    }

    .segment-page-link:hover {
        border-color:#45d6bd;
        color:#18a88e !important;
        background:#f7fffd;
    }

    .segment-page-link.active {
        border-color:#45d6bd;
        background:#45d6bd;
        color:#fff !important;
        font-weight:700;
        pointer-events:none;
    }

    .segment-page-link.disabled {
        opacity:.4;
        pointer-events:none;
        cursor:not-allowed;
    }

    .segment-page-arrow {
        font-size:13px;
        font-weight:700;
    }

    .segment-pagination-dots {
        min-width:20px;
        text-align:center;
        font-size:10px;
        color:#98a2b3;
    }

    .segment-member-controls {
        display:flex;
        align-items:center;
        gap:8px;
        flex-wrap:wrap;
    }

    .segment-per-page {
        display:flex;
        align-items:center;
        gap:7px;
        font-size:10px;
        color:#7d8795;
    }

    .segment-per-page select {
        width:72px !important;
    }

    @media (max-width: 767px) {
        .segment-pagination-row {
            align-items:flex-start;
            flex-direction:column;
        }

        .segment-pagination {
            margin-left:0;
            flex-wrap:wrap;
        }
    }
</style>

<div class="mc-page mc-page-wide">

    {{-- ================================================================
         SEGMENT INFO
         ================================================================ --}}
    <form method="POST"
          action="{{ route('marketing.segments.update', [$listId, $segmentId]) }}"
          id="segmentInfoForm">
        @csrf
        @method('PATCH')

        <div class="mc-card">
            <div class="mc-card-head">
                <div class="mc-section-title">Segment Info</div>
            </div>

            <div class="mc-card-body">
                <div class="mc-field-grid-2">
                    <div>
                        <label class="mc-label">Segment Name</label>
                        <input name="name"
                               value="{{ old('name', $segment['name'] ?? '') }}"
                               class="form-control mc-control"
                               required>
                    </div>

                    <div>
                        <label class="mc-label">Type</label>
                        <input class="form-control mc-control"
                               value="{{ ucfirst($segment['type'] ?? '-') }}"
                               readonly>
                    </div>
                </div>

                <div class="mt-3">
                    <label class="mc-label">Conditions</label>

                    @if($isStatic)
                        <textarea rows="3"
                                  class="form-control mc-control"
                                  readonly></textarea>
                    @else
                        <textarea name="conditions_json"
                                  rows="4"
                                  class="form-control mc-control mc-code">{{ old('conditions_json', json_encode($conditions, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) }}</textarea>

                        <div style="max-width:240px;margin-top:8px;">
                            <label class="mc-label">Match</label>
                            <select name="match"
                                    class="form-control mc-control">
                                <option value="all"
                                    {{ old('match', data_get($segment, 'options.match', 'all')) === 'all' ? 'selected' : '' }}>
                                    All conditions
                                </option>
                                <option value="any"
                                    {{ old('match', data_get($segment, 'options.match')) === 'any' ? 'selected' : '' }}>
                                    Any condition
                                </option>
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </form>

    {{-- ================================================================
         SEGMENT MEMBERS
         ================================================================ --}}
    <div class="mc-card">
        <div class="mc-card-head">
            <div>
                <div class="mc-section-title">Segment Members</div>
                <div class="mc-section-sub">
                    {{ number_format($members->total()) }} member{{ $members->total() === 1 ? '' : 's' }}
                </div>
            </div>

            @if($isStatic)
                <button class="btn mc-btn mc-btn-primary"
                        data-toggle="modal"
                        data-target="#addSegmentMemberModal">
                    <i class="fa fa-user-plus"></i>
                    Add Member
                </button>
            @endif
        </div>

        {{-- Search / sort / rows-per-page all use the same GET form so
             pagination keeps every current filter. --}}
        <form method="GET"
              action="{{ route('marketing.segments.edit', [$listId, $segmentId]) }}"
              class="mc-toolbar mc-toolbar-flat"
              id="segmentMemberFilterForm">

            <div class="mc-toolbar-left segment-member-controls">
                <select name="sort"
                        class="form-control mc-control"
                        style="width:155px;"
                        onchange="this.form.submit()">
                    <option value="email_asc" {{ $sort === 'email_asc' ? 'selected' : '' }}>Email A-Z</option>
                    <option value="email_desc" {{ $sort === 'email_desc' ? 'selected' : '' }}>Email Z-A</option>
                    <option value="name_asc" {{ $sort === 'name_asc' ? 'selected' : '' }}>Name A-Z</option>
                    <option value="name_desc" {{ $sort === 'name_desc' ? 'selected' : '' }}>Name Z-A</option>
                    <option value="rating_desc" {{ $sort === 'rating_desc' ? 'selected' : '' }}>Rating High-Low</option>
                    <option value="last_changed_desc" {{ $sort === 'last_changed_desc' ? 'selected' : '' }}>Recently Changed</option>
                </select>

                <div class="segment-per-page">
                    <span>Rows</span>
                    <select name="per_page"
                            class="form-control mc-control"
                            onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $size)
                            <option value="{{ $size }}" {{ (int) $perPage === $size ? 'selected' : '' }}>
                                {{ $size }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mc-toolbar-right">
                <div class="mc-search" style="min-width:260px;">
                    <i class="fa fa-search"></i>
                    <input name="member_search"
                           value="{{ request('member_search') }}"
                           class="form-control mc-control"
                           placeholder="Search segment members">
                </div>

                <button class="btn mc-btn mc-btn-light"
                        type="submit">
                    Search
                </button>

                <a href="{{ route('marketing.segments.edit', [$listId, $segmentId]) }}"
                   class="btn mc-btn mc-btn-light">
                    Reset
                </a>
            </div>
        </form>

        @if($isStatic)
            <div class="mc-action-strip"
                 id="segmentMemberActions">
                <span class="mc-selected-pill">
                    <span id="segmentSelectedCount">0</span> selected
                </span>

                <button type="button"
                        class="btn mc-btn mc-btn-light"
                        data-toggle="modal"
                        data-target="#copyTransferMembersModal">
                    <i class="fa fa-copy"></i>
                    Copy / Transfer
                </button>

                <button type="button"
                        class="btn mc-btn mc-btn-danger"
                        id="removeSelectedMembersBtn">
                    <i class="fa fa-trash"></i>
                    Remove
                </button>

                <button type="button"
                        class="btn mc-btn mc-btn-light"
                        id="clearSegmentSelection">
                    Clear
                </button>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table mc-table mb-0">
                <thead>
                    <tr>
                        @if($isStatic)
                            <th style="width:36px;text-align:center;">
                                <input type="checkbox"
                                       id="segmentSelectAll"
                                       class="mc-check">
                            </th>
                        @endif

                        <th>Email</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>Rating</th>
                        <th>Last Changed</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($members as $member)
                        @php
                            $mf = $member['merge_fields'] ?? [];
                            $name = trim(($mf['FNAME'] ?? '') . ' ' . ($mf['LNAME'] ?? ''));
                            $memberHash = $member['id'] ?? md5(strtolower($member['email_address'] ?? ''));
                        @endphp

                        <tr>
                            @if($isStatic)
                                <td class="text-center">
                                    <input type="checkbox"
                                           class="mc-check segment-member-check"
                                           value="{{ $member['email_address'] }}">
                                </td>
                            @endif

                            <td>
                                <a class="mc-link"
                                   target="_blank"
                                   href="{{ route('marketing.contacts.edit', [$memberHash, 'audience_id' => $listId]) }}">
                                    {{ $member['email_address'] ?? '-' }}
                                </a>
                            </td>

                            <td>{{ $name ?: '-' }}</td>

                            <td>
                                <span class="mc-badge {{ $member['status'] ?? 'neutral' }}">
                                    {{ ucfirst($member['status'] ?? '-') }}
                                </span>
                            </td>

                            <td>{{ $member['member_rating'] ?? 0 }}/5</td>

                            <td>
                                {{ !empty($member['last_changed'])
                                    ? \Carbon\Carbon::parse($member['last_changed'])->format('m/d/Y')
                                    : '-'
                                }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isStatic ? 6 : 5 }}"
                                class="mc-empty">
                                No segment members found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Custom compact pagination. Do NOT replace this with
             $members->links(), because the project-wide pagination styles
             conflict with this Marketing page. --}}
        <div class="segment-pagination-row">
            <div class="segment-pagination-summary">
                Showing {{ $members->firstItem() ?: 0 }} to {{ $members->lastItem() ?: 0 }}
                of {{ number_format($members->total()) }} results
            </div>

            @if($lastPage > 1)
                <nav class="segment-pagination"
                     aria-label="Segment members pagination">

                    {{-- Previous --}}
                    @if($members->onFirstPage())
                        <span class="segment-page-link disabled"
                              aria-disabled="true"
                              title="Previous page">
                            <span class="segment-page-arrow">‹</span>
                        </span>
                    @else
                        <a class="segment-page-link"
                           href="{{ $members->url($currentPage - 1) }}"
                           title="Previous page">
                            <span class="segment-page-arrow">‹</span>
                        </a>
                    @endif

                    {{-- First page when current window starts later --}}
                    @if($pageStart > 1)
                        <a class="segment-page-link"
                           href="{{ $members->url(1) }}">1</a>

                        @if($pageStart > 2)
                            <span class="segment-pagination-dots">…</span>
                        @endif
                    @endif

                    {{-- Page window --}}
                    @for($pageNumber = $pageStart; $pageNumber <= $pageEnd; $pageNumber++)
                        @if($pageNumber === $currentPage)
                            <span class="segment-page-link active"
                                  aria-current="page">
                                {{ $pageNumber }}
                            </span>
                        @else
                            <a class="segment-page-link"
                               href="{{ $members->url($pageNumber) }}">
                                {{ $pageNumber }}
                            </a>
                        @endif
                    @endfor

                    {{-- Last page when current window ends earlier --}}
                    @if($pageEnd < $lastPage)
                        @if($pageEnd < ($lastPage - 1))
                            <span class="segment-pagination-dots">…</span>
                        @endif

                        <a class="segment-page-link"
                           href="{{ $members->url($lastPage) }}">
                            {{ $lastPage }}
                        </a>
                    @endif

                    {{-- Next --}}
                    @if($members->hasMorePages())
                        <a class="segment-page-link"
                           href="{{ $members->url($currentPage + 1) }}"
                           title="Next page">
                            <span class="segment-page-arrow">›</span>
                        </a>
                    @else
                        <span class="segment-page-link disabled"
                              aria-disabled="true"
                              title="Next page">
                            <span class="segment-page-arrow">›</span>
                        </span>
                    @endif
                </nav>
            @endif
        </div>
    </div>

    <div class="mc-bottom-actions">
        <a href="{{ route('marketing.audiences.index', ['audience_id' => $listId]) }}"
           class="btn mc-btn mc-btn-light">
            Cancel
        </a>

        <button type="submit"
                form="segmentInfoForm"
                class="btn mc-btn mc-btn-primary">
            Save Segment
        </button>
    </div>
</div>

@if($isStatic)
    {{-- ================================================================
         ADD MEMBER MODAL
         ================================================================ --}}
    <div class="modal fade mc-modal"
         id="addSegmentMemberModal"
         tabindex="-1">
        <div class="modal-dialog modal-sm">
            <form method="POST"
                  action="{{ route('marketing.segments.members.add', [$listId, $segmentId]) }}"
                  class="modal-content">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Add Member</h5>
                    <button type="button"
                            class="close"
                            data-dismiss="modal">
                        &times;
                    </button>
                </div>

                <div class="modal-body">
                    <label class="mc-label">Email Address</label>
                    <input type="email"
                           name="email"
                           class="form-control mc-control"
                           required>
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn mc-btn mc-btn-light"
                            data-dismiss="modal">
                        Cancel
                    </button>

                    <button class="btn mc-btn mc-btn-primary">
                        Add Member
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================================================================
         COPY / TRANSFER MODAL
         ================================================================ --}}
    <div class="modal fade mc-modal"
         id="copyTransferMembersModal"
         tabindex="-1">
        <div class="modal-dialog">
            <form method="POST"
                  action="{{ route('marketing.segments.copy-transfer', [$listId, $segmentId]) }}"
                  class="modal-content"
                  id="copyTransferMembersForm">
                @csrf

                <div id="copyTransferEmailInputs"></div>

                <div class="modal-header">
                    <h5 class="modal-title">Copy / Transfer Members</h5>
                    <button type="button"
                            class="close"
                            data-dismiss="modal">
                        &times;
                    </button>
                </div>

                <div class="modal-body">
                    <div class="mc-field-grid-2">
                        <div>
                            <label class="mc-label">Action</label>
                            <select name="action_type"
                                    class="form-control mc-control">
                                <option value="copy">Copy selected members</option>
                                <option value="transfer">Transfer selected members</option>
                            </select>
                        </div>

                        <div>
                            <label class="mc-label">Destination Static Segment</label>
                            <select name="destination_segment_id"
                                    class="form-control mc-control"
                                    required>
                                <option value="">Select destination</option>

                                @foreach($staticDestinations as $destination)
                                    <option value="{{ $destination['id'] }}">
                                        {{ $destination['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button"
                            class="btn mc-btn mc-btn-light"
                            data-dismiss="modal">
                        Cancel
                    </button>

                    <button class="btn mc-btn mc-btn-primary">
                        Continue
                    </button>
                </div>
            </form>
        </div>
    </div>

    <form method="POST"
          action="{{ route('marketing.segments.members.remove', [$listId, $segmentId]) }}"
          id="removeSegmentMembersForm"
          style="display:none;">
        @csrf
        <div id="removeSegmentEmailInputs"></div>
    </form>
@endif

<script>
(function () {
    @if($isStatic)
        function selectedEmails() {
            return $('.segment-member-check:checked')
                .map(function () {
                    return $(this).val();
                })
                .get();
        }

        function refreshSelection() {
            var emails = selectedEmails();
            var count = emails.length;

            $('#segmentSelectedCount').text(count);
            $('#segmentMemberActions').toggleClass('show', count > 0);

            var total = $('.segment-member-check').length;

            $('#segmentSelectAll')
                .prop('checked', total > 0 && count === total)
                .prop('indeterminate', count > 0 && count < total);
        }

        $(document).on(
            'change',
            '.segment-member-check',
            refreshSelection
        );

        $('#segmentSelectAll').on('change', function () {
            $('.segment-member-check')
                .prop('checked', $(this).is(':checked'));

            refreshSelection();
        });

        $('#clearSegmentSelection').on('click', function () {
            $('.segment-member-check, #segmentSelectAll')
                .prop('checked', false);

            refreshSelection();
        });

        $('#copyTransferMembersModal').on('show.bs.modal', function () {
            var html = '';

            selectedEmails().forEach(function (email) {
                html += '<input type="hidden" name="emails[]" value="' +
                    $('<div>').text(email).html() +
                    '">';
            });

            $('#copyTransferEmailInputs').html(html);
        });

        $('#removeSelectedMembersBtn').on('click', function () {
            var emails = selectedEmails();

            if (!emails.length) {
                return;
            }

            if (!confirm(
                'Remove ' +
                emails.length +
                ' selected member(s) from this segment?'
            )) {
                return;
            }

            var html = '';

            emails.forEach(function (email) {
                html += '<input type="hidden" name="emails[]" value="' +
                    $('<div>').text(email).html() +
                    '">';
            });

            $('#removeSegmentEmailInputs').html(html);
            $('#removeSegmentMembersForm').submit();
        });
    @endif
})();
</script>
@endsection
