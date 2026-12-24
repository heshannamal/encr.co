<style>
    .board-col-header {
        font-weight: 500;
        font-size: 0.85rem;
        /* border-bottom: 1px solid #bbb; */
        /* background: #323232; */
        color: #4E4C4C;
        letter-spacing: 0.01em;
        padding: 1rem 1rem 1rem 1rem;
        box-shadow: 0px 2px 4px 0px #00000026;
    }
    .board-col-header.dark {
        background: #2b2b2b;
        color: #fff;
        border-bottom: none;
    }
    .board-task-card {
        position: relative;
        min-height: 70px;
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        margin-bottom: 1.1rem;
    }
    .board-task-card .card-top-line {
        height: 3px;
        width: 40px;
        border-radius: 2px;
        background: #e91e63;
        position: absolute;
        top: 0.7rem;
        left: 1.1rem;
    }
    .board-task-card .card-top-line.purple { background: #e91e63; }
    .board-task-card .card-top-line.blue { background: #7c5fff; }
    .board-task-card .card-top-line.cyan { background: #2196f3; }
    .board-task-label {
        font-weight: 500;
        color: gray;
        margin-top: 0.5rem;
        margin-bottom: 0.2rem;
        font-size: 0.8rem;
    }
    .board-task-label .label-bold {
        font-weight: 700;
    }
    .board-task-label .label-blue { color: #7c5fff; }
    .board-task-label .label-cyan { color: #2196f3; }
    .board-task-desc {
        color: #222;
        font-size: 0.8rem;
        margin-bottom: 0.2rem;
    }
    .board-task-meta {
        color: #888;
        font-size: 0.75rem;
        margin-top: 0.1rem;
    }
    .board-add-section {
        color: #bbb;
        background: none;
        border: none;
        font-size: 1rem;
        margin-left: 1.2rem;
        margin-top: 1.5rem;
        cursor: pointer;
        text-align: left;
        font-weight: 500;
    }
</style>
<div class="row gy-4 gx-3 mt-4 flex-nowrap overflow-auto" id="board_tab_section">
</div>

<script>
    $(document).ready(function(){
        // displayAllBoardSections(); // Eager loading disabled. Now loaded on tab click.
    });

    $('body').on('change', '#taskAssigneeFilter', function(){
        displayAllBoardSections();
    });

    // Add new discussion
    $('body').on('click', '.add-board-section-discussion', function(){

        var sectionId = $(this).data('id');
        var orderId = $(this).data('order');

        var row = '<div id="new_discussion_input" class="board-task-card card mb-3 p-3 dark_card">' +
                    '<input type="text" class="border-1" id="discussion_name" data-section-id="'+sectionId+'" data-order-id="'+orderId+'" style="height: 2rem; border-radius: 4px; border: 1px solid #d6d5d5;"> '+
                '</div>';
        $('#board_section_'+sectionId).append(row);
    });

    // Add new section
    $('body').on('click', '#board_add_section', function(){
        var parentRow =
            '<div class="col-12 col-sm-6 col-md-4 col-lg-3" id="new_section_row">' +
                '<div class="card mb-3">' +
                    '<div class="board-col-header rounded">' +
                        '<input type="text" class="border-1 w-100" id="section_name" style="height: 2rem; border-radius: 4px; border: 1px solid #d6d5d5;">'+
                    '</div>' +
                '</div>' +
            '</div>';
        $('#board_add_section').before(parentRow);
    });

    function displayAllBoardSections()
    {
        var assigneeId = $('#taskAssigneeFilter').val();
        var taskType   = $('#taskStatusFilter').val();
        var query = {};
        if (assigneeId) query.assignee_id = assigneeId;
        if (taskType) query.task_type = taskType;
        
        $.ajax({
            url: '{{ url("projects/get_my_task_sections") }}',
            method: 'GET',
            data: query,
            dataType: 'json',
            success: function(data) {
                $('#board_tab_section').empty();
                var section_data = data;
                for(var i = 0; i < section_data.length; i++){
                    displaySingleBoardSection(section_data[i]);
                }
            },
            error: function(xhr, status, error) {
                swal({
                    title: "Error!",
                    text: error,
                    type: "warning",
                    buttons: true,
                    dangerMode: true,
                    confirmButtonColor: '#5fb644',
                });
            }
        });
    }

    function displaySingleBoardSection(section_data) {
        var discussion_data_count = 0;

        if (section_data && Array.isArray(section_data.discussions)) {
            var discussion_data = section_data.discussions;
            var discussion_data_count = discussion_data.length;
        }

        // Build the parent column structure first
        var parentRow =
            '<div class="col-12 col-sm-6 col-md-4 col-lg-3" id="parent_board_section_' + section_data.id + '">' +
                '<div class="card mb-3">' +
                    '<div class="board-col-header rounded">' +
                        section_data.section_name + ' | '+discussion_data_count+
                    '</div>' +
                '</div>' +
                '<div class="card dark_card">' +
                    '<div class="card-body p-2" id="board_section_' + section_data.id + '">' +
                    '</div>' +
                    // '<div class="card-footer bg-white border-0 add_task_btn_div">' +
                    //     '<button class="btn btn-outline-secondary w-100 board-add-task add_task_btn add-board-section-discussion" data-id="'+section_data.id+'" data-order="'+section_data.project_id+'">+ Add Task</button>' +
                    // '</div>' +
                '</div>' +
            '</div>';

        // Append parent row first so the section container exists
        $('#board_tab_section').append(parentRow);

        if (section_data && Array.isArray(section_data.discussions)) {
            displayBoardSectionDiscussions(section_data);
        }
    }

    function displayBoardSectionDiscussions(section_data)
    {
        var baseUrl = "{{ asset('') }}";
        var discussion_data = section_data.discussions;
        var discussionRows = '';

        for (var j = 0; j < discussion_data.length; j++) {
            var userOptions = '';
            for (let l = 0; l < userInfo.length; l++) {
                var isSelected = (discussion_data[j].assignee_id == userInfo[l].id) ? 'selected' : '';
                userOptions += '<option data-name="' + userInfo[l].name + '" data-image="' + userInfo[l].profile_pic + '" value="' + userInfo[l].id + '" ' + isSelected + '>' + userInfo[l].name + '</option>';
            }

            var isCompletedCheck = (discussion_data[j].is_completed == 1) ? 'checked' : '';

            var assigneeUserDetails = '<span class="text-gray" style="padding-left: 15px;"><i>No Assignee</i></span>';
            if (discussion_data[j].assignee_user) {
                assigneeUserDetails =
                    '<img src="' + baseUrl + discussion_data[j].assignee_user.profile_pic + '" class="project-inner-avatar" style="">' +
                    '<span class="text-gray" style="padding-left: 15px;">' + discussion_data[j].assignee_user.name + '</span>';
            }

            discussionRows +=
                '<div class="board-task-card card mb-3 p-3 dark_card open-chatbox" data-value="'+discussion_data[j].id+'" id="board_discussion_'+discussion_data[j].id+'">' +
                    '<div class="d-flex">' +
                        '<label class="board-task-label main_customer">' +
                            '<input type="checkbox" class="main-check margin_right circle_checkbox discussion-check discussion-check-id-'+discussion_data[j].id+'" ' + isCompletedCheck + ' value="'+discussion_data[j].id+'"> ' +
                        '</label>' +
                        '<input type="text" class="border-0 discussion-name discussion-name-id-'+discussion_data[j].id+'" data-discussion="'+discussion_data[j].id+'" value="' + discussion_data[j].discussion_name +'"> '+
                    '</div>' +
                    '<div class="d-flex align-items-center mt-3">' +
                        '<div class="d-flex align-items-center task-assignees task-assignees-id-'+discussion_data[j].id+' cursor_pointer">'+
                            assigneeUserDetails+
                        '</div>'+
                        '<select class="border-0 w-100 discussion-assignee-name" style="height: 1.5rem;" data-discussion="'+discussion_data[j].id+'">'+
                            userOptions+
                        '</select>'+
                    '</div>' +
                '</div>';
        }

        // Now append discussions into the section container
        $('#board_section_' + section_data.id).append(discussionRows);
        updateSelec2s();
    }


    function displayNewSingleBoardSection(section_data) {
        var discussion_data_count = 0;

        // Build the parent column structure first
        var parentRow =
            '<div class="col-12 col-sm-6 col-md-4 col-lg-3">' +
                '<div class="card mb-3">' +
                    '<div class="board-col-header rounded">' +
                        '<input type="text" class="border-0 section-name section-name-id-'+section_data.id+'" data-id="'+section_data.id+'" value="' + section_data.section_name + '"> | '+discussion_data_count+
                    '</div>' +
                '</div>' +
                '<div class="card dark_card">' +
                    '<div class="card-body p-2" id="board_section_' + section_data.id + '">' +
                    '</div>' +
                    // '<div class="card-footer bg-white border-0 add_task_btn_div">' +
                    //     '<button class="btn btn-outline-secondary w-100 board-add-task add_task_btn add-board-section-discussion" data-id="'+section_data.id+'" data-order="'+section_data.project_id+'">+ Add Task</button>' +
                    // '</div>' +
                '</div>' +
            '</div>';

        // Append parent row first so the section container exists
        $('#board_add_section').before(parentRow);
        updateSelec2s();
    }

</script>
