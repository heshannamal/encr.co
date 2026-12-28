@extends('layouts.app', [
    'activePage' => 'Mail',
    'titlePage' => __('Organization Email Duplicates')
])

@section('content')

<div class="container-fluid mt-4">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif


    {{-- SUMMARY --}}
    <div class="row">

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">

                    <small class="text-muted">
                        Duplicate Message Groups
                    </small>

                    <h2>
                        {{ $duplicateGroupCount }}
                    </h2>

                </div>
            </div>
        </div>


        <div class="col-md-4">
            <div class="card">
                <div class="card-body">

                    <small class="text-muted">
                        Extra Duplicate Rows
                    </small>

                    <h2>
                        {{ $duplicateRowCount }}
                    </h2>

                </div>
            </div>
        </div>


        <div class="col-md-4">
            <div class="card">
                <div class="card-body">

                    <small class="text-muted">
                        message_no Unique Key
                    </small>

                    <h4>

                        @if($uniqueKeyExists)

                            <span class="text-success">
                                <i class="fa fa-check-circle"></i>
                                Enabled
                            </span>

                        @else

                            <span class="text-danger">
                                <i class="fa fa-times-circle"></i>
                                Not Enabled
                            </span>

                        @endif

                    </h4>

                </div>
            </div>
        </div>

    </div>


    {{-- UNIQUE KEY --}}
    <div class="card">

        <div class="card-body">

            <div class="row align-items-center">

                <div class="col-md-8">

                    @if($duplicateGroupCount > 0)

                        <div class="alert alert-warning mb-0">

                            <strong>
                                Unique key disabled.
                            </strong>

                            Review and remove duplicate records first.

                        </div>

                    @elseif(!$uniqueKeyExists)

                        <div class="alert alert-success mb-0">

                            No duplicate message numbers remain.

                            You can now safely add the unique key.

                        </div>

                    @else

                        <div class="alert alert-success mb-0">

                            Unique key is already enabled.

                        </div>

                    @endif

                </div>


                <div class="col-md-4 text-right">

                    <form
                        method="POST"
                        action="{{ route('email.addOrganizationEmailMessageNoUniqueKey') }}"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="btn btn-success"
                            @if(
                                $duplicateGroupCount > 0
                                || $uniqueKeyExists
                            )
                                disabled
                            @endif
                            onclick="return confirm('Add UNIQUE key to organization_emails.message_no?');"
                        >

                            <i class="fa fa-key"></i>

                            Add Unique Key

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>


    {{-- DUPLICATES --}}
    @if($duplicateGroupCount > 0)

        <form
            method="POST"
            action="{{ route('email.deleteSelectedOrganizationEmailDuplicates') }}"
            id="delete-selected-form"
        >

            @csrf


            <div class="text-right mb-3">

                <button
                    type="submit"
                    class="btn btn-danger"
                    onclick="return confirm('Delete selected duplicate records?');"
                >

                    <i class="fa fa-trash"></i>

                    Delete Selected

                </button>

            </div>


            @foreach($duplicateGroups as $groupIndex => $group)

                <div class="card mb-4">

                    <div class="card-header">

                        <div class="row">

                            <div class="col-md-9">

                                <strong>
                                    Duplicate Message
                                </strong>

                                <div
                                    style="
                                        font-size:11px;
                                        word-break:break-all;
                                        margin-top:5px;
                                    "
                                >

                                    {{ $group['message_no'] }}

                                </div>

                            </div>


                            <div class="col-md-3 text-right">

                                <span
                                    class="badge badge-danger"
                                    style="font-size:13px;"
                                >
                                    {{ $group['total'] }}
                                    records
                                </span>

                            </div>

                        </div>

                    </div>


                    <div class="card-body p-0">

                        <div class="table-responsive">

                            <table
                                class="table table-bordered table-hover mb-0"
                            >

                                <thead>

                                    <tr>

                                        <th style="width:40px;">
                                            Select
                                        </th>

                                        <th style="width:70px;">
                                            ID
                                        </th>

                                        <th style="width:100px;">
                                            Organization ID
                                        </th>

                                        <th>
                                            Organization
                                        </th>

                                        <th>
                                            Subject
                                        </th>

                                        <th>
                                            Sender
                                        </th>

                                        <th style="width:160px;">
                                            Created At
                                        </th>

                                        <th style="width:160px;">
                                            Updated At
                                        </th>

                                        <th style="width:100px;">
                                            Action
                                        </th>

                                    </tr>

                                </thead>


                                <tbody>

                                    @foreach(
                                        $group['records'] as $recordIndex => $record
                                    )

                                        <tr
                                            @if($recordIndex === 0)
                                                style="background:#effff1;"
                                            @endif
                                        >

                                            <td class="text-center">

                                                <input
                                                    type="checkbox"
                                                    name="duplicate_ids[]"
                                                    value="{{ $record->id }}"
                                                >

                                            </td>


                                            <td>

                                                {{ $record->id }}

                                                @if($recordIndex === 0)

                                                    <br>

                                                    <span class="badge badge-success">
                                                        Newest
                                                    </span>

                                                @endif

                                            </td>


                                            <td>
                                                {{ $record->organization_id }}
                                            </td>


                                            <td>

                                                @if(
                                                    $record->organizationDetail
                                                )

                                                    {{ $record->organizationDetail->organization_name }}

                                                @else

                                                    <span class="text-muted">
                                                        -
                                                    </span>

                                                @endif

                                            </td>


                                            <td>

                                                <div
                                                    style="
                                                        min-width:200px;
                                                        max-width:350px;
                                                        white-space:normal;
                                                    "
                                                >

                                                    {{ $record->subject }}

                                                </div>

                                            </td>


                                            <td>

                                                {{ $record->sender }}

                                                <br>

                                                <small class="text-muted">
                                                    {{ $record->sender_email }}
                                                </small>

                                            </td>


                                            <td>

                                                {{ $record->created_at }}

                                            </td>


                                            <td>

                                                {{ $record->updated_at }}

                                            </td>


                                            <td>

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="
                                                        deleteDuplicateRecord(
                                                            {{ $record->id }}
                                                        )
                                                    "
                                                >

                                                    <i class="fa fa-trash"></i>

                                                </button>

                                            </td>

                                        </tr>

                                    @endforeach

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

            @endforeach

        </form>


        {{-- SINGLE DELETE FORM --}}

        <form
            id="single-delete-form"
            method="POST"
            style="display:none;"
        >

            @csrf
            @method('DELETE')

        </form>


        <script>

            function deleteDuplicateRecord(id)
            {
                if (
                    !confirm(
                        'Delete this duplicate record?'
                    )
                ) {
                    return;
                }

                var form =
                    document.getElementById(
                        'single-delete-form'
                    );

                var url =
                    "{{ route(
                        'email.deleteOrganizationEmailDuplicate',
                        ':id'
                    ) }}";

                url = url.replace(
                    ':id',
                    id
                );

                form.action = url;

                form.submit();
            }

        </script>

    @else

        <div class="card">

            <div class="card-body text-center">

                <h4 class="text-success">

                    <i class="fa fa-check-circle"></i>

                    No duplicate organization emails found.

                </h4>

                @if(!$uniqueKeyExists)

                    <p class="text-muted">

                        You can now add the unique key to
                        <code>message_no</code>.

                    </p>

                @endif

            </div>

        </div>

    @endif

</div>

@endsection
