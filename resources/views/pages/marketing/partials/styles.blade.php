<style>
    :root{
        --mc-bg:#f7f7f7;
        --mc-surface:#ffffff;
        --mc-border:#e7e9ec;
        --mc-border-2:#dfe3e8;
        --mc-text:#111111;
        --mc-muted:#858b92;
        --mc-muted-2:#a1a7ad;
        --mc-head:#7c7c7c;
        --mc-teal:#43d5bd;
        --mc-teal-hover:#27c6ad;
        --mc-green:#5fa94a;
        --mc-green-bg:#e5f4df;
        --mc-red:#ff4d3d;
        --mc-red-bg:#ffe8e3;
        --mc-blue:#0f5dbb;
        --mc-blue-bg:#eaf3ff;
        --mc-orange:#ff7043;
        --mc-orange-bg:#fff0e9;
    }

    .mc-page{
        min-height:calc(100vh - 120px);
        background:var(--mc-bg);
        color:var(--mc-text);
        font-size:11px;
        padding:18px 16px 34px;
    }

    .mc-page-wide{padding-left:12px;padding-right:12px;padding-bottom:5rem}
    .mc-topline{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
    .mc-intro{font-size:10px;color:#707070}
    .mc-actions,.mc-toolbar-left,.mc-toolbar-right{display:flex;align-items:center;gap:8px;flex-wrap:wrap}

    .mc-panel,.mc-card{
        background:#fff;
        border:1px solid var(--mc-border);
        border-radius:2px;
        margin-bottom:14px;
        box-shadow:none;
    }
    .mc-panel-head,.mc-card-head,.mc-section-bar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        padding:11px 12px;
        border-bottom:1px solid #eceef0;
    }
    .mc-panel-body,.mc-card-body{padding:12px}
    .mc-panel-title,.mc-section-title{font-size:15px;font-weight:700;color:#111;margin:0;line-height:1.1}
    .mc-panel-sub,.mc-section-sub{font-size:9px;color:#8c8c8c;margin-top:3px}

    .mc-toolbar{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        flex-wrap:wrap;
        padding:10px 11px;
        background:#fff;
        border:1px solid #f0f0f0;
        margin-bottom:10px;
    }
    .mc-toolbar-flat{border-left:0;border-right:0;border-top:0;margin:0}
    .mc-search{position:relative;min-width:310px}
    .mc-search i{position:absolute;left:9px;top:9px;color:#b2b6bb;font-size:11px;z-index:2}
    .mc-search input{padding-left:28px!important}

    .mc-control,.mc-page .form-control{
        height:30px;
        border:1px solid #dfe3e8;
        border-radius:0;
        background:#fff;
        color:#333;
        font-size:10px;
        box-shadow:none!important;
    }
    .mc-page select.form-control{padding-right:25px}
    textarea.mc-control,.mc-page textarea.form-control{height:auto;min-height:72px;resize:vertical}
    .mc-label{display:block;font-size:9px;color:#2f2f2f;font-weight:500;margin-bottom:5px}
    .mc-help{font-size:8.5px;color:#9299a1;line-height:1.4}
    .mc-code{font-family:Consolas,Monaco,monospace;font-size:10px}

    .mc-btn{
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:5px;
        min-height:27px;
        padding:5px 10px;
        font-size:8.5px;
        font-weight:700;
        text-transform:uppercase;
        letter-spacing:.015em;
        border-radius:4px;
        line-height:1;
        box-shadow:none!important;
    }
    .mc-btn-primary{background:var(--mc-teal);border:1px solid var(--mc-teal);color:#fff!important;box-shadow:0 2px 5px rgba(67,213,189,.28)!important}
    .mc-btn-primary:hover{background:var(--mc-teal-hover);border-color:var(--mc-teal-hover);color:#fff!important}
    .mc-btn-light{background:#fff;border:1px solid #dcdfe3;color:#71777e!important}
    .mc-btn-light:hover{background:#f8f8f8;color:#333!important}
    .mc-btn-danger{background:#fff;border:1px solid transparent;color:#e31e24!important}
    .mc-btn-danger:hover{background:#fff2f2;border-color:#ffd6d6}
    .mc-btn-dark{background:#222;border:1px solid #222;color:#fff!important}
    .mc-btn:disabled{opacity:.45;cursor:not-allowed}

    .mc-table{width:100%;margin:0;background:#fff;font-size:10px}
    .mc-table thead{background:#7d7d7d;color:#fff}
    .mc-table th{
        border:0!important;
        padding:10px 10px!important;
        vertical-align:middle!important;
        font-size:8.5px;
        font-weight:700;
        text-transform:uppercase;
        letter-spacing:.02em;
        white-space:nowrap;
    }
    .mc-table td{
        border-top:1px solid #e9ebed!important;
        padding:10px 10px!important;
        vertical-align:middle!important;
        color:#111;
    }
    .mc-table tbody tr:hover{background:#fcfcfc}
    .mc-table .mc-link{font-weight:700;color:#111!important;text-decoration:none}
    .mc-table .mc-link:hover{text-decoration:underline}

    .mc-badge{
        display:inline-flex;
        align-items:center;
        gap:4px;
        padding:3px 7px;
        border-radius:14px;
        font-size:12px;
        font-weight:500;
        white-space:nowrap;
        text-transform:none;
    }
    .mc-badge.success,.mc-badge.sent,.mc-badge.subscribed{background:var(--mc-green-bg);color:var(--mc-green)}
    .mc-badge.warning,.mc-badge.pending,.mc-badge.schedule,.mc-badge.scheduled{background:#fff5d9;color:#a27100}
    .mc-badge.danger,.mc-badge.unsubscribed,.mc-badge.cleaned,.mc-badge.failed{background:var(--mc-red-bg);color:#ff4b38}
    .mc-badge.static{background:#ddebff;color:#3375bd}
    .mc-badge.neutral,.mc-badge.save,.mc-badge.paused,.mc-badge.transactional{background:#f2f3f4;color:#73777c}

    .mc-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
    .mc-kpi{
        min-height:55px;
        background:#fff;
        border:1px solid #f1f2f3;
        border-radius:4px;
        display:flex;
        align-items:center;
        gap:10px;
        padding:9px 11px;
    }
    .mc-kpi-icon{
        width:32px;height:32px;border-radius:4px;display:flex;align-items:center;justify-content:center;
        flex:0 0 32px;font-size:17px;
    }
    .mc-kpi-icon.gray{background:#eef2f6;color:#637185}
    .mc-kpi-icon.green{background:#eef8ea;color:#5dad48}
    .mc-kpi-icon.blue{background:#eaf2fd;color:#0c58b1}
    .mc-kpi-icon.orange{background:#fff0e9;color:#ff7043}
    .mc-kpi-label{font-size:9px;color:#787878;margin-bottom:2px}
    .mc-kpi-value{font-size:18px;font-weight:700;line-height:1;color:#111}
    .mc-kpi-foot{font-size:8px;color:#969696;margin-top:4px}

    .mc-dashboard-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px}
    .mc-dashboard-card{background:#fff;border:1px solid #f0f0f0;border-radius:4px;overflow:hidden}
    .mc-dashboard-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;padding:10px 11px}
    .mc-dashboard-card-title{font-size:14px;font-weight:700;line-height:1.1}
    .mc-dashboard-card-sub{font-size:9px;color:#858585;margin-top:2px}
    .mc-view-all{font-size:8px;font-weight:700;color:#555!important;text-decoration:none;text-transform:uppercase;white-space:nowrap}
    .mc-view-all:hover{text-decoration:underline}

    .mc-connect{
        border:1px solid #9be8db;
        background:#f7fffd;
        min-height:64px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        padding:10px 12px;
        margin-bottom:14px;
    }
    .mc-connect-brand{display:flex;align-items:center;gap:12px}
    .mc-connect-logo{display:flex;align-items:center;gap:7px;font-size:14px;font-weight:700;padding-right:15px;border-right:1px solid #edf3f1}
    .mc-connect-logo i{font-size:25px;color:#111}
    .mc-connect-state{font-size:9px;color:#7c8793}
    .mc-connect-state strong{color:#45a53b;font-size:9px}

    .mc-check{width:12px;height:12px;accent-color:var(--mc-teal);cursor:pointer}
    .mc-selected{display:none;align-items:center;gap:8px}
    .mc-selected.show{display:flex}
    .mc-selected-pill{background:#e6f5df;color:#589642;border-radius:18px;padding:5px 9px;font-size:8.5px;font-weight:600}

    .mc-pagination-row{display:flex;align-items:center;justify-content:space-between;padding:9px 10px;color:#9a9a9a;font-size:8.5px;border-top:1px solid #ededed;background:#fff}
    .mc-page .pagination{margin:0;display:flex;gap:3px}
    .mc-page .page-item .page-link{min-width:26px;height:26px;padding:0 7px;display:flex;align-items:center;justify-content:center;border:1px solid transparent!important;border-radius:0!important;color:#8a8a8a;font-size:8.5px;background:transparent;box-shadow:none!important}
    .mc-page .page-item.active .page-link{background:#fff!important;border-color:#d4d6d8!important;color:#111!important}
    .mc-page .page-item.disabled .page-link{opacity:.4;background:transparent!important}

    .mc-tabs{display:flex;gap:26px;border-bottom:1px solid #dedede;margin:0 0 14px}
    .mc-tabs .nav-link{padding:9px 0!important;border:0!important;border-bottom:2px solid transparent!important;border-radius:0!important;background:transparent!important;color:#696969!important;font-size:9px;font-weight:500;text-transform:uppercase}
    .mc-tabs .nav-link.active{color:#111!important;border-bottom-color:#111!important;font-weight:700}

    .mc-customer-hero{display:flex;align-items:center;justify-content:center;gap:9px;margin-bottom:13px}
    .mc-customer-email{font-size:20px;font-weight:700;line-height:1}
    .mc-profile-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:14px}
    .mc-profile-stat{background:#fff;border:1px solid #f0f0f0;border-radius:4px;padding:9px 11px;display:flex;align-items:center;gap:10px;min-height:54px}
    .mc-profile-stat .mc-kpi-icon{width:30px;height:30px;flex-basis:30px}

    .mc-field-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px 10px}
    .mc-field-grid-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 10px}
    .mc-field-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px 10px}
    .mc-form-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px 10px}
    .mc-form-row-2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 10px}
    .mc-footer-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:18px}

    .mc-segment-tag-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .mc-segment-current{border:1px solid #e3e7ec;background:#fbfcfd;padding:11px}
    .mc-segment-current-label{font-size:8px;color:#7e8790;text-transform:uppercase;margin-bottom:6px}
    .mc-segment-current-main{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .mc-tag{display:inline-flex;align-items:center;gap:4px;background:#f4f4f4;color:#777;border-radius:16px;padding:5px 10px;font-size:8.5px;margin:0 5px 5px 0}

    .mc-note{background:#f7f7f7;border:1px solid #ececec;padding:9px 10px;font-size:9px}
    .mc-note-list{display:flex;flex-direction:column;gap:8px}
    .mc-note-row{background:#f7f7f7;padding:9px 10px;position:relative}
    .mc-note-title{font-size:11px;font-weight:700;margin-bottom:3px}
    .mc-note-date{position:absolute;right:10px;top:9px;font-size:8px;color:#999}
    .mc-note-text{font-size:9.5px;line-height:1.45;padding-right:80px}

    .mc-empty{padding:30px 12px;text-align:center;color:#aaa;font-size:9px}
    .mc-empty-illustration{font-size:42px;color:#dedede;margin-bottom:10px}
    .mc-divider{height:1px;background:#ededed;margin:14px 0}
    .mc-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    .mc-grid-3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .mc-stat-line{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #eee}
    .mc-stat-line:last-child{border-bottom:0}
    .mc-link{font-weight:700;color:#111!important;text-decoration:none}
    .mc-link:hover{text-decoration:underline}

    .mc-template-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
    .mc-template-card{background:#fff;border:1px solid #e6e6e6;padding:12px}
    .mc-template-thumb{height:120px;background:#f1f1f1;border:1px solid #ededed;display:flex;align-items:center;justify-content:center;overflow:hidden;margin-bottom:9px}
    .mc-template-thumb img{width:100%;height:100%;object-fit:cover}
    .mc-template-name{font-size:11px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

    .mc-action-strip{display:none;align-items:center;gap:8px;flex-wrap:wrap;padding:8px 10px;background:#f9fbfa;border-bottom:1px solid #e7eceb}
    .mc-action-strip.show{display:flex}
    .mc-danger-box{border:1px solid #ffd3d3;background:#fffafa;padding:12px}
    .mc-activity-type{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#eef2f6;color:#64748b}
    .mc-api-ok{color:#15803d;font-weight:700}.mc-api-error{color:#b91c1c;font-weight:700}

    .mc-modal .modal-content{border:0;border-radius:2px;box-shadow:0 18px 55px rgba(0,0,0,.18)}
    .mc-modal .modal-header{padding:11px 13px;border-bottom:1px solid #ececec}
    .mc-modal .modal-title{font-size:14px;font-weight:700}
    .mc-modal .modal-body{padding:13px}
    .mc-modal .modal-footer{padding:9px 13px;border-top:1px solid #ececec;background:#fafafa}

    .mc-bottom-actions{position:fixed;right:18px;bottom:12px;display:flex;justify-content:flex-end;gap:10px;padding:8px;z-index:105;background:rgba(247,247,247,.92);border-radius:4px}
    .mc-bottom-actions .mc-btn{min-width:118px}


    .mc-simple-pagination{display:flex;align-items:center;gap:4px}
    .mc-page-link{min-width:27px;height:27px;padding:0 7px;border:1px solid #dfe3e7;background:#fff;color:#555!important;display:inline-flex;align-items:center;justify-content:center;font-size:9px;text-decoration:none!important}
    .mc-page-link.active{border-color:#bfc5ca;background:#f5f6f7;color:#111!important;font-weight:700}
    .mc-page-link.disabled{opacity:.35;cursor:not-allowed}

    .mc-campaign-layout{display:grid;grid-template-columns:minmax(0,2fr) minmax(290px,.9fr);gap:14px;align-items:start}
    .mc-campaign-main,.mc-campaign-side{min-width:0}
    .mc-campaign-content-grid textarea{resize:vertical;min-height:410px}
    .mc-checklist-list{padding-top:4px;padding-bottom:4px}
    .mc-checklist-item{display:grid;grid-template-columns:18px 1fr;gap:7px;padding:8px 0;border-bottom:1px solid #eceff2}
    .mc-checklist-item:last-child{border-bottom:0}
    .mc-checklist-item strong{font-size:10px;color:#111}
    .mc-checklist-icon{padding-top:1px;font-size:11px}.mc-checklist-icon.ok{color:#21a144}.mc-checklist-icon.warn{color:#e67e22}
    .mc-report-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
    .mc-report-stat{background:#f6f7f8;padding:10px;min-height:58px}.mc-report-stat strong{display:block;font-size:13px;color:#111}.mc-report-stat span{display:block;font-size:8px;color:#8d96a0;margin-top:3px}
    .mc-campaign-actions-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:14px}
    .mc-lifecycle-grid{display:grid;grid-template-columns:1fr 1fr;gap:7px 10px}
    .mc-lifecycle-grid form{margin:0}
    .mc-lifecycle-action{border:0;background:transparent;padding:3px 0;font-size:9px;color:#222;text-align:left;width:100%;cursor:pointer}
    .mc-lifecycle-action:hover{color:var(--mc-teal)}

    @media(max-width:1050px){
        .mc-dashboard-grid,.mc-segment-tag-grid,.mc-campaign-layout{grid-template-columns:1fr}
        .mc-kpis,.mc-profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .mc-campaign-actions-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .mc-field-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        .mc-template-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    }
    @media(max-width:700px){
        .mc-page{padding:12px}
        .mc-toolbar{flex-direction:column;align-items:stretch}
        .mc-toolbar-left,.mc-toolbar-right{width:100%}
        .mc-search{width:100%;min-width:0}
        .mc-kpis,.mc-profile-grid,.mc-field-grid,.mc-field-grid-2,.mc-field-grid-3,.mc-form-row,.mc-form-row-2,.mc-grid-2,.mc-grid-3,.mc-template-grid,.mc-campaign-actions-grid,.mc-report-grid{grid-template-columns:1fr}
        .mc-customer-email{font-size:17px}
        .mc-bottom-actions{position:static;background:transparent;padding:8px 0}
    }
    .bg-box.container-fluid.fix-nav.header-layout{margin-bottom:.0!important}
    .mc-compact-pagination{display:flex;align-items:center;gap:4px;flex-wrap:wrap}
    .mc-compact-pagination a,.mc-compact-pagination span{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 8px;border:1px solid #e1e5ea;background:#fff;color:#667085;text-decoration:none!important;font-size:10px;border-radius:2px}
    .mc-compact-pagination a:hover{border-color:var(--mc-teal);background:#f7fffd;color:#222}
    .mc-compact-pagination .active{background:var(--mc-teal);border-color:var(--mc-teal);color:#fff;font-weight:700}
    .mc-compact-pagination .disabled{background:#fafafa;color:#c2c7cd}
    .mc-compact-pagination .dots{border-color:transparent;background:transparent;min-width:22px;padding:0}
    .mc-sync-targets{display:flex;align-items:flex-end;gap:8px;flex-wrap:wrap}
    .mc-sync-targets .mc-target{min-width:190px}
    .mc-template-preview-frame{width:100%;height:calc(100vh - 190px);min-height:620px;border:1px solid #e6e9ed;background:#fff}
    .mc-view-tabs{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
    .mc-view-tab{border:1px solid #dfe4e8;background:#fff;color:#555;font-size:10px;font-weight:700;padding:6px 12px;border-radius:2px;cursor:pointer}
    .mc-view-tab.active{background:var(--mc-teal);border-color:var(--mc-teal);color:#fff}
    .mc-content-view{display:none}
    .mc-content-view.active{display:block}
    .mc-code-view{max-height:650px;overflow:auto;white-space:pre-wrap;word-break:break-word;background:#f8f9fa;border:1px solid #e5e7eb;padding:12px;font:11px/1.5 Consolas,Monaco,monospace}
</style>
