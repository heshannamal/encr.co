<div class="modal fade" id="userrole_members_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 900px;" role="document">
        <div class="modal-content" style="border-radius: 8px; border: none;">

            <div class="modal-header" style="padding: 1.25rem 1.5rem 0.75rem;">
                <h5 class="modal-title font-weight-bold" id="members_modal_title" style="font-size: 1.1rem;"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body" style="padding: 0.5rem 1.5rem 1rem;">
                <input type="hidden" id="members_role_id" value="">

                <div class="row">
                    <!-- Left Column -->
                    <div class="col-md-6 pr-1">
                        <table class="table mb-0" style="border: 1px solid #dee2e6;">
                            <thead>
                                <tr>
                                    <th style="background-color:#707070; color:white; font-size:0.72rem; text-transform:uppercase; padding:0.6rem 1rem; border:none; width: 40%;">USER</th>
                                    <th style="background-color:#707070; color:white; font-size:0.72rem; text-transform:uppercase; padding:0.6rem 1rem; border:none;">EMAIL</th>
                                </tr>
                            </thead>
                            <tbody id="members_left_col" style="font-size: 0.82rem;">
                            </tbody>
                        </table>
                    </div>

                    <!-- Right Column -->
                    <div class="col-md-6 pl-1">
                        <table class="table mb-0" style="border: 1px solid #dee2e6;">
                            <thead>
                                <tr>
                                    <th style="background-color:#707070; color:white; font-size:0.72rem; text-transform:uppercase; padding:0.6rem 1rem; border:none; width: 40%;">USER</th>
                                    <th style="background-color:#707070; color:white; font-size:0.72rem; text-transform:uppercase; padding:0.6rem 1rem; border:none;">EMAIL</th>
                                </tr>
                            </thead>
                            <tbody id="members_right_col" style="font-size: 0.82rem;">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer" style="padding: 0.75rem 1.5rem; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal" style="min-width: 100px;">CANCEL</button>
                <button type="button" class="btn btn-green" id="save_members_btn" style="min-width: 140px;">SAVE PERMISSION</button>
            </div>

        </div>
    </div>
</div>

<style>
    #userrole_members_modal .table tbody tr td {
        padding: 0.5rem 0.75rem;
        vertical-align: middle;
        border-top: 1px solid #f0f0f0;
    }

    #userrole_members_modal .table tbody tr:hover {
        background-color: #f9fafb;
    }

    #userrole_members_modal .custom-control-input:checked~.custom-control-label::before {
        background-color: var(--primary-green);
        border-color: var(--primary-green);
    }
</style>

<script>
    // View Members handler
    $('#user_roles_table').on('click', '.fa-user-plus', function(e) {
        e.preventDefault();
        e.stopPropagation();

        var userRoleId = $(this).data('value');
        var roleName = $(this).closest('tr').find('a.text-dark').text();

        $('#members_role_id').val(userRoleId);
        $('#members_modal_title').text('Edit ' + roleName + ' Group Users');
        $('#members_left_col').html('<tr><td colspan="2" class="text-center text-muted py-3">Loading...</td></tr>');
        $('#members_right_col').html('');
        $('#userrole_members_modal').modal('show');

        $.ajax({
            // Correct route: user_groups/get_members/{id}
            url: "{{ url('user_groups/get_members') }}/" + userRoleId,
            type: 'GET',
            success: function(data) {
                var obj = typeof data === 'string' ? JSON.parse(data) : data;

                // getMember() returns [usersHaveGrouped, usersHaveNoGroup]
                var memberUsers = obj[0]; // already in the group (checked)
                var nonMemberUsers = obj[1]; // not in the group (unchecked)

                // Combine all users: members first (checked), then non-members (unchecked)
                var allUsers = [];
                memberUsers.forEach(function(user) {
                    allUsers.push({
                        id: user.id,
                        name: user.name,
                        email: user.email,
                        isMember: true
                    });
                });
                nonMemberUsers.forEach(function(user) {
                    allUsers.push({
                        id: user.id,
                        name: user.name,
                        email: user.email,
                        isMember: false
                    });
                });

                var half = Math.ceil(allUsers.length / 2);
                var leftUsers = allUsers.slice(0, half);
                var rightUsers = allUsers.slice(half);

                function buildRow(user) {
                    var checked = user.isMember ? 'checked' : '';
                    return '<tr>' +
                        '<td>' +
                        '<div class="custom-control custom-checkbox d-flex align-items-center">' +
                        '<input type="checkbox" class="custom-control-input member-checkbox" ' +
                        'id="user_' + user.id + '" data-id="' + user.id + '" ' + checked + '>' +
                        '<label class="custom-control-label ml-1" for="user_' + user.id + '" ' +
                        'style="cursor:pointer; font-size:0.82rem;">' + user.name + '</label>' +
                        '</div>' +
                        '</td>' +
                        '<td style="color:#6b7280; font-size:0.8rem;">' + user.email + '</td>' +
                        '</tr>';
                }

                var leftHtml = leftUsers.map(buildRow).join('');
                var rightHtml = rightUsers.map(buildRow).join('');

                $('#members_left_col').html(leftHtml || '<tr><td colspan="2" class="text-muted text-center">No users</td></tr>');
                $('#members_right_col').html(rightHtml || '');
            },
            error: function(xhr) {
                console.log(xhr.responseText);
                $('#members_left_col').html('<tr><td colspan="2" class="text-center text-danger">Failed to load</td></tr>');
            }
        });
    });

    // Save members — POST to user_groups/update_members
    $('#save_members_btn').on('click', function() {
        var roleId = $('#members_role_id').val();
        var selectedIds = [];

        $('.member-checkbox:checked').each(function() {
            selectedIds.push($(this).data('id'));
        });

        $.ajax({
            url: "{{ url('user_groups/update_members') }}",
            type: 'POST',
            data: {
                'user_group_members_group_id': roleId,
                'users': selectedIds,
                '_token': '{{ csrf_token() }}'
            },
            success: function() {
                $('#userrole_members_modal').modal('hide');
            },
            error: function() {
                alert('Failed to save. Please try again.');
            }
        });
    });
</script>