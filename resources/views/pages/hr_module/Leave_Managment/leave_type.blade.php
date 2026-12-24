@extends('layouts.app', ['activePage' => 'Leave_Type', 'titlePage' => __('Leave Type')])

@section('content')

@if ($errors->any())
<div class="alert alert-danger">
    {{ $errors->first() }}
</div>
@endif

<div class="container-fluid mb-5 content-position">
    <div class="se-pre-con"></div>

    @section('order-header')
    <span>LEAVE TYPES</span>
    @endsection

    @section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK TO HOME</a>
    @endsection


    <div class="col-md-12">
        <div class="row">
            <div class="col d-flex justify-content-end">

                <button type="button" class="btn btn-success add_leave_type mt-2" style="margin-bottom:0.5rem">Add Leave Type</button>
            </div>
        </div>
        <div class="card">
            <div class="row" style="margin: 10px;">
                <div class="col">

                    <table class="table align-items-center " id="employee_leave_type_table" style="width:100%;">

                        <thead style="background-color: #717070;">
                            <th class="table_header_text">ID</th>
                            <th class="table_header_text">LEAVE TYPE</th>
                            <th class="table_header_text" style="text-align: center;">ACTION</th>
                        </thead>
                        <tbody>
                            @foreach ($leaveTypes as $leaveType)
                            <tr>
                                <td style="text-align: center;">{{$leaveType->id}}</td>
                                <td>{{$leaveType->name}}</td>
                                <td style="text-align: center;">
                                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#leavetype_edit_Modal"
                                        onclick="editLeaveType({{ $leaveType->id }}, '{{ $leaveType->name }}')">
                                        Edit
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteLeaveType({{ $leaveType->id }})">Delete</button>
                                </td>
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

<!-- Modal for Edit -->
<div class="modal fade" id="leavetype_edit_Modal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Edit Leave Type</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('masterleavetype.update') }}" method="post" enctype="multipart/form-data">
                @csrf
                @method('PUT') <!-- This is important for sending the PUT request to update -->
                <div class="modal-body">
                    <input type="hidden" name="leave_type_id" id="edit_leave_type_id"> <!-- Hidden input for the leave type ID -->

                    <div class="col-12 mb-3">
                        <div class="card p-3 h-100">
                            <div class="row px-3 pb-2">
                                <div class="col-12">
                                    <label for="edit_leave_type_name" class="form-label">Edit Type Name</label>
                                    <input
                                        class="form-control" style="border: 1px solid #DEDEDE;border-radius:0rem"
                                        name="leave_type_name"
                                        id="edit_leave_type_name" type='text'
                                        value="" />
                                </div>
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

<!-- Modal for New -->
<div class="modal fade" id="leavetype_create_Modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg " role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Add Leave Type</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('masterleavetype.create') }}" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="col-12 mb-3">
                        <div class="card p-3 h-100">

                            <div class="row px-3 pb-2">

                                <div class="col-12">
                                    <label for="leave_type_name" class="form-label">Leave Type Name</label>
                                    <input
                                        class="form-control" style="border: 1px solid #DEDEDE;border-radius:0rem"
                                        name="leave_type_name"
                                        id="leave_type_name" type='text'
                                        value="" />
                                </div>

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
    function editLeaveType(id, name) {
        // Set the modal fields with the leave type data
        $('#edit_leave_type_id').val(id);
        $('#edit_leave_type_name').val(name);
    }

    function deleteLeaveType(id) {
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
                // Send the DELETE request to the server
                $.ajax({
                    url: "{{ url('/leave-Manage/mastertype/delete') }}/" + id,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}', // Add CSRF token
                    },
                    success: function(response) {
                        Swal.fire(
                            'Deactivated!',
                            'The leave type has been deleted.',
                            'success'
                        ).then(() => {
                            location.reload(); // Reload the page to reflect the changes
                        });
                    },
                    error: function(response) {
                        Swal.fire(
                            'Error!',
                            'There was an issue deleting the leave type.',
                            'error'
                        );
                    }
                });
            }
        });
    }
    $(document).ready(function() {

        $(document).on('click', '.add_leave_type', function() {
            $('#leavetype_create_Modal').modal('show'); // Open the modal
        });
        $('#employee_leave_type_table').DataTable({
            paging: true, // Enable pagination
            searching: true, // Enable search functionality
            ordering: true, // Enable column sorting
            info: true, // Show table info (e.g., "Showing 1 to 10 of 50 entries")
            responsive: true, // Make table responsive on smaller screens
        });


    });
</script>
@endsection