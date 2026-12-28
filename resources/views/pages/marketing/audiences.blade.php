@extends('layouts.app', ['activePage' => 'Marketing Audiences', 'titlePage' => __('Audiences & Segments')])

@section('order-header')
    <span>Audiences & Segments</span>
@endsection

@section('content')
@include('pages.marketing.partials.styles')

<div class="mc-page mc-page-wide">

    @if($error)
        <div class="alert alert-warning py-2" style="font-size:10px;border-radius:2px;">{{ $error }}</div>
    @endif

    @if(session('success'))
        <div class="alert alert-success py-2" style="font-size:10px;border-radius:2px;">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger py-2" style="font-size:10px;border-radius:2px;">
            {{ session('error') }}
        </div>
    @endif

    <div class="mc-toolbar" style="margin-bottom:0;">
        <div class="mc-toolbar-left">
            @if(count($audiences) > 1)
                <form method="GET"
                      action="{{ route('marketing.audiences.index') }}"
                      class="d-flex align-items-center"
                      style="gap:8px;">

                    <select name="audience_id"
                            class="form-control mc-control"
                            style="width:190px;"
                            onchange="this.form.submit()">

                        @foreach($audiences as $audience)
                            <option value="{{ $audience['id'] }}"
                                {{ $selectedAudienceId == $audience['id'] ? 'selected' : '' }}>
                                {{ $audience['name'] }}
                            </option>
                        @endforeach

                    </select>

                    <input type="hidden"
                           name="search"
                           value="{{ request('search') }}">
                </form>
            @endif

            <form method="GET"
                  action="{{ route('marketing.audiences.index') }}"
                  class="d-flex align-items-center"
                  style="gap:8px;">

                <input type="hidden"
                       name="audience_id"
                       value="{{ $selectedAudienceId }}">

                <div class="mc-search" style="min-width:200px;">
                    <i class="fa fa-search"></i>

                    <input name="search"
                           value="{{ request('search') }}"
                           class="form-control mc-control"
                           placeholder="Search Segments">
                </div>
            </form>
        </div>

        <div class="mc-toolbar-right">

            {{-- Create Audience --}}
            <a href="{{ route('marketing.audiences.create') }}" class="btn mc-btn mc-btn-light">
                <i class="fa fa-users"></i>
                Create Audience
            </a>

            {{-- Create Segment --}}
            <a href="{{ route('marketing.segments.create', ['audience_id' => $selectedAudienceId]) }}"
               class="btn mc-btn mc-btn-primary">
                <i class="fa fa-plus"></i>
                Create Segment
            </a>

        </div>
    </div>

    <div class="mc-panel" style="border-top:0;">
        <div class="table-responsive">
            <table class="table mc-table">
                <thead>
                <tr>
                    <th>Segment</th>
                    <th>Type</th>
                    <th class="text-right">Members</th>
                    <th>Last Update</th>
                    <th>Conditions</th>
                    <th class="text-right">Actions</th>
                </tr>
                </thead>

                <tbody>
                @forelse($segments as $segment)
                    @php
                        $conditions = data_get($segment, 'options.conditions', []);
                        $conditionText = empty($conditions)
                            ? '-'
                            : count($conditions) . ' condition' . (count($conditions) === 1 ? '' : 's');
                    @endphp

                    <tr>
                        <td>
                            <a class="mc-link"
                               target="_blank"
                               href="{{ route('marketing.segments.edit', [$selectedAudienceId, $segment['id']]) }}">
                                {{ $segment['name'] ?? '-' }}
                            </a>
                        </td>

                        <td>
                            <span class="mc-badge {{ ($segment['type'] ?? '') === 'static' ? 'static' : 'neutral' }}">
                                {{ ucfirst($segment['type'] ?? '-') }}
                            </span>
                        </td>

                        <td class="text-right">
                            {{ number_format($segment['member_count'] ?? 0) }}
                        </td>

                        <td>
                            {{
                                !empty($segment['updated_at'])
                                    ? \Carbon\Carbon::parse($segment['updated_at'])->format('m/d/Y · h:i A')
                                    : (
                                        !empty($segment['created_at'])
                                            ? \Carbon\Carbon::parse($segment['created_at'])->format('m/d/Y · h:i A')
                                            : '-'
                                    )
                            }}
                        </td>

                        <td>{{ $conditionText }}</td>

                        <td class="text-right">
                            <button type="button"
                                    class="btn mc-btn mc-btn-danger segment-delete-btn"
                                    data-toggle="modal"
                                    data-target="#deleteSegmentModal"
                                    data-id="{{ $segment['id'] }}"
                                    data-name="{{ $segment['name'] }}">
                                <i class="fa fa-trash"></i>
                                Delete
                            </button>
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="6" class="mc-empty">
                            No segments found.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mc-pagination-row">
            <span>
                Showing
                {{ $segments->firstItem() ?: 0 }}
                -
                {{ $segments->lastItem() ?: 0 }}
                of
                {{ $segments->total() }}
                results
            </span>

            <div>
                {{ $segments->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
</div>


{{-- ========================================================= --}}
{{-- Delete Segment Modal --}}
{{-- ========================================================= --}}

<div class="modal fade mc-modal"
     id="deleteSegmentModal"
     tabindex="-1">

    <div class="modal-dialog modal-sm">

        <form method="POST"
              id="deleteSegmentForm"
              class="modal-content">

            @csrf
            @method('DELETE')

            <input type="hidden"
                   name="segment_name"
                   id="deleteSegmentName">

            <div class="modal-header">
                <h5 class="modal-title">
                    Delete Segment
                </h5>

                <button type="button"
                        class="close"
                        data-dismiss="modal">
                    &times;
                </button>
            </div>

            <div class="modal-body">

                <div style="font-size:10px;line-height:1.5;">
                    Type the exact segment name to confirm deletion:
                </div>

                <strong id="deleteSegmentDisplay"
                        class="d-block my-2">
                </strong>

                <input name="confirm_text"
                       class="form-control mc-control"
                       autocomplete="off"
                       required>
            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn mc-btn mc-btn-light"
                        data-dismiss="modal">
                    Cancel
                </button>

                <button class="btn mc-btn mc-btn-danger">
                    Delete Segment
                </button>

            </div>

        </form>
    </div>
</div>


<script>
$(function () {

    var base = @json(
        url(
            '/marketing/audiences/'
            . $selectedAudienceId
            . '/segments'
        )
    );


    /*
     * Segment delete modal.
     */
    $(document).on(
        'click',
        '.segment-delete-btn',
        function () {

            var id = $(this).data('id');
            var name = $(this).data('name');

            $('#deleteSegmentName').val(name);

            $('#deleteSegmentDisplay').text(name);

            $('#deleteSegmentForm')
                .attr(
                    'action',
                    base + '/' + id
                );

            $('#deleteSegmentForm input[name="confirm_text"]')
                .val('');

        }
    );



});
</script>

@endsection