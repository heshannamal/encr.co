<?php

use App\Http\Controllers\MarketingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    /* Local subscribers */
    Route::get('subscribers', [MarketingController::class, 'subscribers'])
        ->name('subscribers');
    Route::get('subscribers/{subscriberId}/details', [MarketingController::class, 'subscriberDetails'])
        ->name('subscribers.details');
    Route::put('subscribers/{subscriberId}', [MarketingController::class, 'subscriberUpdate'])
        ->name('subscribers.update');
    Route::post('subscribers/sync-selected', [MarketingController::class, 'syncSelectedSubscribers'])
        ->name('subscribers.sync-selected');
    Route::post('subscribers/{subscriberId}/sync', [MarketingController::class, 'syncSubscriber'])
        ->name('subscribers.sync-one');

    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::get('dashboard', [MarketingController::class, 'dashboard'])
            ->name('dashboard');

        /* System contacts from the Encore Contact model */
        Route::get('system-contacts', [MarketingController::class, 'systemContacts'])
            ->name('system-contacts.index');
        Route::post('system-contacts/sync-selected', [MarketingController::class, 'syncSelectedSystemContacts'])
            ->name('system-contacts.sync-selected');
        Route::get('store-contacts', [MarketingController::class, 'storeContacts'])
            ->name('store-contacts.index');

        Route::post('store-contacts/sync-selected', [MarketingController::class, 'syncSelectedStoreContacts'])
            ->name('store-contacts.sync-selected');

        /* Synced / Mailchimp contacts */
        Route::get('contacts', [MarketingController::class, 'contacts'])
            ->name('contacts.index');
        Route::post('contacts/move-selected', [MarketingController::class, 'moveSelectedContacts'])
            ->name('contacts.move-selected');
        Route::get('contacts/{subscriberHash}/edit', [MarketingController::class, 'contactEdit'])
            ->name('contacts.edit');
        Route::get('contacts/{subscriberHash}/details', [MarketingController::class, 'contactDetails'])
            ->name('contacts.details');
        Route::post('contacts', [MarketingController::class, 'contactStore'])
            ->name('contacts.store');
        Route::put('contacts/{subscriberHash}', [MarketingController::class, 'contactUpdate'])
            ->name('contacts.update');
        Route::post('contacts/{subscriberHash}/tags', [MarketingController::class, 'contactTags'])
            ->name('contacts.tags');
        Route::post('contacts/{subscriberHash}/segments', [MarketingController::class, 'contactSegments'])
            ->name('contacts.segments');
        Route::post('contacts/{subscriberHash}/move', [MarketingController::class, 'contactMove'])
            ->name('contacts.move');
        Route::post('contacts/{subscriberHash}/notes', [MarketingController::class, 'contactNoteStore'])
            ->name('contacts.notes.store');
        Route::put('contacts/{subscriberHash}/notes/{noteId}', [MarketingController::class, 'contactNoteUpdate'])
            ->name('contacts.notes.update');
        Route::delete('contacts/{subscriberHash}/notes/{noteId}', [MarketingController::class, 'contactNoteDestroy'])
            ->name('contacts.notes.destroy');
        Route::post('contacts/{subscriberHash}/events', [MarketingController::class, 'contactEventStore'])
            ->name('contacts.events.store');
        Route::delete('contacts/{subscriberHash}/archive', [MarketingController::class, 'contactArchive'])
            ->name('contacts.archive');
        Route::post('contacts/{subscriberHash}/delete-permanent', [MarketingController::class, 'contactPermanentDelete'])
            ->name('contacts.delete-permanent');

        /* Audiences / segments */
        Route::get('audiences', [MarketingController::class, 'audiences'])
            ->name('audiences.index');
        Route::get('audiences/create',[MarketingController::class, 'audienceCreate'])
            ->name('audiences.create');
        Route::post('audiences', [MarketingController::class, 'audienceStore'])
            ->name('audiences.store');
        Route::get('audiences/{listId}/segments/options', [MarketingController::class, 'audienceSegmentOptions'])
            ->name('audiences.segments.options');
        Route::get('segments/create', [MarketingController::class, 'segmentCreate'])
            ->name('segments.create');
        Route::post('segments', [MarketingController::class, 'segmentStore'])
            ->name('segments.store');
        Route::get('audiences/{listId}/segments/{segmentId}/edit', [MarketingController::class, 'segmentEdit'])
            ->name('segments.edit');
        Route::get('audiences/{listId}/segments/{segmentId}/details', [MarketingController::class, 'segmentDetails'])
            ->name('segments.details');
        Route::patch('audiences/{listId}/segments/{segmentId}', [MarketingController::class, 'segmentUpdate'])
            ->name('segments.update');
        Route::post('audiences/{listId}/segments/{segmentId}/members', [MarketingController::class, 'segmentAddMember'])
            ->name('segments.members.add');
        Route::post('audiences/{listId}/segments/{segmentId}/members/remove', [MarketingController::class, 'segmentRemoveMembers'])
            ->name('segments.members.remove');
        Route::post('audiences/{listId}/segments/{segmentId}/copy-transfer', [MarketingController::class, 'segmentCopyTransfer'])
            ->name('segments.copy-transfer');
        Route::post('audiences/{listId}/segments/{segmentId}/duplicate', [MarketingController::class, 'segmentDuplicate'])
            ->name('segments.duplicate');
        Route::delete('audiences/{listId}/segments/{segmentId}', [MarketingController::class, 'segmentDestroy'])
            ->name('segments.destroy');

        /* Templates */
        Route::get('templates', [MarketingController::class, 'templates'])
            ->name('templates.index');
        Route::get('templates/{templateId}/details', [MarketingController::class, 'templateDetails'])
            ->name('templates.details');
        Route::get('templates/{templateId}/view', [MarketingController::class, 'templateView'])
            ->name('templates.view');
        Route::post('templates', [MarketingController::class, 'templateStore'])
            ->name('templates.store');
        Route::post('templates/import-link', [MarketingController::class, 'templateImportFromLink'])
            ->name('templates.import-link');
        Route::post('templates/import-link/finalize', [MarketingController::class, 'templateImportFromLinkFinalize'])
            ->name('templates.import-link.finalize');
        Route::post('templates/bulk-move', [MarketingController::class, 'templateBulkMove'])
            ->name('templates.bulk-move');
        Route::post('templates/bulk-copy', [MarketingController::class, 'templateBulkCopy'])
            ->name('templates.bulk-copy');
        Route::patch('templates/{templateId}', [MarketingController::class, 'templateUpdate'])
            ->name('templates.update');
        Route::delete('templates/{templateId}', [MarketingController::class, 'templateDestroy'])
            ->name('templates.destroy');
        Route::post('template-folders', [MarketingController::class, 'templateFolderStore'])
            ->name('template-folders.store');
        Route::patch('template-folders/{folderId}', [MarketingController::class, 'templateFolderUpdate'])
            ->name('template-folders.update');
        Route::delete('template-folders/{folderId}', [MarketingController::class, 'templateFolderDestroy'])
            ->name('template-folders.destroy');

        /* Campaigns */
        Route::get('campaigns', [MarketingController::class, 'campaigns'])
            ->name('campaigns.index');
        Route::get('campaigns/{campaignId}/edit', [MarketingController::class, 'campaignEdit'])
            ->name('campaigns.edit');
        Route::get('campaigns/{campaignId}/details', [MarketingController::class, 'campaignDetails'])
            ->name('campaigns.details');
        Route::post('campaigns', [MarketingController::class, 'campaignStore'])
            ->name('campaigns.store');
        Route::patch('campaigns/{campaignId}', [MarketingController::class, 'campaignUpdate'])
            ->name('campaigns.update');
        Route::put('campaigns/{campaignId}/content', [MarketingController::class, 'campaignContentUpdate'])
            ->name('campaigns.content.update');
        Route::post('campaigns/{campaignId}/schedule', [MarketingController::class, 'campaignSchedule'])
            ->name('campaigns.schedule');
        Route::post('campaigns/{campaignId}/unschedule', [MarketingController::class, 'campaignUnschedule'])
            ->name('campaigns.unschedule');
        Route::post('campaigns/{campaignId}/send', [MarketingController::class, 'campaignSend'])
            ->name('campaigns.send');
        Route::post('campaigns/{campaignId}/test', [MarketingController::class, 'campaignTest'])
            ->name('campaigns.test');
        Route::post('campaigns/{campaignId}/replicate', [MarketingController::class, 'campaignReplicate'])
            ->name('campaigns.replicate');
        Route::post('campaigns/{campaignId}/resend', [MarketingController::class, 'campaignResend'])
            ->name('campaigns.resend');
        Route::post('campaigns/{campaignId}/cancel', [MarketingController::class, 'campaignCancel'])
            ->name('campaigns.cancel');
        Route::post('campaigns/{campaignId}/pause', [MarketingController::class, 'campaignPause'])
            ->name('campaigns.pause');
        Route::post('campaigns/{campaignId}/resume', [MarketingController::class, 'campaignResume'])
            ->name('campaigns.resume');
        Route::delete('campaigns/{campaignId}', [MarketingController::class, 'campaignDestroy'])
            ->name('campaigns.destroy');

        /* Safe GET-only Mailchimp API diagnostics */
        Route::get('api-test', [MarketingController::class, 'apiDiagnostics'])
            ->name('api-test');
        Route::get('store-contacts/update-sync-status',[MarketingController::class, 'updateStoreCustomerSyncStatus'])->name('store-contacts.update-sync-status');
    });
});
