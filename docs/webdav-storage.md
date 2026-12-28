# Encore Cloud desktop storage

The new `/dav/` endpoint presents one virtual drive:

```
My Drive/       Current user's personal storage
Encore Media/  Only media folders granted to this user (plus navigable ancestors)
```

Connect with the **Encore Cloud email address and password**, not cPanel Web Disk credentials. Native mode does not provision, reset, or delete cPanel accounts. Existing profile paths, file metadata, quotas and media grants are preserved. This endpoint reads the existing `encore_media_permissions` records on every request: inactive/expired grants disappear, edit permits upload/replacement, and delete is checked separately. A media move requires edit and delete on the source and edit on the destination. A read-only personal profile cannot modify My Drive. Inactive users, suspended/disabled profiles, and users without `view file storage` cannot connect (the website's user-1 administrative exception is retained).

## Deploy

1. Install the Composer dependencies. If this deployment's composer.json/lock do not contain SabreDAV (the December 2026 main branch did not), run `composer require 'sabre/dav:^4.7'` in a staging checkout with the project's supported PHP version, test the resulting lock file, and deploy it with `composer install --no-dev --optimize-autoloader`. If it is already present, use the committed lock file. Do not ignore platform requirements to work around incompatible PHP/extensions. With SabreDAV missing, the native endpoint returns 503 and System Health reports the missing dependency.
2. Run the existing storage migrations if not already deployed. This feature adds no database tables. Back up the database before applying any outstanding project migrations; do not blindly migrate unrelated pending features.
3. Deploy Laravel on the dedicated server. Choose a private, existing storage root outside the web document root, readable/writable by the PHP service account. Copy the existing storage tree into that root if migrating. The code will not create a missing storage root; configure/mount it first. Create the Encore Media directory if it does not exist. Keep each personal directory separate from Encore Media and from other users' directories. Never grant world-write permissions. A Linux path in `.env` does not mount it on Windows/WAMP.
4. Configure:

   ```dotenv
   USER_STORAGE_DRIVER=native
   USER_STORAGE_DEFAULT_QUOTA_BYTES=16106127360
   USER_STORAGE_MAX_UPLOAD_BYTES=5368709120
   USER_STORAGE_UPLOAD_CHUNK_BYTES=5242880
   USER_STORAGE_BASE_DIRECTORY=enco-cloud
   USER_STORAGE_LOCAL_ROOT_PATH=/srv/encore-storage
   USER_STORAGE_ENCORE_MEDIA_DIRECTORY="enco-cloud/Encore Media"
   USER_STORAGE_ENCORE_MEDIA_ADMIN_ID=1
   USER_STORAGE_DAV_ENABLED=true
   USER_STORAGE_DAV_ALLOW_HTTP=false
   ```

   Replace `/srv/encore-storage` with the actual parent directory of `enco-cloud`; for example `/home/kabs` only if that directory exists on the new server. Remove the old `CPANEL_*` variables. `USER_STORAGE_DRIVER=cpanel` remains available for legacy deployments; if no driver is specified, complete legacy cPanel credentials select cPanel, otherwise native storage is used. Existing database settings (`user_storage_settings`) and profiles (`user_storage_profiles`) retain their stored limits and paths; environment defaults are used when initializing settings, not to overwrite existing records. Change existing quotas/limits in Storage Management. The browser negotiates up to the configured chunk size, subject to PHP and the 5 MiB application cap.

5. Run `php artisan config:clear` and `php artisan route:clear`. Ensure PHP can write `storage/framework/webdav` and the actual storage directories. Keep PHP `display_errors=Off` and `log_errors=On`; printed dependency warnings corrupt DAV XML and file downloads. PHP 8.4 currently produces deprecations in legacy application dependencies.
6. Serve the endpoint over HTTPS with a valid certificate. Forward the Authorization, Destination, Depth, If, Lock-Token, and Range headers, and permit OPTIONS, PROPFIND, PROPPATCH, GET, HEAD, PUT, MKCOL, DELETE, MOVE, COPY, LOCK, and UNLOCK. The root `.htaccess` excludes DAV from its trailing-slash redirect. Do not put this route inside Laravel's browser session/CSRF middleware.
7. Set upload/request limits and timeouts on PHP, the web server, and any proxy for the desired maximum file size. DAV uploads stream to a temporary file; HTTP PUT is not a browser multipart/chunked upload session.
8. Connect to `https://YOUR_SITE/dav/`, including the deployment subdirectory if applicable. Use the website password. In Windows File Explorer, choose **This PC → Add a network location**. If the Windows WebClient component is unavailable or unsuitable for large files, use a WebDAV client. The storage and media pages show the address when enabled.

Only set `USER_STORAGE_DAV_ALLOW_HTTP=true` for an isolated local development environment with test credentials. Basic authentication must use TLS on a real network. DAV uses this deployment's configured database; it deliberately does not honor the browser's global `selected_db` cache. Multi-database deployments need separate host/configuration boundaries before enabling DAV.

## Native Storage Management

- Open Storage Management as user 1. Enable Storage initializes the existing local directory and profile; Disable Storage sets the status to disabled without deleting files, media permissions, or legacy cPanel metadata. Re-enabling preserves the same directory and quota. Edit Storage changes quota, status, and the personal WebDAV read/write mode; the existing directory is deliberately read-only in the native form. New profiles still follow the existing auto-provisioning behavior for users with the storage permission. Website and WebDAV reject suspended/disabled profiles; media grants remain stored and are usable again when the account is re-enabled. Revocation does not remove access through a separate, still-running legacy cPanel service.
- Native WebDAV uses the website login (no separate password). The read-only mode governs personal **WebDAV** writes; website permissions and Encore Media grants remain separate.
- System Health displays local filesystem readiness, WebDAV availability, HTTPS policy and endpoint. Server capacity is physical filesystem capacity, not user quota.

## Implemented behavior and limits

- The DAV root and My Drive directories expose `DAV:quota-used-bytes` and `DAV:quota-available-bytes` from the signed-in user's storage profile, using the same usage snapshot as the dashboard. Remaining space is clamped to zero when usage exceeds the quota. Encore Media does not advertise the personal quota. Windows' built-in WebDAV redirector may still display local/cached disk capacity instead of these properties; the Explorer capacity bar is not authoritative. Check the Encore Cloud dashboard for the user's allowed size.

- DAV listings, downloads, HEAD/ranges/ETags, file PUT/replacement, MKCOL, DELETE-to-trash, rename/move within a mount, file COPY, and persistent LOCK/UNLOCK.
- Shared folder visibility and operations use `EncoreMediaService`. Permissions are not copied into cPanel and do not grant access through the old direct cPanel endpoint.
- Personal writes update the existing file index, retain versions when enabled, enforce file-size/type/quota rules, and record activity. Staging requires physical quota headroom; a near-full drive can reject replacement even when the final file would fit.
- Shared media writes use media permissions and file-size/type limits; personal quotas do not apply to the shared library. Shared media has no version history in the existing service. Deleted media uses its existing `.trash` behavior.
- Mounted roots, hidden paths, symlinks, traversal, and transfers across My Drive/Encore Media are rejected. Folder COPY and MOVE/COPY over an existing target are intentionally rejected before deleting anything. Replace a file using PUT. Desktop programs that save by renaming a temporary file over an existing file may require downloading/editing/uploading instead. Office editing is not claimed as fully compatible.
- Locks on shared media apply across users; personal locks are isolated by user. A local file gate serializes DAV requests and returns 503 with Retry-After when busy. This is a single-server implementation; multi-server deployments need shared locking. The existing browser and direct cPanel writers do not honor DAV locks, so simultaneous editing through those channels can conflict.
- Revocation stops future requests; it cannot recall bytes already downloaded or an already-started response.
- No migration of existing cPanel credentials, remote mounting, production configuration, or live hosting changes is performed by installing this code.

## Verification

Run the isolated suite on PHP 8.4:

```powershell
php -d error_reporting=22527 -d xdebug.mode=off vendor/phpunit/phpunit/phpunit tests/Feature/StorageDavTest.php --no-coverage
```

It uses SQLite in memory and random temporary directories, not the project's live database. After deployment, connect two test users through your actual Windows client; verify allowed and denied folders, upload, download, rename, delete/trash, locks, and immediate share revocation. Existing browser/direct cPanel access must also be reviewed when changing sharing policies.
