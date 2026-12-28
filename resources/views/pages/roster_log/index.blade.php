@extends('layouts.app', ['activePage' => 'roster_log', 'titlePage' => __('Roster Activity Logs')])

@section('content')

<style>
    /* ===== Roster Logs: search card ===== */
    .content-position .card:has(form[action*="roster_log"]) {
        border: 1px solid #e6e9ef;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
    }

    /* pull roster page up to match order log */
    .content-position {
        margin-top: -59px;
    }

    .content-position .card:has(form[action*="roster_log"]) .card-body {
        padding: 1.1rem 1.5rem;
    }

    /* hide the "Order ID" label */
    form[action*="roster_log"] label[for="order_id"] {
        display: none;
    }

    /* select2 input look */
    form[action*="roster_log"] .select2-container--default .select2-selection--single {
        height: 48px;
        background-color: #f8f9fb;
        border: 1px solid #e3e6ec;
        border-radius: 10px;
        display: flex;
        align-items: center;
        padding-left: 38px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='%239aa3b2' stroke-width='2' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M21 21l-4.3-4.3'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: 14px center;
    }

    form[action*="roster_log"] .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #111827;
        font-size: 16px;
        font-weight: 500;
        line-height: 46px;
        padding-left: 0;
    }

    /* form[action*="roster_log"] .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 46px;
} */

    /* search button */
    form[action*="roster_log"] .btn-primary {
        /* height: 44px; */
        background: #3fc68a;
        border: 0;
        border-radius: 10px;
        font-weight: 600;
        box-shadow: none;
    }

    form[action*="roster_log"] .btn-primary:hover,
    form[action*="roster_log"] .btn-primary:focus {
        background: #34b37a;
    }

    form[action*="roster_log"] .btn-primary i {
        display: none;
    }

    /* ===== Items card ===== */
    .content-position .card:has(#roster_log_items_table) {
        border: 0;
        background: transparent;
        box-shadow: none;
    }

    .content-position .card:has(#roster_log_items_table) .card-header {
        background: transparent;
        border: 0;
        padding: 0 0 .75rem;
        /* text-align: right; */
        font-size: 14px;
        color: #6b7280;
    }

    .content-position .card:has(#roster_log_items_table) .card-header strong {
        color: #111827;
    }

    .content-position .card:has(#roster_log_items_table) .card-body {
        padding: 0;
    }

    /* table wrapper = rounded bordered box */
    .content-position .card:has(#roster_log_items_table) .table-responsive {
        border: 1px solid #e6e9ef;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        /* overflow: hidden; */
    }

    /* table */
    #roster_log_items_table {
        margin: 0;
        border: 0;
    }

    #roster_log_items_table th,
    #roster_log_items_table td {
        border: 0;
        border-bottom: 1px solid #eef0f4;
        vertical-align: middle;
        padding: 1.1rem 1.25rem;
    }

    #roster_log_items_table thead th {
        background: #f8f9fb !important;
        color: #6b7280 !important;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        border-bottom: 1px solid #e6e9ef;
        padding: 1rem 1.25rem;
    }

    #roster_log_items_table tbody tr:last-child td {
        border-bottom: 0;
    }

    #roster_log_items_table tbody td {
        font-size: 14px;
        color: #374151;
    }

    #roster_log_items_table tbody tr:hover,
    #roster_log_items_table tbody tr.table-active {
        background: #f8fafc;
    }

    /* #roster_log_items_table tbody tr.table-active,
    #roster_log_items_table tbody tr.table-active > td {
        background-color: #E7E8EC !important;
    } */

    #roster_log_items_table tbody td a {
        color: #111827;
        /* font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; */
        font-size: 14px;
        text-decoration: none;
    }

    #roster_log_items_table tbody td a:hover {
        text-decoration: underline;
    }

    .table-responsive .table tbody td {
        padding: 0.5rem 0.5rem !important;
    }

    /* ===== Roster card ===== */
    .content-position .card:has(.roster-number-grid) {
        background: #f8f9fb;
        border: 1px solid #e6e9ef;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2) {
        border-left: 1px solid #e6e9ef;
        border-right: 1px solid #e6e9ef;
    }

    .content-position .card:has(.roster-number-grid) .card-header {
        background: transparent;
        border: 0;
        padding: 1.1rem 1.5rem .25rem;
        color: #6b7280;
    }

    .content-position .card:has(.roster-number-grid) .card-header strong {
        color: #111827;
    }

    .content-position .card:has(.roster-number-grid) .card-body {
        padding: .75rem 1.5rem 1.5rem;
    }

    .content-position .card:has(.roster-number-grid) h5 {
        color: #16a34a;
        font-size: 14px;
        font-weight: 600;
        padding-bottom: .5rem;
        border-bottom: 2px solid #16a34a;
        display: inline-block;
    }

    /* show only rows that have data; always keep the first row */
    /* .roster-number-grid tr:not(:first-child):not(:has(.roster-box:not([data-current=""]))) {
        display: none;
    } */

    /* each size row = white rounded card */
    .content-position .card:has(.roster-number-grid) .table-responsive>table {
        border: 0;
        border-collapse: separate;
        border-spacing: 0 12px;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>thead th {
        background: transparent !important;
        border: 0;
        color: #6b7280 !important;
        font-size: 12px;
        letter-spacing: .04em;
        padding: .25rem 1rem;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td {
        background: #fff;
        border: 0;
        border-top: 1px solid #e6e9ef;
        border-bottom: 1px solid #e6e9ef;
        padding: 1rem;
        vertical-align: middle;
        font-weight: 600;
        color: #111827;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:first-child {
        border-left: 1px solid #e6e9ef;
        border-radius: 12px 0 0 12px;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:last-child {
        border-right: 1px solid #e6e9ef;
        border-radius: 0 12px 12px 0;
    }

    .content-position .card:has(.roster-number-grid) tfoot th {
        border: 0;
        background: transparent;
        color: #111827;
    }

    /* number boxes */
    .roster-number-grid {
        border-collapse: separate;
        border-spacing: 6px;
    }

    .roster-number-grid td {
        border: 0 !important;
    }

    .roster-box {
        width: 36px;
        min-width: 36px;
        height: 36px;
        font-size: 14px;
        font-weight: 600;
        color: #111827;
        background: #f1f3f6;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        transition: .15s;
    }

    .roster-box[data-current=""] {
        color: transparent;
        background: #f6f7f9;
    }

    .roster-box:not([data-current=""]) {
        background: #fff;
        border-color: #d1d5db;
    }

    .roster-box-clickable:hover {
        background: #e8f7f0 !important;
        border-color: #3fc68a !important;
    }

    /* ===== History popup (modern) ===== */
    #rosterSquareHistoryModal .modal-content {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 24px 60px rgba(16, 24, 40, .22);
        overflow: hidden;
    }

    #rosterSquareHistoryModal .modal-header {
        border-bottom: 1px solid #eef0f4;
        padding: 1.1rem 1.5rem;
        align-items: flex-start;
    }

    #rosterSquareHistoryModal .modal-title {
        font-weight: 700;
        /* font-size: 16px; */
        color: #111827;
        line-height: 1.35;
    }

    #rosterSquareHistoryModal .rh-item {
        display: block;
        margin-top: 2px;
        font-size: 12px;
        font-weight: 500;
        color: #6b7280;
    }

    #rosterSquareHistoryModal .modal-body {
        padding: 1rem 1.5rem;
        max-height: 70vh;
        overflow-y: auto;
    }

    #rosterSquareHistoryModal .modal-footer {
        border-top: 0;
        padding-top: 0;
    }

    .rh-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px 24px;
        margin-bottom: 14px;
        margin-left: 10px;
        /* font-size: 14px; */
        color: #111827;
    }

    .rh-wrap {
        border: 1px solid #e6e9ef;
        border-radius: 14px;
        overflow: hidden;
    }

    .rh-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
    }

    .rh-table thead th {
        background: #f8f9fb;
        color: #6b7280;
        font-size: 13px;
        font-weight: 600;
        padding: .9rem 1.1rem;
        border-bottom: 1px solid #e6e9ef;
        white-space: nowrap;
    }

    .rh-table tbody td {
        padding: .9rem 1.1rem;
        vertical-align: middle;
        border-bottom: 1px solid #eef0f4;
        color: #111827;
    }

    .rh-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .rh-date {
        font-weight: 700;
        font-size: 14px;
        color: #111827;
        white-space: nowrap;
    }

    .rh-time {
        font-size: 12px;
        color: #6b7280;
    }

    .rh-user {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .rh-avatar {
        flex: none;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #10b981;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .rh-name {
        font-weight: 600;
        font-size: 14px;
    }

    .rh-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .3rem .75rem;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }

    .rh-pill::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .rh-pill.is-added {
        background: #dcfce7;
        color: #166534;
    }

    .rh-pill.is-removed {
        background: #fee2e2;
        color: #991b1b;
    }

    .rh-pill.is-changed {
        background: #fef9c3;
        color: #854d0e;
    }

    .rh-val {
        font-weight: 700;
        font-size: 15px;
    }

    .roster-number-grid {
        border-collapse: collapse;
    }

    .roster-number-grid td {
        padding: 0;
        border: 1px solid #dee2e6;
    }

    .roster-box {
        width: 34px;
        min-width: 34px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        line-height: 1;
        color: #333;
        background: #fff;
        box-sizing: border-box;
    }

    .roster-box-clickable {
        cursor: pointer;
    }

    .roster-box-clickable:hover {
        background: #eaf4ff;
    }

    .roster-history-user-initials {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #20a39a;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        margin-right: 8px;
        vertical-align: middle;
    }

    /* ===== Roster: card-style rows (matches Figma desktop) ===== */
    .content-position .card:has(.roster-number-grid) .table-responsive {
        overflow-x: visible !important;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table,
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody,
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot {
        display: block;
        width: 100%;
        border-spacing: 0;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>thead {
        display: none;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr {
        display: grid;
        grid-template-columns: max-content max-content minmax(0, 1fr);
        align-items: center;
        column-gap: 12px;
        row-gap: 10px;
        background: #fff;
        border: 1px solid #e6e9ef;
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 12px;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td {
        display: block;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent;
        padding: 0 !important;
        white-space: nowrap;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(1) {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    /* qty pill */
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2) {
        font-size: 11px;
        font-weight: 600;
        color: #ef4444;
        background: #fff1f1;
        border: 1px solid #fecaca !important;
        border-radius: 999px !important;
        padding: 2px 10px !important;
        text-align: left !important;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2)::before {
        content: "Qty ";
        font-weight: 500;
    }

    /* numbers row */
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(3) {
        grid-column: 1 / -1;
        overflow-x: auto;
        padding-bottom: 4px !important;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(3)::before {
        content: "Player Numbers";
        display: block;
        font-size: 11px;
        font-weight: 500;
        color: #9aa3b2;
        margin-bottom: 8px;
    }

    .roster-number-grid {
        display: block;
        width: max-content;
        border-spacing: 0;
    }

    .roster-number-grid tbody {
        display: block;
    }

    .roster-number-grid tr {
        display: flex;
        flex-wrap: nowrap;
        gap: 6px;
        margin-bottom: 6px;
    }

    .roster-number-grid td {
        display: block;
        flex: none;
        padding: 0;
        border: 0 !important;
    }

    .roster-number-grid .roster-box {
        width: 32px;
        min-width: 32px;
        height: 32px;
        font-size: 13px;
        font-weight: 600;
        color: #111827;
        background: #f1f3f6;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .roster-number-grid .roster-box:not([data-current=""]) {
        background: #f1f3f6;
        border-color: #e5e7eb;
    }

    .roster-number-grid .roster-box[data-current=""] {
        background: #f6f7f9;
        border-color: #eef0f4;
        color: transparent;
    }

    /* pink = empty box with a filled box after it */
    /* .roster-number-grid td:has(~ td .roster-box:not([data-current=""])) .roster-box[data-current=""] {
        background: #fff1f1;
        border-color: #fecaca;
    } */
    /* status colors */
    .roster-number-grid td .roster-box.is-new {
        background: #dcfce7;
        border-color: #86efac;
        color: #166534;
    }

    .roster-number-grid td .roster-box.is-edited {
        background: #fef9c3;
        border-color: #fde047;
        color: #854d0e;
    }

    .roster-number-grid td .roster-box.is-cleared {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    /* legend */
    .roster-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin: 0 0 14px;
        font-size: 12px;
        color: #6b7280;
    }

    .roster-legend .lg {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 4px;
        margin-right: 6px;
        vertical-align: -1px;
        border: 1px solid;
    }

    .lg-new {
        background: #dcfce7;
        border-color: #86efac;
    }

    .lg-edited {
        background: #fef9c3;
        border-color: #fde047;
    }

    .lg-cleared {
        background: #fee2e2;
        border-color: #fca5a5;
    }

    .lg-none {
        background: #f1f3f6;
        border-color: #e5e7eb;
    }

    /* total bar */
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot>tr {
        display: flex;
        justify-content: space-between;
        padding: .5rem 1.25rem;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot th {
        padding: 0 !important;
    }

    .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot th:last-child {
        display: none;
    }

    #rosterSquareHistoryBody .badge.badge-success {
        background: #dcfce7;
        color: #166534;
    }

    #rosterSquareHistoryBody .badge.badge-danger {
        background: #fee2e2;
        color: #991b1b;
    }

    #rosterSquareHistoryBody .badge.badge-warning {
        background: #fef9c3;
        color: #854d0e;
    }

    /* 25 see one row desktop */
    .table-responsive .table tbody td .roster-number-grid td {
        padding: 0 !important;
        border: 0 !important;
    }

    /* select2 border */
    form[action*="roster_log"] .select2-container--default .select2-selection--single {
        border: 1px solid #cbd2dc !important;
    }

    form[action*="roster_log"] .select2-container--default.select2-container--focus .select2-selection--single,
    form[action*="roster_log"] .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #3fc68a !important;
        box-shadow: 0 0 0 3px rgba(63, 198, 138, .15);
    }

    .nav-item .nav-link.active {
        color: #000000 !important;
    }

    .nav-tabs .nav-link.active,
    .nav-tabs .nav-item.show .nav-link {
        color: #67bb81;
        border-color: #dee2e6 #dee2e6 #dee2e6;
        background-color: #a9d9b3;
    }

    /*
    .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(3) {
        overflow-x: visible;
        min-width: 0;
    }

    .roster-number-grid,
    .roster-number-grid tbody {
        display: block;
        width: 100%;
    }

    .roster-number-grid tr {
        display: grid;
        grid-template-columns: repeat(25, minmax(0, 1fr));
        gap: 4px;
        margin-bottom: 4px;
    }

    .roster-number-grid td {
        display: block;
        width: auto;
        min-width: 0;
    }

    .roster-number-grid .roster-box {
        width: 100%;
        min-width: 0;
        height: 32px;
        font-size: 12px;
    } */

    @media (max-width: 767.98px) {
        .content-position {
            margin-top: 0px;
        }

        /* card shell: remove sideways scroll for the roster table */
        .content-position .card:has(.roster-number-grid) .card-body {
            padding: .75rem .75rem 1rem;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive {
            overflow-x: visible !important;
        }

        /* table -> stacked cards */
        .content-position .card:has(.roster-number-grid) .table-responsive>table,
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody,
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot {
            display: block;
            min-width: 0 !important;
            width: 100%;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>thead {
            display: none;
        }

        /* one size = one card */
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
            margin-bottom: 12px;
            overflow: hidden;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td {
            display: block;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent;
            padding: .85rem 1rem !important;
            white-space: normal !important;
        }

        /* size name */
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(1) {
            font-size: 15px;
            font-weight: 700;
            color: #111827;
        }

        /* qty pill */
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2) {
            text-align: right !important;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2)::before {
            content: "Qty ";
            font-weight: 500;
            color: #6b7280;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(2) {
            font-size: 13px;
            color: #16a34a;
        }

        /* numbers area, full width under the header */
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(3) {
            grid-column: 1 / -1;
            background: #f8f9fb;
            border-top: 1px solid #eef0f4 !important;
            padding: .75rem !important;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tbody>tr>td:nth-child(3)::before {
            content: "Player Numbers";
            display: block;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #9aa3b2;
            margin-bottom: 8px;
        }

        /* number boxes wrap across the card, empty ones hidden */
        .roster-number-grid,
        .roster-number-grid tbody {
            display: block;
            width: 100%;
        }

        .roster-number-grid tbody {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .roster-number-grid tr {
            display: contents;
        }

        .roster-number-grid td {
            display: block;
        }

        .roster-number-grid td:has(.roster-box[data-current=""]) {
            display: none;
        }

        .roster-box {
            width: 40px;
            min-width: 40px;
            height: 40px;
        }

        /* total bar */
        .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot>tr {
            display: flex;
            justify-content: space-between;
            padding: .5rem 1rem;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot th {
            padding: 0 !important;
            font-size: 15px;
        }

        .content-position .card:has(.roster-number-grid) .table-responsive>table>tfoot th:last-child {
            display: none;
        }

        /* wrapper: no box, no scroll */
        .content-position .card:has(#roster_log_items_table) .table-responsive {
            border: 0;
            box-shadow: none;
            background: transparent;
            overflow-x: visible !important;
        }

        #roster_log_items_table,
        #roster_log_items_table tbody {
            display: block;
            width: 100% !important;
            min-width: 0 !important;
        }

        #roster_log_items_table thead {
            display: none;
        }

        /* one item = one card */
        #roster_log_items_table tbody tr {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2px 12px;
            background: #fff !important;
            border: 1px solid #e6e9ef;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
            margin-bottom: 12px;
            padding: .85rem 1rem;
        }

        #roster_log_items_table tbody tr.table-active {
            border-color: #3fc68a;
            background: #f0fbf6 !important;
        }

        #roster_log_items_table tbody td {
            display: block;
            border: 0 !important;
            padding: .25rem 0 !important;
            white-space: normal !important;
            font-size: 13px;
            color: #374151;
        }

        /* item name: full width title */
        #roster_log_items_table tbody td:nth-child(1) {
            grid-column: 1 / -1;
            padding-bottom: .5rem !important;
            margin-bottom: .35rem;
            border-bottom: 1px solid #eef0f4 !important;
        }

        #roster_log_items_table tbody td:nth-child(1) a {
            font-size: 15px;
            font-weight: 700;
            white-space: normal;
        }

        /* labels above values */
        #roster_log_items_table tbody td:not(:first-child)::before {
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #9aa3b2;
        }

        #roster_log_items_table tbody td:nth-child(2)::before {
            content: "Status";
        }

        #roster_log_items_table tbody td:nth-child(3)::before {
            content: "Est Delivery";
        }

        #roster_log_items_table tbody td:nth-child(4)::before {
            content: "Factory Code";
        }

        #roster_log_items_table tbody td:nth-child(5)::before {
            content: "Fabric";
        }

        #roster_log_items_table tbody td:nth-child(6)::before {
            content: "Qty";
        }

        #roster_log_items_table tbody td:nth-child(7)::before {
            content: "Total (Price)";
        }

        .table-responsive .table tbody td {
            padding: 0.4rem 0.4rem !important;
        }

        .container-fluid {
            padding-left: 1px;
            padding-right: 1px;
        }

        #rosterSquareHistoryModal .modal-dialog {
            margin: .75rem;
        }

        #rosterSquareHistoryModal .modal-header,
        #rosterSquareHistoryModal .modal-body {
            padding: .9rem 1rem;
        }

        .rh-wrap {
            border: 0;
            border-radius: 0;
            overflow: visible;
        }

        .rh-table thead {
            display: none;
        }

        .rh-table,
        .rh-table tbody {
            display: block;
            width: 100%;
        }

        .rh-table tbody tr {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 12px;
            padding: .9rem 1rem;
            margin-bottom: 12px;
            background: #fff;
            border: 1px solid #e6e9ef;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .06);
        }

        .rh-table tbody td {
            display: block;
            padding: 0;
            border: 0;
        }

        /* date + event on the first line, user full width, values side by side */
        .rh-table tbody td:nth-child(2) {
            grid-column: 1 / -1;
            order: 3;
        }

        .rh-table tbody td:nth-child(1) {
            order: 1;
        }

        .rh-table tbody td:nth-child(3) {
            order: 2;
            justify-self: end;
        }

        .rh-table tbody td:nth-child(4) {
            order: 4;
        }

        .rh-table tbody td:nth-child(5) {
            order: 5;
        }

        .rh-table tbody td:nth-child(4)::before,
        .rh-table tbody td:nth-child(5)::before {
            content: attr(data-label);
            display: block;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: #9aa3b2;
            margin-bottom: 2px;
        }
    }
</style>

<!-- <pre>{{ json_encode($squareMeta ?? 'UNDEFINED') }}</pre> -->

<div class="container-fluid content-position" style="padding-bottom: 6rem;">
    <div class="se-pre-con"></div>

    @section('back-btn')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">BACK TO HOME</a>
    @endsection

    @section('order-header')
    <span>Roster Activity Logs</span>
    @endsection

    @section('back-btn-Mobile')
    <a href="{{ route('home') }}" class="home-btn-color" title="Back to home">
        < BACK</a>
            @endsection

            <div class="col-md-12 back_home_mobile">
                <strong></strong>
            </div>

            {{-- First card: Order ID search --}}
            <div class="col-md-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('roster_log.index') }}" method="GET">
                            <div class="row align-items-end">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label for="order_id">Order ID</label>
                                        <select name="order_id" id="order_id" class="form-control" required>
                                            <option value="">Search by Order ID / Order No</option>
                                            @foreach ($orders as $order)
                                            <option value="{{ $order->id }}" {{ (string) $selectedOrderId === (string) $order->id ? 'selected' : '' }}>
                                                @if(!empty($order->order_no)) {{ $order->order_no }} @else #{{ $order->id }} @endif
                                                @if(!empty(optional($order->organizationDetails)->organization_name)) - {{ $order->organizationDetails->organization_name }} @endif
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2 mt-3 mt-md-0">
                                    <button type="submit" class="btn btn-primary form-control">
                                        <i class="bi bi-search pe-2 px-1"></i> Search
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Second card: Order items for selected order --}}
            @if (!empty($selectedOrderId))
            <div class="col-md-12 mt-4 mb-5">
                <div class="card">
                    <div class="card-header">
                        <strong>
                            @if ($selectedOrder)
                            Order Items - #{{ $selectedOrder->id }}
                            @if(!empty($selectedOrder->order_no)) - {{ $selectedOrder->order_no }} @endif
                            @if($selectedOrder->organizationDetails && !empty($selectedOrder->organizationDetails->name))
                            - {{ $selectedOrder->organizationDetails->name }}
                            @endif
                            @else
                            Order Items
                            @endif
                        </strong>
                        <span class="text-muted ml-2" style="font-weight: normal;">(Click an item to view roster)</span>
                    </div>
                    <div class="card-body mobile_card_body">
                        @if (!$selectedOrder)
                        <p class="text-danger mb-0">Order not found.</p>
                        @elseif ($orderItems->isEmpty())
                        <p class="mb-0">No items found for this order.</p>
                        @else
                        <div class="table-responsive mobile_table_responsive">
                            <table class="table align-items-center table-bordered table-hover" id="roster_log_items_table">
                                <thead class="bg-theme">
                                    <tr>
                                        <th scope="col">ITEM</th>
                                        <th scope="col">STATUS</th>
                                        <th scope="col">EST DELIVERY</th>
                                        <th scope="col">FACTORY CODE</th>
                                        <th scope="col">FABRIC</th>
                                        <th scope="col">QTY</th>
                                        <th scope="col">TOTAL (PRICE)</th>
                                    </tr>
                                </thead>
                                <tbody class="list">
                                    @foreach ($orderItems as $item)
                                    @php
                                    $itemName = $item->display_name
                                    ?? optional($item->productDetails)->product_name
                                    ?? $item->item_no
                                    ?? '-';

                                    $statusName = optional($item->statusDetails)->status_name
                                    ?? optional($item->statusDetails)->name
                                    ?? '-';

                                    $estDelivery = $item->in_hand_due_date
                                    ?? $item->est_delivery_date
                                    ?? $item->ex_factory_date
                                    ?? '';

                                    $factoryCode = optional($item->factoryDetails)->factory_code
                                    ?? optional($item->factoryDetails)->factory_name
                                    ?? optional($item->factoryDetails)->name
                                    ?? '-';

                                    $fabricName = optional($item->fabricDetails)->fabric_name
                                    ?? optional($item->fabricDetails)->name
                                    ?? '-';

                                    $qty = $item->qty ?? '-';
                                    $totalPrice = ($item->total !== null && $item->total !== '')
                                    ? '$' . number_format((float) $item->total, 2)
                                    : '-';

                                    $isSelectedItem = (string) ($selectedItemId ?? '') === (string) $item->id;
                                    $itemUrl = route('roster_log.index', ['order_id' => $selectedOrderId, 'item_id' => $item->id]);
                                    @endphp
                                    <tr class="{{ $isSelectedItem ? 'table-active' : '' }}" style="cursor: pointer;" onclick="window.location='{{ $itemUrl }}'">
                                        <td>
                                            <a href="{{ $itemUrl }}" class="{{ $isSelectedItem ? 'font-weight-bold' : '' }}">{{ $itemName }}</a>
                                        </td>
                                        <td>{{ $statusName }}</td>
                                        <td>
                                            @php
                                            $estDeliveryText = '-';
                                            if (!empty($estDelivery)) {
                                            try {
                                            $estDeliveryText = \Carbon\Carbon::createFromFormat('m-d-Y', $estDelivery)->format('m/d/Y');
                                            } catch (\Exception $e) {
                                            try {
                                            $estDeliveryText = \Carbon\Carbon::parse($estDelivery)->format('m/d/Y');
                                            } catch (\Exception $e2) {
                                            $estDeliveryText = $estDelivery;
                                            }
                                            }
                                            }
                                            @endphp
                                            {{ $estDeliveryText }}
                                        </td>
                                        <td>{{ $factoryCode }}</td>
                                        <td>{{ $fabricName }}</td>
                                        <td>{{ $qty }}</td>
                                        <td>{{ $totalPrice }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Third card: Roster details for selected item (read-only) --}}
            @if (!empty($selectedItemId))
            @php
            $selectedItemName = $selectedItem
            ? ($selectedItem->display_name ?? optional($selectedItem->productDetails)->product_name ?? $selectedItem->item_no ?? '-')
            : '-';

            $sequenceArrs = [
            'one','two','three','four','five','six','seven','eight','nine','ten',
            'eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen','twenty',
            'twenty_one','twenty_two','twenty_three','twenty_four','twenty_five',
            'twenty_six','twenty_seven','twenty_eight','twenty_nine','thirty',
            'thirty_one','thirty_two','thirty_three','thirty_four','thirty_five','thirty_six','thirty_seven','thirty_eight','thirty_nine','forty',
            'forty_one','forty_two','forty_three','forty_four','forty_five','forty_six','forty_seven','forty_eight','forty_nine','fifty',
            'fifty_one','fifty_two','fifty_three','fifty_four','fifty_five','fifty_six','fifty_seven','fifty_eight','fifty_nine','sixty',
            'sixty_one','sixty_two','sixty_three','sixty_four','sixty_five','sixty_six','sixty_seven','sixty_eight','sixty_nine','seventy',
            'seventy_one','seventy_two','seventy_three','seventy_four','seventy_five',
            'seventy_six','seventy_seven','seventy_eight','seventy_nine','eighty',
            'eighty_one','eighty_two','eighty_three','eighty_four','eighty_five','eighty_six','eighty_seven','eighty_eight','eighty_nine','ninety',
            'ninety_one','ninety_two','ninety_three','ninety_four','ninety_five','ninety_six','ninety_seven','ninety_eight','ninety_nine','hundred',
            'hundred_one','hundred_two','hundred_three','hundred_four','hundred_five','hundred_six','hundred_seven','hundred_eight','hundred_nine','hundred_ten',
            'hundred_eleven','hundred_twelve','hundred_thirteen','hundred_fourteen','hundred_fifteen','hundred_sixteen','hundred_seventeen','hundred_eighteen','hundred_nineteen','hundred_twenty',
            'hundred_twenty_one','hundred_twenty_two','hundred_twenty_three','hundred_twenty_four','hundred_twenty_five',
            'hundred_twenty_six','hundred_twenty_seven','hundred_twenty_eight','hundred_twenty_nine','hundred_thirty',
            'hundred_thirty_one','hundred_thirty_two','hundred_thirty_three','hundred_thirty_four','hundred_thirty_five','hundred_thirty_six','hundred_thirty_seven','hundred_thirty_eight','hundred_thirty_nine','hundred_forty',
            'hundred_forty_one','hundred_forty_two','hundred_forty_three','hundred_forty_four','hundred_forty_five','hundred_forty_six','hundred_forty_seven','hundred_forty_eight','hundred_forty_nine','hundred_fifty',
            ];
            $numberRows = array_chunk($sequenceArrs, 25);

            $productSizes = [29, 1, 2, 3, 4, 5, 6, 7, 8, 9, 26, 17, 18, 19, 11, 12, 13, 14, 15, 20, 21, 22, 23, 24, 25, 16, 28];

            $sortedDetails = collect();
            $rosterTotalQty = 0;

            if ($selectedItem) {
            $orderItemDetails = $selectedItem->orderItemDetails ?? collect();
            $sortedDetails = $orderItemDetails->sortBy(function ($detail) use ($productSizes) {
            $pos = array_search((int) $detail->size_id, $productSizes, true);
            return $pos === false ? 9999 : $pos;
            })->values();
            $rosterTotalQty = $sortedDetails->sum(function ($detail) {
            return (int) ($detail->qty ?? 0);
            });
            }
            @endphp


            <div class="col-md-12 mt-4 mb-5">
                <div class="card">
                    <div class="card-header">
                        <strong>Item Roster - {{ $selectedItemName }}</strong>
                        <!-- @if($selectedItem)
                        <span class="ml-2">Total Quantity - {{ $rosterTotalQty }}</span>
                        @endif -->
                    </div>
                    <div class="card-body mobile_card_body">
                        @if (!$selectedOrder)
                        <p class="text-danger mb-0">Order not found.</p>
                        @elseif (!$selectedItem)
                        <p class="text-danger mb-0">Item not found for this order.</p>
                        @elseif ($sortedDetails->isEmpty())
                        <p class="mb-0">No roster details found for this item.</p>
                        @else
                        @php
                        $numseqFieldsAll = [
                        'numseq_one', 'numseq_two', 'numseq_three', 'numseq_four', 'numseq_five',
                        'numseq_six', 'numseq_seven', 'numseq_eight', 'numseq_nine', 'numseq_ten',
                        'numseq_eleven', 'numseq_twelve', 'numseq_thirteen', 'numseq_fourteen', 'numseq_fifteen',
                        'numseq_sixteen', 'numseq_seventeen', 'numseq_eighteen', 'numseq_nineteen', 'numseq_twenty',
                        'numseq_twenty_one', 'numseq_twenty_two', 'numseq_twenty_three', 'numseq_twenty_four', 'numseq_twenty_five',
                        'numseq_twenty_six', 'numseq_twenty_seven', 'numseq_twenty_eight', 'numseq_twenty_nine', 'numseq_thirty',
                        'numseq_thirty_one', 'numseq_thirty_two', 'numseq_thirty_three', 'numseq_thirty_four', 'numseq_thirty_five',
                        'numseq_thirty_six', 'numseq_thirty_seven', 'numseq_thirty_eight', 'numseq_thirty_nine', 'numseq_forty',
                        'numseq_forty_one', 'numseq_forty_two', 'numseq_forty_three', 'numseq_forty_four', 'numseq_forty_five',
                        'numseq_forty_six', 'numseq_forty_seven', 'numseq_forty_eight', 'numseq_forty_nine', 'numseq_fifty',
                        ];

                        $hasPlayerNumberAttr = false;
                        $hasPlayerNameAttr = false;
                        if ($selectedItem->orderItemAttributes) {
                        foreach ($selectedItem->orderItemAttributes as $ia) {
                        $aName = strtolower(optional($ia->attribute)->attribute_name ?? '');
                        if (str_contains($aName, 'player #') || str_contains($aName, 'individual number')) {
                        $hasPlayerNumberAttr = true;
                        }
                        if (str_contains($aName, 'player name') || str_contains($aName, 'individual name')) {
                        $hasPlayerNameAttr = true;
                        }
                        }
                        }

                        $hasAnyNumseq = $sortedDetails->contains(function ($d) use ($numseqFieldsAll) {
                        foreach ($numseqFieldsAll as $f) {
                        if (!empty($d->$f)) return true;
                        }
                        return false;
                        });
                        $hasAnyPlayer = $sortedDetails->contains(function ($d) {
                        return !empty($d->playerDetails) && !empty($d->playerDetails->name);
                        });

                        if (!$hasPlayerNumberAttr && !$hasPlayerNameAttr) {
                        $hasPlayerNumberAttr = $hasAnyNumseq;
                        $hasPlayerNameAttr = $hasAnyPlayer;
                        }

                        $showQtyTab = !$hasPlayerNumberAttr;
                        $showNumberTab = $hasPlayerNumberAttr;
                        $showNameTab = $hasPlayerNameAttr && ($hasAnyNumseq || $hasAnyPlayer);
                        $qtyTabLabel = ($showNameTab && !$hasPlayerNumberAttr) ? 'SIZE QUANTITY' : 'QUANTITY';
                        $activeRosterTab = $showQtyTab ? 'qty' : ($showNumberTab ? 'number' : 'name');
                        $totalBlanksQty = $sortedDetails->sum('blanks');
                        @endphp

                        <ul class="nav nav-tabs mb-3" id="rosterLogTabs" role="tablist">
                            @if ($showQtyTab)
                            <li class="nav-item">
                                <a class="nav-link {{ $activeRosterTab === 'qty' ? 'active' : '' }}" id="rl-qty-tab" data-toggle="tab" href="#rl_qty_pane" role="tab">
                                    {{ $qtyTabLabel }}
                                </a>
                            </li>
                            @endif
                            @if ($showNumberTab)
                            <li class="nav-item">
                                <a class="nav-link {{ $activeRosterTab === 'number' ? 'active' : '' }}" id="rl-number-tab" data-toggle="tab" href="#rl_number_pane" role="tab">
                                    NUMBER ROSTER
                                </a>
                            </li>
                            @endif
                            @if ($showNameTab)
                            <li class="nav-item">
                                <a class="nav-link {{ $activeRosterTab === 'name' ? 'active' : '' }}" id="rl-name-tab" data-toggle="tab" href="#rl_name_pane" role="tab">
                                    NAME ROSTER
                                </a>
                            </li>
                            @endif
                        </ul>

                        <div class="tab-content" id="rosterLogTabContent">
                            @if ($showQtyTab)
                            <div class="tab-pane fade {{ $activeRosterTab === 'qty' ? 'show active' : '' }}" id="rl_qty_pane" role="tabpanel">
                                <div class="table-responsive mb-4" style="max-width: 550px;">
                                    <table class="table table-bordered align-items-center">
                                        <thead class="bg-theme">
                                            <tr>
                                                <th scope="col" style="width: 60%;">SIZES</th>
                                                <th scope="col" class="text-right" style="width: 40%;">QUANTITY</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($sortedDetails as $detail)
                                            @php
                                            $sizeName = optional($detail->sizeDetails)->size_name ?? '-';
                                            if (in_array($detail->size_id, [17, 20, 23]) && !empty($selectedItem->extra_size)) {
                                            $sizeName = $selectedItem->extra_size;
                                            } elseif (in_array($detail->size_id, [18, 21, 24]) && !empty($selectedItem->extra_size_two)) {
                                            $sizeName = $selectedItem->extra_size_two;
                                            } elseif (in_array($detail->size_id, [19, 22, 25]) && !empty($selectedItem->extra_size_three)) {
                                            $sizeName = $selectedItem->extra_size_three;
                                            }
                                            $displayQty = ($detail->blanks !== null && $detail->blanks !== '') ? $detail->blanks : $detail->qty;
                                            @endphp
                                            <tr>
    <td><strong>{{ $sizeName }}</strong></td>
<td class="text-right roster-box-clickable"
    style="cursor:pointer"
    data-detail-id="{{ $detail->id }}"
    data-seq="{{ ($detail->blanks !== null && $detail->blanks !== '') ? 'blanks' : 'qty' }}"
    data-size="{{ e($sizeName) }}"
    data-current="{{ e($displayQty) }}"
    title="Click to view history">{{ $displayQty }}</td>
</tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th>Total</th>
                                                <th class="text-right">{{ $totalBlanksQty ?: $rosterTotalQty }}</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            @endif

                            @if ($showNumberTab)
                            <div class="tab-pane fade {{ $activeRosterTab === 'number' ? 'show active' : '' }}" id="rl_number_pane" role="tabpanel">
                                <div class="roster-legend">
                                    <span><i class="lg lg-new"></i> Updated &lt; 24h</span>
                                    <span><i class="lg lg-edited"></i> Edited earlier</span>
                                    <span><i class="lg lg-cleared"></i> Cleared</span>
                                    <span><i class="lg lg-none"></i> No changes</span>
                                </div>
                                <h5 class="mb-3">NUMBER ROSTER</h5>
                                <div class="table-responsive mb-4">
                                    <table class="table table-bordered align-items-center">
                                        <thead class="bg-theme">
                                            <tr>
                                                <th scope="col" style="min-width: 160px;">SIZES</th>
                                                <th scope="col" style="width: 80px;" class="text-center">QTY</th>
                                                <th scope="col">NUMBER SEQUENCE</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($sortedDetails as $detail)
                                            @php
                                            $sizeName = optional($detail->sizeDetails)->size_name ?? '-';
                                            if (in_array($detail->size_id, [17, 20, 23]) && !empty($selectedItem->extra_size)) {
                                            $sizeName = $selectedItem->extra_size;
                                            } elseif (in_array($detail->size_id, [18, 21, 24]) && !empty($selectedItem->extra_size_two)) {
                                            $sizeName = $selectedItem->extra_size_two;
                                            } elseif (in_array($detail->size_id, [19, 22, 25]) && !empty($selectedItem->extra_size_three)) {
                                            $sizeName = $selectedItem->extra_size_three;
                                            }
                                            @endphp
                                            <tr>
                                                <td style="white-space: nowrap;">{{ $sizeName }}</td>
                                                <td class="text-center">{{ $detail->qty ?? 0 }}</td>
                                                @php
                                                $lastIdx = -1;
                                                foreach ($sequenceArrs as $i => $s) {
                                                $v = $detail->{'numseq_' . $s} ?? null;
                                                if ($v !== null && $v !== '') { $lastIdx = $i; }
                                                }
                                                $visibleRows = array_slice($numberRows, 0, max(1, intdiv($lastIdx, 25) + 1));
                                                @endphp
                                                <td class="p-1">
                                                    <table class="roster-number-grid">
                                                        <tbody>
                                                            @foreach ($visibleRows as $row)
                                                            <tr>
                                                                @foreach ($row as $seq)
                                                                @php
                                                                $val = $detail->{'numseq_' . $seq} ?? null;
                                                                $displayVal = ($val !== null && $val !== '') ? $val : '';

                                                                $changedAt = $squareMeta[$detail->id][$seq] ?? null;
                                                                $state = '';
                                                                $tip = 'Click to view history';
                                                                if ($changedAt) {
                                                                if ($displayVal === '') { $state = 'is-cleared'; $tip = 'Cleared ' . $changedAt->diffForHumans() . ' · click for history'; }
                                                                elseif ($changedAt->gt(now()->subDay())) { $state = 'is-new'; $tip = 'Updated ' . $changedAt->diffForHumans() . ' · click for history'; }
                                                                else { $state = 'is-edited'; $tip = 'Edited ' . $changedAt->diffForHumans() . ' · click for history'; }
                                                                }
                                                                @endphp
                                                                <td>
                                                                    <div class="roster-box roster-box-clickable {{ $state }}"
                                                                        data-detail-id="{{ $detail->id }}"
                                                                        data-seq="{{ $seq }}"
                                                                        data-size="{{ e($sizeName) }}"
                                                                        data-current="{{ e($displayVal) }}"
                                                                        title="{{ $tip }}">{{ $displayVal }}</div>
                                                                </td>
                                                                @endforeach
                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th>Total</th>
                                                <th class="text-center">{{ $rosterTotalQty }}</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            @endif

                            @if ($showNameTab)
                            <div class="tab-pane fade {{ $activeRosterTab === 'name' ? 'show active' : '' }}" id="rl_name_pane" role="tabpanel">
                                <div class="table-responsive mb-4" style="max-height: 550px; overflow-y: auto;">
                                    <table class="table table-bordered align-items-center">
                                        <thead class="bg-theme">
                                            <tr>
                                                <th scope="col">SIZE NAME</th>
                                                <th scope="col">NUMBER</th>
                                                <th scope="col">PLAYER NAME</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php $hasAnyNameRows = false; @endphp
                                            @foreach ($sortedDetails as $detail)
                                            @if ($detail->qty > 0 || $detail->blanks > 0)
                                            @php
                                            $sizeName = optional($detail->sizeDetails)->size_name ?? '-';
                                            if (in_array($detail->size_id, [17, 20, 23]) && !empty($selectedItem->extra_size)) {
                                            $sizeName = $selectedItem->extra_size;
                                            } elseif (in_array($detail->size_id, [18, 21, 24]) && !empty($selectedItem->extra_size_two)) {
                                            $sizeName = $selectedItem->extra_size_two;
                                            } elseif (in_array($detail->size_id, [19, 22, 25]) && !empty($selectedItem->extra_size_three)) {
                                            $sizeName = $selectedItem->extra_size_three;
                                            }
                                            $playersBySeq = collect($detail->playerDetails ?? [])->keyBy('number_sequence');
                                            @endphp
                                            @foreach ($numseqFieldsAll as $fieldKey => $seqField)
                                            @if (isset($detail->$seqField) && $detail->$seqField !== '')
                                            @php
                                            $hasAnyNameRows = true;
                                            $seqNum = $fieldKey + 1;
                                            $playerObj = $playersBySeq->get($seqNum);
                                            @endphp
                                            <tr class="roster-box-clickable"
    style="cursor:pointer"
    data-detail-id="{{ $detail->id }}"
    data-seq="{{ str_replace('numseq_', '', $seqField) }}"
    data-size="{{ e($sizeName) }}"
    data-current="{{ e($detail->$seqField) }}"
    title="Click to view history">
    <td><strong>{{ $sizeName }}</strong></td>
    <td>{{ $detail->$seqField }}</td>
    <td>{{ $playerObj ? ($playerObj->name ?: 'Not Set') : 'Not Set' }}</td>
</tr>
                                            @endif
                                            @endforeach
                                            @endif
                                            @endforeach
                                            @unless ($hasAnyNameRows)
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">No player numbers or names found for this item.</td>
                                            </tr>
                                            @endunless
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- <h5 class="mb-3">NAME ROSTER</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered align-items-center">
                                <thead class="bg-theme">
                                    <tr>
                                        <th scope="col" style="min-width: 160px;">SIZE</th>
                                        <th scope="col" style="width: 120px;" class="text-center">PLAYER NO</th>
                                        <th scope="col">PLAYER NAME</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $hasNameRows = false; @endphp
                                    @foreach ($sortedDetails as $detail)
                                        @php
                                            $sizeName = optional($detail->sizeDetails)->size_name ?? '-';
                                            if (in_array($detail->size_id, [17, 20, 23]) && !empty($selectedItem->extra_size)) {
                                                $sizeName = $selectedItem->extra_size;
                                            } elseif (in_array($detail->size_id, [18, 21, 24]) && !empty($selectedItem->extra_size_two)) {
                                                $sizeName = $selectedItem->extra_size_two;
                                            } elseif (in_array($detail->size_id, [19, 22, 25]) && !empty($selectedItem->extra_size_three)) {
                                                $sizeName = $selectedItem->extra_size_three;
                                            }

                                            $playerDetail = $detail->playerDetails ?? null;
                                        @endphp

                                        @if ($selectedItem->individual_no == 0 && $selectedItem->individual_name == 1)
                                            @php
                                                $blankNames = [];
                                                if ($playerDetail && !empty($playerDetail->blank_player_names)) {
                                                    $decoded = json_decode($playerDetail->blank_player_names, true);
                                                    if (is_array($decoded)) {
                                                        $blankNames = $decoded;
                                                    }
                                                }
                                            @endphp
                                            @foreach ($blankNames as $blankName)
                                                @php $hasNameRows = true; @endphp
                                                <tr>
                                                    <td>{{ $sizeName }}</td>
                                                    <td class="text-center">-</td>
                                                    <td>{{ $blankName }}</td>
                                                </tr>
                                            @endforeach
                                        @else
                                            @foreach ($sequenceArrs as $seq)
                                                @php
                                                    $numVal = $detail->{'numseq_' . $seq} ?? null;
                                                    $nameVal = $playerDetail ? ($playerDetail->{'player_' . $seq} ?? null) : null;
                                                @endphp
                                                @if (($numVal !== null && $numVal !== '') || ($nameVal !== null && $nameVal !== ''))
                                                    @php $hasNameRows = true; @endphp
                                                    <tr>
                                                        <td>{{ $sizeName }}</td>
                                                        <td class="text-center">{{ ($numVal !== null && $numVal !== '') ? $numVal : '-' }}</td>
                                                        <td>{{ ($nameVal !== null && $nameVal !== '') ? $nameVal : '-' }}</td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        @endif
                                    @endforeach

                                    @if (!$hasNameRows)
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">No name/number roster entries found.</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div> -->
                        @endif
                    </div>
                </div>
            </div>

            {{-- Number square history modal --}}
            <div class="modal fade" id="rosterSquareHistoryModal" tabindex="-1" role="dialog" aria-labelledby="rosterSquareHistoryModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="rosterSquareHistoryModalLabel">Number History</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body" id="rosterSquareHistoryBody">
                            <div class="text-muted">Loading...</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif
</div>

<script>
    $(document).ready(function() {
        $(".se-pre-con").fadeOut();

        $('#order_id').select2({
            placeholder: 'Search by Order ID / Order No',
            allowClear: true,
            // tags: true,
            width: '100%'
        });

        if ($('#roster_log_items_table').length) {
            $('#roster_log_items_table').DataTable({
                "order": [],
                "searching": false,
                "paging": false,
                "info": false,
                "lengthChange": false
            });
        }

        $(document).on('click', '.roster-box-clickable', function() {
            var detailId = $(this).data('detail-id');
            var seq = $(this).data('seq');
            var sizeName = $(this).data('size') || '';
            var currentVal = $(this).data('current');

            if (currentVal === undefined || currentVal === null) {
                currentVal = '';
            }

            var url = "{{ url('roster_log/get_detail') }}/" + detailId + "/square" +
                "?seq=" + encodeURIComponent(seq) +
                "&size=" + encodeURIComponent(sizeName) +
                "&current=" + encodeURIComponent(currentVal);

            // $('#rosterSquareHistoryModalLabel').text('Number History' + (sizeName ? ' - ' + sizeName : ''));
            var itemName = @json($selectedItemName ?? '');
            $('#rosterSquareHistoryModalLabel').text('Number History' + (itemName ? ' - ' + itemName : ''));
            $('#rosterSquareHistoryBody').html('<div class="text-muted">Loading...</div>');
            $('#rosterSquareHistoryModal').modal('show');

            $.get(url)
                .done(function(html) {
                    $('#rosterSquareHistoryBody').html(html);
                })
                .fail(function(xhr) {
                    var msg = 'Unable to load history.';
                    if (xhr && xhr.responseText) {
                        msg = xhr.responseText;
                    }
                    $('#rosterSquareHistoryBody').html('<div class="text-danger">' + msg + '</div>');
                });
        });
    });
</script>

@endsection