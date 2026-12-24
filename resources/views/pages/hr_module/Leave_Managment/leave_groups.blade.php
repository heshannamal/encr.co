@extends('layouts.app', ['activePage' => 'Leave_Groups', 'titlePage' => __('Leave Groups')])

@section('content')

@if ($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

<div class="container-fluid mb-5 content-position">
    <div class="se-pre-con"></div>

    @section('order-header')
        <span>LEAVE GROUP</span>
    @endsection

    @section('back-btn')
        <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK TO HOME</a>
    @endsection

    <div class="col-md-12">
        <div class="row">
            <div class="col d-flex justify-content-end">
                <button type="button" class="btn btn-success add_leave_group_btn mt-2" style="margin-bottom:0.5rem">Add Leave Group</button>
            </div>
        </div>
        <div class="card">
            <div class="row" style="margin: 10px;">
                <div class="col">
                    <table class="table align-items-center " id="employee_leave_group_table" style="width:100%;">
                        <thead style="background-color: #717070;">
                            <th class="table_header_text">ID</th>
                            <th class="table_header_text">GROUP NAME</th>
                            <th class="table_header_text">LEAVE DETAILS</th>
                            <th class="table_header_text" style="text-align: center;">ACTION</th>
                        </thead>
                        <tbody>
                            @foreach ($leaveGroups as $group)
                            <tr>
                                <td style="text-align: center;">{{ $group->id }}</td>
                                <td>{{ $group->name }}</td>
                                <td>
                                    @foreach($group->leaveGroupItems as $item)
                                        <span class="badge badge-secondary" style="background-color: #e9ecef; color: #495057; border: 1px solid #ced4da; margin-right: 5px;">
                                            {{ $item->leaveType ? $item->leaveType->name : 'Unknown Type' }} : <strong>{{ $item->leave_days }}</strong>
                                        </span>
                                    @endforeach
                                </td>
                                <td style="text-align: center;">
                                    <button class="btn btn-primary btn-sm" 
                                        onclick='editLeaveGroup(@json($group))'>
                                        Edit
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteLeaveGroup({{ $group->id }})">Delete</button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Update Leave Group Edit Model-->
<div class="modal fade" id="leavegroup_edit_Modal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Edit Leave Group</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('leavegroup.update') }}" method="post">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <input type="hidden" name="leave_group_id" id="edit_leave_group_id">

                    <div class="col-12 mb-3">
                        <div class="card p-3 h-100">
                            <div class="row px-3 pb-2">
                                <div class="col-12">
                                    <label for="edit_leave_group_name" class="form-label">Group Name</label>
                                    <input class="form-control" style="border: 1px solid #DEDEDE;border-radius:0rem"
                                        name="leave_group_name" id="edit_leave_group_name" type='text' required />
                                </div>
                            </div>

                            <div class="row px-3 pb-2">
                                @foreach($masterTypes as $mType)
                                <div class="col-6 mb-2">
                                    <label class="form-label">{{ $mType->name }}</label>
                                    <input class="form-control edit_leave_days_input" 
                                        style="border: 1px solid #DEDEDE;border-radius:0rem"
                                        name="leave_days[{{ $mType->id }}]" 
                                        id="edit_days_{{ $mType->id }}" 
                                        type='number' value="0" />
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create New Leave Group Model-->
<div class="modal fade" id="leavegroup_create_Modal" tabindex="-1" role="dialog" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg " role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="createModalLabel">Add Leave Group</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form action="{{ route('leavegroup.create') }}" method="post">
            @csrf
            <div class="modal-body">
                <div class="col-12 mb-3">
                    <div class="card p-3 h-100">
                        <div class="row px-3 pb-2" >
                            <div class="col-12">
                                <label for="leave_group_name" class="form-label">Group Name</label>
                                <input class="form-control" style="border: 1px solid #DEDEDE;border-radius:0rem"
                                    name="leave_group_name" id="leave_group_name" type='text' required />
                            </div>
                        </div>

                        <div class="row px-3 pb-2">
                            @foreach($masterTypes as $mType)
                            <div class="col-6 mb-2">
                                <label class="form-label">{{ $mType->name }}</label>
                                <input class="form-control" style="border: 1px solid #DEDEDE;border-radius:0rem"
                                    name="leave_days[{{ $mType->id }}]" type='number' value="0" />
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-success">Create</button>
            </div>
        </form>
      </div>
    </div>
</div>

<script>
    function editLeaveGroup(group) {
        // Set Group ID and Name
        $('#edit_leave_group_id').val(group.id);
        $('#edit_leave_group_name').val(group.name);

        // Reset all dynamic inputs in the edit modal to 0
        $('.edit_leave_days_input').val(0);

        // Fill inputs based on the group's items
        if(group.leave_group_items) {
            group.leave_group_items.forEach(function(item) {
                $('#edit_days_' + item.leave_type_id).val(item.leave_days);
            });
        }
        
        $('#leavegroup_edit_Modal').modal('show');
    }

    function deleteLeaveGroup(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: 'You won\'t be able to revert this!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Delete it!',
            cancelButtonText: 'No, cancel!',
            reverseButtons: true
        }).then((result) => {
            if (result.value) {
                $.ajax({
                    url: "{{ url('/leave-Manage/leavegroups/delete') }}/" + id,
                    type: 'DELETE',
                    data: { _token: '{{ csrf_token() }}' },
                    success: function(response) {
                        Swal.fire('Deleted!', 'The group has been removed.', 'success')
                        .then(() => { location.reload(); });
                    },
                    error: function() {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    }
                });
            }
        });
    }

    $(document).ready(function() {
        $('.add_leave_group_btn').on('click', function() {
            $('#leavegroup_create_Modal').modal('show');
        });

        $('#employee_leave_group_table').DataTable({
            paging: true,
            searching: true,
            ordering: true,
            responsive: true,
        });
    });
</script>
@endsection