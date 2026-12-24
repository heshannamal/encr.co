@extends('layouts.app', ['activePage' => 'user_groups', 'titlePage' => __('Employee Groups')])

@section('content')

<style>
    /* Minimal Custom Styles */
    :root {
        --primary-green: #10b981;
        --primary-green-hover: #059669;
    }

    /* Custom Button Colors */
    .btn-green {
        background-color: var(--primary-green);
        border-color: var(--primary-green);
        color: white;
    }

    .btn-green:hover {
        background-color: var(--primary-green-hover);
        border-color: var(--primary-green-hover);
        color: white;
    }

    /* Table Header */
    .table thead th {
        background-color: #707070;
        color: white;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border: none;
        padding: 1rem 1.5rem;
    }

    /* Table Body */
    .table tbody td {
        padding: 1rem 1.5rem;
        vertical-align: middle;
    }

    .table tbody tr:hover {
        background-color: #f9fafb;
    }

    /* Action Icons */
    .action-icon {
        color: #6b7280;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 1rem;
        margin: 0 0.375rem;
    }

    .action-icon:hover {
        color: var(--primary-green);
        transform: scale(1.1);
    }

    .action-icon.text-danger:hover {
        color: #dc2626 !important;
    }

    /* DataTables Overrides */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        display: none !important;
    }

    .dataTables_wrapper .dataTables_info {
        padding: 0.75rem 1.5rem;
        font-size: 0.875rem;
        color: #6b7280;
    }

    .dataTables_wrapper .dataTables_paginate {
        padding: 0.75rem 1.5rem;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button {
        padding: 0.2rem 0.4rem !important;
        margin: 0rem;
        border: 1px solid #e5e7eb !important;
        border-radius: 0.25rem;
        background: white !important;
        color: #1f2937 !important;
        font-size: 0.5rem;
        min-width: 32px;
        text-align: center;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background-color: #f9fafb !important;
        border-color: #e5e7eb !important;
        color: #1f2937 !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background-color: var(--primary-green) !important;
        border-color: var(--primary-green) !important;
        color: white !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background-color: var(--primary-green-hover) !important;
        border-color: var(--primary-green-hover) !important;
    }

    /* Search Input with Icon */
    .search-wrapper {
        position: relative;
    }

    .search-wrapper i {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: #6b7280;
        font-size: 0.875rem;
    }

    .search-wrapper input {
        padding-left: 2.5rem;
    }

    /* Card Shadow */
    .card {
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        border: none;
    }
</style>

@if ($errors->any())
<div class="alert alert-danger">
    {{ $errors->first() }}
</div>
@endif

<!-- @if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
@endif -->

<div class="container-fluid pb-5 mb-5">
    <div class="se-pre-con" style="display: none;">
        <div class="spinner-border text-success" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>

    @section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK TO HOME</a>
    @endsection

    <!-- Action Buttons -->
    <div class="d-flex justify-content-end mb-4 px-2">
        @can('export usergroups')
        <button class="btn btn-secondary mr-2" onclick="exportReport()" title="Export CSV">
            EXPORT CSV
        </button>
        @endcan
        @can('add usergroups')
        <button class="btn btn-green mr-2" data-toggle="modal" data-target="#userrole_create_modal" title="Add New User Group">
            <i class="fas fa-plus mr-1"></i>
            ADD USER GROUP
        </button>
        @endcan
        <!-- <button class="btn btn-secondary" data-toggle="modal" data-target="#layout_modal" title="Table Layout">
            TABLE LAYOUT
        </button> -->
    </div>

    <!-- Main Card -->
    <div class="card rounded mb-5">
        <!-- Table Controls -->
        <div class="card-body bg-white border-bottom">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="d-flex align-items-center">
                        <label class="mb-0 mr-2 text-muted small">Show rows per page</label>
                        <select id="entries-select" class="form-control form-control-sm" style="width: auto;">
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50" selected>50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="search-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" id="table-search" class="form-control form-control-sm" placeholder="Search by employee group">
                    </div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="user_roles_table">
                    <thead>
                        <tr>
                            <th class="user-role-name">EMPLOYEE GROUPS</th>
                            <th class="narration">NARRATION</th>
                            <th class="created-at">CREATED AT</th>
                            <th class="updated-at">UPDATED AT</th>
                            <th class="actions-column">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($userRoles as $userRole)
                        <tr>
                            <td class="user-role-name">
                                <a href="#" class="text-dark font-weight-medium" data-value="{{$userRole->id}}">{{$userRole->name}}</a>
                            </td>
                            <td class="narration">{{$userRole->narration}}</td>
                            <td class="created-at">{{$userRole->created_at}}</td>
                            <td class="updated-at">{{$userRole->updated_at}}</td>
                            <td class="actions-column">
                                <div class="d-flex align-items-center">
                                    @can('edit usergroups')
                                    <i class="fas fa-edit action-icon edit" data-value="{{$userRole->id}}" title="Edit"></i>
                                    @endcan
                                    @can('view usergroups')
                                    <i class="fas fa-user-plus action-icon" data-value="{{$userRole->id}}" title="View Members"></i>
                                    @endcan
                                    @can('delete usergroups')
                                    <i class="fas fa-trash action-icon text-danger delete-role" data-value="{{$userRole->id}}" title="Delete"></i>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('pages.users.user_roles.create')
@include('pages.users.user_roles.edit')
@include('pages.users.user_roles.delete')
@include('pages.users.user_roles.detailview')
@include('pages.users.user_roles.members')

<!-- User Roles Fields & Layouts Modal -->
<div class="modal fade" id="layout_modal" tabindex="-1" role="dialog" aria-labelledby="modal-default" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-light">
                <h3 class="modal-title">User Groups Fields & Layouts</h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body">
                <div class="row">
                    <input type="hidden" id="layout_id" name="layout_id" value="{{$userRoleLayout['id'] ?? ''}}" />
                    <input type="hidden" id="column_layout_id" name="column_layout_id" value="{{$columnLayout['id'] ?? 0}}" />

                    <div class="col-md-6 mb-3">
                        <div class="custom-control custom-checkbox">
                            <input
                                type="checkbox" class="custom-control-input" id="user_role_name" name="user_role_name"
                                @if ($userRoleLayout !=null && $userRoleLayout['user_role_name']==1) checked @endif />
                            <label class="custom-control-label" for="user_role_name">User Groups Name</label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="custom-control custom-checkbox">
                            <input
                                type="checkbox" class="custom-control-input" id="narration" name="narration"
                                @if ($userRoleLayout !=null && $userRoleLayout['narration']==1) checked @endif />
                            <label class="custom-control-label" for="narration">Narration</label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="custom-control custom-checkbox">
                            <input
                                type="checkbox" class="custom-control-input" id="created_at" name="created_at"
                                @if ($userRoleLayout !=null && $userRoleLayout['created']==1) checked @endif />
                            <label class="custom-control-label" for="created_at">Created At</label>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="custom-control custom-checkbox">
                            <input
                                type="checkbox" class="custom-control-input" id="updated_at" name="updated_at"
                                @if ($userRoleLayout !=null && $userRoleLayout['updated']==1) checked @endif />
                            <label class="custom-control-label" for="updated_at">Updated At</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    let header = "EMPLOYEE GROUPS";
    if (document.getElementById("header")) {
        document.getElementById("header").innerHTML = header;
    }

    var searchIdx = '';
    var userRolesTable;

    $(document).ready(function() {
        // Initialize DataTable
        userRolesTable = $('#user_roles_table').DataTable({
            colReorder: true,
            stateSave: true,
            "autoWidth": false,
            "pageLength": 50,
            "dom": '<"top">rt<"bottom"ip><"clear">',
            language: {
                search: '',
                searchPlaceholder: 'Search by employee group'
            }
        });

        searchIndex();

        // Custom search input
        $('#table-search').on('keyup', function() {
            userRolesTable.search(this.value).draw();
        });

        // Custom entries select
        $('#entries-select').on('change', function() {
            userRolesTable.page.len(parseInt(this.value)).draw();
        });

        // Save column order when moved
        userRolesTable.on('column-reorder', function(e, settings, details) {
            var colReorder = new $.fn.dataTable.ColReorder(userRolesTable);
            var curr = colReorder.fnOrder();
            var column_order = JSON.stringify(curr);
            var interface_name = 'UserRole';
            var interface_id = 10;

            $.ajax({
                url: '{{ route("datatable.column_order") }}',
                type: "POST",
                data: {
                    'interface_name': interface_name,
                    'interface_id': interface_id,
                    'column_order': column_order,
                    '_token': '{{csrf_token()}}'
                },
                success: function(data) {
                    searchIndex();
                }
            });
        });

        var columnId = $('#column_layout_id').val();
        if (columnId == 0) {
            var columnStr = localStorage.getItem("DataTables_user_roles_table_/user_roles");

            if (columnStr) {
                var columnObj = JSON.parse(columnStr);
                var column_order = JSON.stringify(columnObj.ColReorder);
            } else {
                var column_order = null;
            }
            var interface_name = 'UserRole';
            var interface_id = 10;

            $.ajax({
                url: '{{ route("datatable.column_order") }}',
                type: "POST",
                data: {
                    'interface_name': interface_name,
                    'interface_id': interface_id,
                    'column_order': column_order,
                    '_token': '{{csrf_token()}}'
                },
                success: function(data) {
                    if (window.location.href.indexOf('reload') == -1) {
                        window.location.replace(window.location.href + '?reload');
                    }
                },
                complete: function() {
                    $(".se-pre-con").fadeOut('slow');
                }
            });
        } else {
            var interfaceId = 10;
            $.ajax({
                url: '{{ url("datatable/get_column_order") }}/' + interfaceId,
                type: "GET",
                dataType: 'json',
                success: function(data) {
                    var columnStr = localStorage.getItem("DataTables_user_roles_table_/user_roles");

                    if (columnStr) {
                        var columnObj = JSON.parse(columnStr);
                        columnObj.ColReorder = JSON.parse(data.column_order);
                        localStorage.setItem('DataTables_user_roles_table_/user_roles', JSON.stringify(columnObj));
                    }
                },
                complete: function() {
                    $(".se-pre-con").fadeOut('slow');
                }
            });
        }

        // Edit handler
        $('#user_roles_table').on('click', '.edit', function(e) {

            e.preventDefault();
            e.stopPropagation();

            var userRoleId = $(this).data('value');

            console.log("Clicked:", userRoleId);

            if (!userRoleId) {
                alert("No ID");
                return;
            }

            $('#edit_user_role_id').val(userRoleId);

            $.ajax({
                url: "{{ url('user_roles/edit') }}/" + userRoleId,
                type: 'GET',
                success: function(data) {

                    var obj = typeof data === 'string' ? JSON.parse(data) : data;
                    $('#edit_user_role_name').val(obj.name);
                    $('#edit_narration').val(obj.narration);

                    $('#userrole_edit_modal').modal('show');
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    alert("Ajax error");
                }
            });

        });

        // Detail view handler (click group name link)
        $('#user_roles_table').on('click', 'a.text-dark', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var userRoleId = $(this).data('value');

            // Show modal immediately with loading state
            $('#detail_user_role_name').text('Loading...');
            $('#detail_narration').text('');
            $('#detail_user_count').text('');
            $('#detail_users_tbody').html('<tr><td colspan="2" class="text-center text-muted">Loading...</td></tr>');
            $('#userrole_detail_modal').modal('show');

            $.ajax({
                url: "{{ url('user_roles/detail') }}/" + userRoleId,
                type: 'GET',
                success: function(data) {
                    var obj = typeof data === 'string' ? JSON.parse(data) : data;

                    $('#detail_user_role_name').text(obj.name);
                    $('#detail_narration').text(obj.narration ?? 'N/A');
                    $('#detail_user_count').text('Total ' + obj.users.length + ' users');

                    if (obj.users.length > 0) {
                        var rows = '';
                        obj.users.forEach(function(user) {
                            rows += '<tr><td>' + user.name + '</td><td>' + user.email + '</td></tr>';
                        });
                        $('#detail_users_tbody').html(rows);
                    } else {
                        $('#detail_users_tbody').html('<tr><td colspan="2" class="text-center text-muted">No users in this group</td></tr>');
                    }
                },
                error: function(xhr) {
                    console.log(xhr.responseText);
                    $('#detail_users_tbody').html('<tr><td colspan="2" class="text-center text-danger">Failed to load data</td></tr>');
                }
            });
        });

        // Table Layout
        tableLayout();
        $('#user_role_name').on('change', function() {
            tableLayout();
        });
        $('#narration').on('change', function() {
            tableLayout();
        });
        $('#created_at').on('change', function() {
            tableLayout();
        });
        $('#updated_at').on('change', function() {
            tableLayout();
        });
    });

    function tableLayout() {
        var layout_id = $('#layout_id').val();
        var user_role_name = $('#user_role_name').val();
        var narration = $('#narration').val();
        var created_at = $('#created_at').val();
        var updated_at = $('#updated_at').val();

        if ($('#user_role_name').is(':checked')) {
            $('.user-role-name').css('display', 'table-cell');
            user_role_name = 1;
        } else {
            $('.user-role-name').css('display', 'none');
            user_role_name = 0;
        }

        if ($('#narration').is(':checked')) {
            $('.narration').css('display', 'table-cell');
            narration = 1;
        } else {
            $('.narration').css('display', 'none');
            narration = 0;
        }

        if ($('#created_at').is(':checked')) {
            $('.created-at').css('display', 'table-cell');
            created_at = 1;
        } else {
            $('.created-at').css('display', 'none');
            created_at = 0;
        }

        if ($('#updated_at').is(':checked')) {
            $('.updated-at').css('display', 'table-cell');
            updated_at = 1;
        } else {
            $('.updated-at').css('display', 'none');
            updated_at = 0;
        }

        $.ajax({
            url: "user_roles/layout",
            type: "POST",
            data: {
                'layout_id': layout_id,
                'user_role_name': user_role_name,
                'narration': narration,
                'created_at': created_at,
                'updated_at': updated_at,
                '_token': '{{csrf_token()}}'
            },
            success: function(data) {
                console.log(data);
                if (data == '"Saved"') {
                    window.location.reload(true);
                }
            }
        });
    }

    function searchIndex() {
        $('#user_roles_table thead th').each(function() {
            if ($(this).text().includes('EMPLOYEE GROUPS')) {
                searchIdx = $('#user_roles_table thead th').index(this);
            }
        });
    }

    function exportReport() {
        $("#user_roles_table").tableExport();
    }
</script>

@endsection