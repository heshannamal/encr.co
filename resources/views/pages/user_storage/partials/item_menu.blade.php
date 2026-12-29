@php
    $menuIsImage = !$item->is_directory && strpos((string) $item->mime_type, 'image/') === 0;
    $menuIsPdf = !$item->is_directory && (
        strtolower((string) $item->mime_type) === 'application/pdf'
        || strtolower((string) $item->extension) === 'pdf'
    );
@endphp
<div class="dropdown cloud-item-dropdown">
    <button type="button" class="cloud-menu-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="{{ __('Actions') }}">
        <i class="fas fa-ellipsis-v"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-right">
        @if ($section === 'trash')
            <form class="cloud-action-form" method="POST" action="{{ route('user-storage.items.restore', $item) }}">
                @csrf
                <button class="cloud-action" type="submit"><i class="fas fa-trash-restore"></i>{{ __('Restore') }}</button>
            </form>
            <form class="cloud-action-form" method="POST" action="{{ route('user-storage.items.destroy', $item) }}" onsubmit="return confirm('{{ __('Permanently delete this item?') }}')">
                @csrf @method('DELETE')
                <button class="cloud-action danger" type="submit"><i class="fas fa-times"></i>{{ __('Delete permanently') }}</button>
            </form>
        @else
            @if (!$item->is_directory)
                @if ($menuIsImage || $menuIsPdf)
                    <button
                        class="cloud-action cloud-preview-trigger"
                        type="button"
                        data-preview-url="{{ route('user-storage.preview', $item) }}"
                        data-download-url="{{ $downloadableItemIds->contains($item->id) ? route('user-storage.download', $item) : '' }}"
                        data-share-action="{{ $canModify ? route('user-storage.shares.store', $item) : '' }}"
                        data-name="{{ $item->name }}"
                        data-mime="{{ $menuIsPdf ? 'application/pdf' : $item->mime_type }}"
                    ><i class="fas fa-eye"></i>{{ __('Preview') }}</button>
                @else
                    <a class="cloud-action" href="{{ route('user-storage.preview', $item) }}" target="_blank"><i class="fas fa-eye"></i>{{ __('Preview') }}</a>
                @endif
            @endif
            @if ($downloadableItemIds->contains($item->id))
                <a class="cloud-action" href="{{ route('user-storage.download', $item) }}"><i class="fas fa-download"></i>{{ $item->is_directory ? __('Download ZIP') : __('Download') }}</a>
            @endif
            <button
                class="cloud-action cloud-details-trigger"
                type="button"
                data-toggle="modal"
                data-target="#itemDetailsModal"
                data-name="{{ $item->name }}"
                data-type="{{ $item->is_directory ? __('Folder') : ($item->mime_type ?: __('File')) }}"
                data-size="{{ $formatBytes($item->size) }}"
                data-owner="{{ optional($item->owner)->name ?: auth()->user()->name }}"
                data-modified="{{ optional($item->updated_at)->format('m/d/Y h:i A') }}"
                data-path="{{ $item->relative_path }}"
            ><i class="fas fa-circle-info"></i>{{ __('Details') }}</button>

            @if ($canModify)
                <form class="cloud-action-form" method="POST" action="{{ route('user-storage.items.star', $item) }}">
                    @csrf
                    <button class="cloud-action" type="submit"><i class="fas fa-star"></i>{{ $item->is_starred ? __('Remove star') : __('Add to Starred') }}</button>
                </form>
                <button class="cloud-action cloud-rename-trigger" type="button" data-toggle="modal" data-target="#renameItemModal" data-action="{{ route('user-storage.items.rename', $item) }}" data-name="{{ $item->name }}"><i class="fas fa-pen"></i>{{ __('Rename') }}</button>
                <button class="cloud-action cloud-move-trigger" type="button" data-toggle="modal" data-target="#moveItemModal" data-action="{{ route('user-storage.items.move', $item) }}" data-item-id="{{ $item->id }}" data-parent-id="{{ $item->parent_id }}" data-name="{{ $item->name }}" data-is-directory="{{ $item->is_directory ? '1' : '0' }}"><i class="fas fa-folder-tree"></i>{{ __('Move') }}</button>
                <button class="cloud-action cloud-copy-trigger" type="button" data-toggle="modal" data-target="#copyItemModal" data-action="{{ route('user-storage.items.copy', $item) }}" data-item-id="{{ $item->id }}" data-parent-id="{{ $item->parent_id }}" data-name="{{ $item->name }}" data-is-directory="{{ $item->is_directory ? '1' : '0' }}"><i class="fas fa-copy"></i>{{ __('Make a copy') }}</button>
                <button class="cloud-action cloud-share-trigger" type="button" data-toggle="modal" data-target="#shareItemModal" data-name="{{ $item->name }}" data-action="{{ route('user-storage.shares.store', $item) }}"><i class="fas fa-user-plus"></i>{{ __('Share') }}</button>

                @if (!$item->is_directory)
                    <button class="cloud-action cloud-replace-trigger" type="button" data-item="{{ $item->id }}"><i class="fas fa-upload"></i>{{ __('Upload new version') }}</button>
                    <button class="cloud-action cloud-versions-trigger" type="button" data-toggle="modal" data-target="#versionsModal" data-url="{{ route('user-storage.versions.index', $item) }}"><i class="fas fa-clock-rotate-left"></i>{{ __('Version history') }}</button>
                @endif

                <button class="cloud-action cloud-manage-share-trigger" type="button" data-toggle="modal" data-target="#manageShareModal" data-url="{{ route('user-storage.shares.index', $item) }}" data-share-action="{{ route('user-storage.shares.store', $item) }}" data-name="{{ $item->name }}"><i class="fas fa-users"></i>{{ __('Manage access') }}</button>

                <div class="dropdown-divider"></div>
                <form class="cloud-action-form" method="POST" action="{{ route('user-storage.items.trash', $item) }}" onsubmit="return confirm('{{ __('Move this item to Trash?') }}')">
                    @csrf @method('DELETE')
                    <button class="cloud-action danger" type="submit"><i class="fas fa-trash"></i>{{ __('Move to Trash') }}</button>
                </form>
            @endif
        @endif
    </div>
</div>
