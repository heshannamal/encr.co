{{-- Shared, locally scoped styles for all Encore Cloud dialogs. --}}
<style>
    .encore-storage-modal {
        --cloud-primary: #5144df;
        --cloud-border: #dfe4ef;
        --cloud-ink: #151b2b;
        --cloud-muted: #667087;
        --media-primary: #5144df;
        --media-border: #dfe4ef;
        color: var(--cloud-ink);
    }
    .encore-storage-modal .modal-dialog {
        width: calc(100% - 2rem);
        max-width: 520px;
        margin: 1rem auto;
    }
    .encore-storage-modal .modal-dialog-centered {
        display: flex;
        align-items: center;
        min-height: calc(100% - 2rem);
    }
    .encore-storage-modal .modal-dialog-centered::before { display: none; }
    .encore-storage-modal .modal-content {
        display: flex;
        flex-direction: column;
        width: 100%;
        max-height: calc(100vh - 2rem);
        max-height: calc(100dvh - 2rem);
        min-width: 0;
        margin: 0;
        padding: 0;
        border: 1px solid #e2e6f0;
        border-radius: 16px;
        background: #fff;
        color: var(--cloud-ink);
        box-shadow: 0 18px 50px rgba(21, 27, 43, .2);
        overflow: hidden;
    }
    .encore-storage-modal .modal-header,
    .encore-storage-modal .modal-footer {
        display: flex;
        align-items: center;
        flex: 0 0 auto;
        position: static;
        gap: .65rem;
        padding: 1rem 1.25rem;
        margin: 0;
        background: #fff;
        border-color: #e6eaf1;
    }
    .encore-storage-modal .modal-header { justify-content: space-between; border-bottom: 1px solid #e6eaf1; }
    .encore-storage-modal .modal-title {
        margin: 0;
        min-width: 0;
        overflow-wrap: anywhere;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.4;
        color: var(--cloud-ink);
    }
    .encore-storage-modal .modal-header .close {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 32px;
        position: static;
        width: 32px;
        height: 32px;
        padding: 0;
        margin: 0;
        color: #64748b;
        background: #f4f6fa;
        border: 0;
        border-radius: 8px;
        opacity: 1;
        font-size: 1.35rem;
        line-height: 1;
        cursor: pointer;
    }
    .encore-storage-modal .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        min-width: 0;
        padding: 1.25rem !important;
        overflow-y: auto;
        overflow-wrap: anywhere;
        overscroll-behavior: contain;
        font-size: .85rem;
    }
    .encore-storage-modal .cloud-field,
    .encore-storage-modal .storage-field,
    .encore-storage-modal .form-group { margin-bottom: 1rem; min-width: 0; }
    .encore-storage-modal .modal-body label:not(.media-check):not(.storage-check) {
        display: block;
        margin-bottom: .45rem;
        color: #536078;
        font-size: .78rem;
        font-weight: 700;
    }
    .encore-storage-modal .modal-body input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    .encore-storage-modal .modal-body select,
    .encore-storage-modal .modal-body textarea {
        box-sizing: border-box;
        display: block;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        min-height: 42px;
        height: auto;
        padding: .6rem .75rem;
        margin: 0;
        border: 1px solid var(--cloud-border);
        border-radius: 9px;
        background: #fafbfe;
        color: #293246;
        font-size: .85rem;
        line-height: 1.4;
        box-shadow: none;
    }
    .encore-storage-modal .modal-body select {
        appearance: auto;
        -webkit-appearance: auto;
        padding-right: .75rem;
        background-image: none;
    }
    .encore-storage-modal .modal-body input:focus,
    .encore-storage-modal .modal-body select:focus,
    .encore-storage-modal .modal-body textarea:focus {
        outline: 2px solid #bcb5fb;
        outline-offset: 1px;
        border-color: var(--cloud-primary);
    }
    .encore-storage-modal .modal-body input[type="checkbox"] {
        flex: 0 0 auto;
        width: 16px;
        height: 16px;
        margin: 0;
        accent-color: var(--cloud-primary);
    }
    .encore-storage-modal .modal-body input[readonly] { background: #eef1f6; }
    .encore-storage-modal .modal-footer {
        justify-content: flex-end;
        flex-wrap: wrap;
        border-top: 1px solid #e6eaf1;
    }
    .encore-storage-modal .modal-footer button,
    .encore-storage-modal .modal-body button.cloud-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        position: static;
        min-height: 42px;
        min-width: 94px;
        max-width: 100%;
        padding: .55rem .9rem;
        margin: 0;
        border: 1px solid #d4dbea;
        border-radius: 9px;
        background: #f8f9fc;
        color: #48546a;
        font-size: .82rem;
        font-weight: 700;
        line-height: 1.3;
        text-align: center;
        white-space: normal;
        text-transform: none;
        box-shadow: none;
        cursor: pointer;
    }
    .encore-storage-modal .modal-footer button[type="submit"] {
        background: #5144df;
        color: #fff;
        border-color: #5144df;
    }
    .encore-storage-modal .modal-footer button[type="submit"]:hover:not(:disabled) {
        background: #4338ca;
        border-color: #4338ca;
        color: #fff;
    }
    .encore-storage-modal .modal-footer button:disabled { opacity: .5; cursor: not-allowed; }
    @media (max-width: 575.98px) {
        .encore-storage-modal .modal-dialog { width: calc(100% - 1rem); margin: .5rem auto; }
        .encore-storage-modal .modal-dialog-centered { min-height: calc(100% - 1rem); }
        .encore-storage-modal .modal-content { max-height: calc(100vh - 1rem); max-height: calc(100dvh - 1rem); }
        .encore-storage-modal .modal-header,
        .encore-storage-modal .modal-body,
        .encore-storage-modal .modal-footer { padding: .85rem !important; }
        .encore-storage-modal .modal-footer button { flex: 1 1 110px; }
        .encore-storage-modal .storage-form-grid { grid-template-columns: minmax(0, 1fr); }
    }
</style>
